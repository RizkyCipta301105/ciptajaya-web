<?php

namespace App\Services;

use App\Models\FinishingOption;
use App\Models\PriceTier;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Validation\ValidationException;

class PricingCalculator
{
    /**
     * Compute authoritative server-side pricing for a print item.
     *
     * @param  array<int|string>  $finishingOptionIds
     * @return array{
     *     variant: ProductVariant|null,
     *     qty: int,
     *     length: float|null,
     *     width: float|null,
     *     area: float|null,
     *     total_area: float,
     *     unit_price: int,
     *     print_subtotal: int,
     *     finishing_total: int,
     *     subtotal: int,
     *     finishing_option_ids: array<int>,
     *     finishing_snapshot: array<int, array{group: string, name: string, price_type: string, price: int, cost: int}>
     * }
     */
    public function calculate(
        Product $product,
        ?int $variantId,
        int $qty,
        ?float $length = null,
        ?float $width = null,
        array $finishingOptionIds = [],
    ): array {
        if (! $product->is_active) {
            throw ValidationException::withMessages([
                'product_id' => 'Produk cetak tidak tersedia saat ini.',
            ]);
        }

        $product->loadMissing([
            'variants' => fn ($query) => $query->active(),
            'priceTiers',
            'finishingOptions' => fn ($query) => $query->active(),
        ]);

        $minOrder = max(1, (int) $product->min_order);
        if ($qty < $minOrder) {
            throw ValidationException::withMessages([
                'qty' => "Jumlah minimal pemesanan produk ini adalah {$minOrder}.",
            ]);
        }

        $variant = $this->resolveVariant($product, $variantId);
        $dimensions = $this->resolveDimensions($product, $qty, $length, $width);
        $unitPrice = $this->resolveUnitPrice($product, $variant, $dimensions['tier_match']);
        $finishing = $this->resolveFinishings($product, $finishingOptionIds, $qty, $dimensions['total_area']);

        $multiplier = $product->isMeteran() ? $dimensions['total_area'] : $qty;
        $printSubtotal = (int) round($unitPrice * $multiplier);
        $finishingTotal = $finishing['total'];

        return [
            'variant' => $variant,
            'qty' => $qty,
            'length' => $dimensions['length'],
            'width' => $dimensions['width'],
            'area' => $dimensions['area'],
            'total_area' => $dimensions['total_area'],
            'unit_price' => $unitPrice,
            'print_subtotal' => $printSubtotal,
            'finishing_total' => $finishingTotal,
            'subtotal' => $printSubtotal + $finishingTotal,
            'finishing_option_ids' => $finishing['ids'],
            'finishing_snapshot' => $finishing['snapshot'],
        ];
    }

    private function resolveVariant(Product $product, ?int $variantId): ?ProductVariant
    {
        $variants = $product->variants->where('is_active', true);

        if ($variants->isEmpty()) {
            return null;
        }

        if ($variantId !== null) {
            $chosen = $variants->firstWhere('id', $variantId);
            if ($chosen) {
                return $chosen;
            }
        }

        return $variants->firstWhere('is_default', true) ?? $variants->first();
    }

    /**
     * @return array{length: float|null, width: float|null, area: float|null, total_area: float, tier_match: int}
     */
    private function resolveDimensions(Product $product, int $qty, ?float $length, ?float $width): array
    {
        if (! $product->isMeteran()) {
            return [
                'length' => null,
                'width' => null,
                'area' => null,
                'total_area' => (float) $qty,
                'tier_match' => $qty,
            ];
        }

        $minLength = (float) ($product->min_length ?? 0.5);
        $minWidth = (float) ($product->min_width ?? 0.5);
        $minArea = (float) ($product->min_area ?? 0.0);

        $effectiveLength = round(max($minLength, (float) ($length ?? max(1.0, $minLength))), 2);
        $effectiveWidth = round(max($minWidth, (float) ($width ?? max(1.0, $minWidth))), 2);
        $area = round(max($minArea, $effectiveLength * $effectiveWidth), 2);
        $totalArea = round($area * $qty, 2);

        return [
            'length' => $effectiveLength,
            'width' => $effectiveWidth,
            'area' => $area,
            'total_area' => $totalArea,
            'tier_match' => max(1, (int) ceil($totalArea)),
        ];
    }

    private function resolveUnitPrice(Product $product, ?ProductVariant $variant, int $tierMatch): int
    {
        $tiers = $product->priceTiers->sortBy('min_qty')->values();
        $baseUnitPrice = (int) $product->base_price;

        if ($tiers->isNotEmpty()) {
            /** @var PriceTier|null $matchedTier */
            $matchedTier = $tiers->first(
                fn (PriceTier $tier): bool => $tierMatch >= $tier->min_qty
                    && ($tier->max_qty === null || $tierMatch <= $tier->max_qty)
            ) ?? $tiers->last();

            if ($matchedTier) {
                $baseUnitPrice = (int) $matchedTier->unit_price;
            }
        }

        $delta = (int) ($variant?->price_delta ?? 0);

        return max(0, $baseUnitPrice + $delta);
    }

    /**
     * @param  array<int|string>  $finishingOptionIds
     * @return array{ids: array<int>, snapshot: array<int, array{group: string, name: string, price_type: string, price: int, cost: int}>, total: int}
     */
    private function resolveFinishings(Product $product, array $finishingOptionIds, int $qty, float $totalArea): array
    {
        $requestedIds = collect($finishingOptionIds)
            ->map(fn (mixed $id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->values();

        $groups = $product->finishingOptions
            ->where('is_active', true)
            ->sortBy('sort_order')
            ->groupBy('group_name');

        $selectedIds = [];
        $snapshot = [];
        $total = 0;

        foreach ($groups as $groupName => $options) {
            /** @var FinishingOption|null $chosen */
            $chosen = $options->first(fn (FinishingOption $opt): bool => $requestedIds->contains($opt->id))
                ?? $options->firstWhere('is_default', true)
                ?? $options->first();

            if (! $chosen) {
                continue;
            }

            $cost = match ($chosen->price_type) {
                'per_area' => (int) round($chosen->price * ($product->isMeteran() ? $totalArea : $qty)),
                'per_unit' => (int) round($chosen->price * $qty),
                default => (int) $chosen->price,
            };

            $selectedIds[] = $chosen->id;
            $snapshot[] = [
                'group' => (string) $groupName,
                'name' => $chosen->name,
                'price_type' => $chosen->price_type,
                'price' => (int) $chosen->price,
                'cost' => $cost,
            ];
            $total += $cost;
        }

        sort($selectedIds);

        return [
            'ids' => $selectedIds,
            'snapshot' => $snapshot,
            'total' => $total,
        ];
    }
}
