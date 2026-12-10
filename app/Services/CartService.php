<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CartService
{
    public const SESSION_KEY = 'guest_cart';

    public function __construct(
        private readonly PricingCalculator $pricingCalculator,
        private readonly PdfPageCounter $pdfPageCounter,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function addItem(?User $user, array $data, ?UploadedFile $designFile = null): void
    {
        $product = Product::active()
            ->with(['variants' => fn ($q) => $q->active(), 'priceTiers', 'finishingOptions' => fn ($q) => $q->active()])
            ->findOrFail((int) $data['product_id']);

        $variantId = isset($data['product_variant_id']) ? (int) $data['product_variant_id'] : null;
        $qty = (int) $data['qty'];
        $length = isset($data['length']) ? (float) $data['length'] : null;
        $width = isset($data['width']) ? (float) $data['width'] : null;
        $finishingIds = is_array($data['finishing_options'] ?? null) ? $data['finishing_options'] : [];
        $notes = isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null;

        $calc = $this->pricingCalculator->calculate($product, $variantId, $qty, $length, $width, $finishingIds);

        $fileData = $this->storeDesignFile($designFile, (string) ($data['upload_mode'] ?? 'later'));

        if ($user) {
            $this->addToDatabaseCart($user, $product, $calc, $notes, $fileData);

            return;
        }

        $this->addToSessionCart($product, $calc, $notes, $fileData);
    }

    public function itemCount(?User $user): int
    {
        if ($user) {
            return CartItem::whereHas('cart', fn ($query) => $query->where('user_id', $user->id))->count();
        }

        return count((array) session(self::SESSION_KEY, []));
    }

    /**
     * Return cart items with fresh server-calculated totals.
     *
     * @return array{
     *     items: array<int, array<string, mixed>>,
     *     item_count: int,
     *     total_qty: int,
     *     subtotal: int,
     *     has_missing_files: bool
     * }
     */
    public function getDetailedCart(?User $user): array
    {
        if ($user) {
            return $this->buildDatabaseCart($user);
        }

        return $this->buildSessionCart();
    }

    public function updateItem(?User $user, string $itemKey, int $qty, ?string $notes = null): void
    {
        $cleanNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

        if ($user) {
            $item = CartItem::whereHas('cart', fn ($query) => $query->where('user_id', $user->id))
                ->with(['product.variants', 'product.priceTiers', 'product.finishingOptions'])
                ->findOrFail($itemKey);

            $calc = $this->pricingCalculator->calculate(
                $item->product,
                $item->product_variant_id,
                $qty,
                $item->length,
                $item->width,
                $item->finishing_option_ids ?? [],
            );

            $item->update([
                'product_variant_id' => $calc['variant']?->id,
                'length' => $calc['length'],
                'width' => $calc['width'],
                'area' => $calc['area'],
                'finishing_option_ids' => $calc['finishing_option_ids'],
                'finishing_snapshot' => $calc['finishing_snapshot'],
                'qty' => $calc['qty'],
                'notes' => $cleanNotes,
                'unit_price' => $calc['unit_price'],
                'finishing_total' => $calc['finishing_total'],
                'subtotal' => $calc['subtotal'],
            ]);

            return;
        }

        $items = (array) session(self::SESSION_KEY, []);
        if (! isset($items[$itemKey])) {
            abort(404);
        }

        $entry = $items[$itemKey];
        $product = Product::active()
            ->with(['variants', 'priceTiers', 'finishingOptions'])
            ->findOrFail((int) $entry['product_id']);

        $calc = $this->pricingCalculator->calculate(
            $product,
            $entry['product_variant_id'] ?? null,
            $qty,
            $entry['length'] ?? null,
            $entry['width'] ?? null,
            $entry['finishing_option_ids'] ?? [],
        );

        $items[$itemKey] = array_merge($entry, [
            'product_variant_id' => $calc['variant']?->id,
            'length' => $calc['length'],
            'width' => $calc['width'],
            'area' => $calc['area'],
            'finishing_option_ids' => $calc['finishing_option_ids'],
            'finishing_snapshot' => $calc['finishing_snapshot'],
            'qty' => $calc['qty'],
            'notes' => $cleanNotes,
            'unit_price' => $calc['unit_price'],
            'finishing_total' => $calc['finishing_total'],
            'subtotal' => $calc['subtotal'],
        ]);

        session([self::SESSION_KEY => $items]);
    }

    public function removeItem(?User $user, string $itemKey): void
    {
        if ($user) {
            $item = CartItem::whereHas('cart', fn ($query) => $query->where('user_id', $user->id))
                ->findOrFail($itemKey);

            $this->deleteStoredFile($item->design_file_path);
            $item->delete();

            return;
        }

        $items = (array) session(self::SESSION_KEY, []);
        if (! isset($items[$itemKey])) {
            abort(404);
        }

        $this->deleteStoredFile($items[$itemKey]['design_file_path'] ?? null);
        unset($items[$itemKey]);
        session([self::SESSION_KEY => $items]);
    }

    /**
     * Merge guest session cart entries into the authenticated user's database cart.
     *
     * @param  array<string, array<string, mixed>>  $guestItems
     */
    public function mergeGuestCart(User $user, array $guestItems): void
    {
        if ($guestItems === []) {
            return;
        }

        $productIds = collect($guestItems)->pluck('product_id')->unique()->filter()->values();
        $products = Product::active()
            ->whereIn('id', $productIds)
            ->with(['variants' => fn ($q) => $q->active(), 'priceTiers', 'finishingOptions' => fn ($q) => $q->active()])
            ->get()
            ->keyBy('id');

        DB::transaction(function () use ($user, $guestItems, $products): void {
            foreach ($guestItems as $entry) {
                $product = $products->get((int) ($entry['product_id'] ?? 0));
                if (! $product) {
                    $this->deleteStoredFile($entry['design_file_path'] ?? null);

                    continue;
                }

                $qty = max(1, (int) ($entry['qty'] ?? 1));
                $calc = $this->pricingCalculator->calculate(
                    $product,
                    isset($entry['product_variant_id']) ? (int) $entry['product_variant_id'] : null,
                    max($qty, $product->min_order),
                    isset($entry['length']) ? (float) $entry['length'] : null,
                    isset($entry['width']) ? (float) $entry['width'] : null,
                    is_array($entry['finishing_option_ids'] ?? null) ? $entry['finishing_option_ids'] : [],
                );

                $fileData = [
                    'design_file_path' => $entry['design_file_path'] ?? null,
                    'design_file_name' => $entry['design_file_name'] ?? null,
                    'design_file_mime' => $entry['design_file_mime'] ?? null,
                    'design_file_size' => $entry['design_file_size'] ?? null,
                    'design_page_count' => $entry['design_page_count'] ?? null,
                ];

                $this->addToDatabaseCart($user, $product, $calc, $entry['notes'] ?? null, $fileData);
            }
        });
    }

    public function clearCart(?User $user, bool $deleteFiles = false): void
    {
        if ($user) {
            $cart = Cart::where('user_id', $user->id)->with('items')->first();
            if (! $cart) {
                return;
            }

            if ($deleteFiles) {
                foreach ($cart->items as $item) {
                    $this->deleteStoredFile($item->design_file_path);
                }
            }

            $cart->items()->delete();

            return;
        }

        if ($deleteFiles) {
            foreach ((array) session(self::SESSION_KEY, []) as $entry) {
                $this->deleteStoredFile($entry['design_file_path'] ?? null);
            }
        }

        session()->forget(self::SESSION_KEY);
    }

    /**
     * @param  array<string, mixed>  $calc
     * @param  array<string, mixed>  $fileData
     */
    private function addToDatabaseCart(User $user, Product $product, array $calc, ?string $notes, array $fileData): void
    {
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);

        if ($fileData['design_file_path'] === null) {
            $existing = $cart->items()
                ->where('product_id', $product->id)
                ->whereNull('design_file_path')
                ->get()
                ->first(fn (CartItem $item): bool => $this->matchesConfig([
                    'product_variant_id' => $item->product_variant_id,
                    'length' => $item->length,
                    'width' => $item->width,
                    'finishing_option_ids' => $item->finishing_option_ids ?? [],
                    'notes' => $item->notes,
                ], $calc, $notes));

            if ($existing) {
                $merged = $this->pricingCalculator->calculate(
                    $product,
                    $calc['variant']?->id,
                    $existing->qty + $calc['qty'],
                    $calc['length'],
                    $calc['width'],
                    $calc['finishing_option_ids'],
                );

                $existing->update([
                    'qty' => $merged['qty'],
                    'unit_price' => $merged['unit_price'],
                    'finishing_total' => $merged['finishing_total'],
                    'subtotal' => $merged['subtotal'],
                    'finishing_snapshot' => $merged['finishing_snapshot'],
                ]);

                return;
            }
        }

        $cart->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $calc['variant']?->id,
            'length' => $calc['length'],
            'width' => $calc['width'],
            'area' => $calc['area'],
            'finishing_option_ids' => $calc['finishing_option_ids'],
            'finishing_snapshot' => $calc['finishing_snapshot'],
            'qty' => $calc['qty'],
            'notes' => $notes,
            'unit_price' => $calc['unit_price'],
            'finishing_total' => $calc['finishing_total'],
            'subtotal' => $calc['subtotal'],
            'design_file_path' => $fileData['design_file_path'],
            'design_file_name' => $fileData['design_file_name'],
            'design_file_mime' => $fileData['design_file_mime'],
            'design_file_size' => $fileData['design_file_size'],
            'design_page_count' => $fileData['design_page_count'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $calc
     * @param  array<string, mixed>  $fileData
     */
    private function addToSessionCart(Product $product, array $calc, ?string $notes, array $fileData): void
    {
        $items = (array) session(self::SESSION_KEY, []);

        if ($fileData['design_file_path'] === null) {
            foreach ($items as $key => $entry) {
                if ((int) $entry['product_id'] !== $product->id || ! empty($entry['design_file_path'])) {
                    continue;
                }

                if ($this->matchesConfig($entry, $calc, $notes)) {
                    $merged = $this->pricingCalculator->calculate(
                        $product,
                        $calc['variant']?->id,
                        (int) $entry['qty'] + $calc['qty'],
                        $calc['length'],
                        $calc['width'],
                        $calc['finishing_option_ids'],
                    );

                    $items[$key] = array_merge($entry, [
                        'qty' => $merged['qty'],
                        'unit_price' => $merged['unit_price'],
                        'finishing_total' => $merged['finishing_total'],
                        'subtotal' => $merged['subtotal'],
                        'finishing_snapshot' => $merged['finishing_snapshot'],
                    ]);

                    session([self::SESSION_KEY => $items]);

                    return;
                }
            }
        }

        $uuid = (string) Str::uuid();
        $items[$uuid] = [
            'product_id' => $product->id,
            'product_variant_id' => $calc['variant']?->id,
            'length' => $calc['length'],
            'width' => $calc['width'],
            'area' => $calc['area'],
            'finishing_option_ids' => $calc['finishing_option_ids'],
            'finishing_snapshot' => $calc['finishing_snapshot'],
            'qty' => $calc['qty'],
            'notes' => $notes,
            'unit_price' => $calc['unit_price'],
            'finishing_total' => $calc['finishing_total'],
            'subtotal' => $calc['subtotal'],
            'design_file_path' => $fileData['design_file_path'],
            'design_file_name' => $fileData['design_file_name'],
            'design_file_mime' => $fileData['design_file_mime'],
            'design_file_size' => $fileData['design_file_size'],
            'design_page_count' => $fileData['design_page_count'],
        ];

        session([self::SESSION_KEY => $items]);
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, item_count: int, total_qty: int, subtotal: int, has_missing_files: bool}
     */
    private function buildDatabaseCart(User $user): array
    {
        $cart = Cart::where('user_id', $user->id)
            ->with([
                'items.product.category',
                'items.product.variants' => fn ($q) => $q->active(),
                'items.product.priceTiers',
                'items.product.finishingOptions' => fn ($q) => $q->active(),
            ])
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return $this->emptyCartPayload();
        }

        $normalized = [];

        foreach ($cart->items as $item) {
            if (! $item->product || ! $item->product->is_active) {
                $this->deleteStoredFile($item->design_file_path);
                $item->delete();

                continue;
            }

            $calc = $this->pricingCalculator->calculate(
                $item->product,
                $item->product_variant_id,
                max($item->qty, $item->product->min_order),
                $item->length,
                $item->width,
                $item->finishing_option_ids ?? [],
            );

            if (
                $item->unit_price !== $calc['unit_price']
                || $item->finishing_total !== $calc['finishing_total']
                || $item->subtotal !== $calc['subtotal']
            ) {
                $item->update([
                    'unit_price' => $calc['unit_price'],
                    'finishing_total' => $calc['finishing_total'],
                    'subtotal' => $calc['subtotal'],
                    'finishing_snapshot' => $calc['finishing_snapshot'],
                ]);
            }

            $normalized[] = $this->formatItemPayload((string) $item->id, $item->product, $calc, [
                'notes' => $item->notes,
                'design_file_path' => $item->design_file_path,
                'design_file_name' => $item->design_file_name,
                'design_file_mime' => $item->design_file_mime,
                'design_file_size' => $item->design_file_size,
                'design_page_count' => $item->design_page_count,
            ]);
        }

        return $this->summarize($normalized);
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, item_count: int, total_qty: int, subtotal: int, has_missing_files: bool}
     */
    private function buildSessionCart(): array
    {
        $entries = (array) session(self::SESSION_KEY, []);
        if ($entries === []) {
            return $this->emptyCartPayload();
        }

        $productIds = collect($entries)->pluck('product_id')->unique()->filter()->values();
        /** @var Collection<int, Product> $products */
        $products = Product::active()
            ->whereIn('id', $productIds)
            ->with([
                'category',
                'variants' => fn ($q) => $q->active(),
                'priceTiers',
                'finishingOptions' => fn ($q) => $q->active(),
            ])
            ->get()
            ->keyBy('id');

        $normalized = [];
        $updatedSession = [];

        foreach ($entries as $key => $entry) {
            $product = $products->get((int) ($entry['product_id'] ?? 0));
            if (! $product) {
                $this->deleteStoredFile($entry['design_file_path'] ?? null);

                continue;
            }

            $qty = max((int) ($entry['qty'] ?? 1), $product->min_order);
            $calc = $this->pricingCalculator->calculate(
                $product,
                isset($entry['product_variant_id']) ? (int) $entry['product_variant_id'] : null,
                $qty,
                isset($entry['length']) ? (float) $entry['length'] : null,
                isset($entry['width']) ? (float) $entry['width'] : null,
                is_array($entry['finishing_option_ids'] ?? null) ? $entry['finishing_option_ids'] : [],
            );

            $entry['qty'] = $calc['qty'];
            $entry['unit_price'] = $calc['unit_price'];
            $entry['finishing_total'] = $calc['finishing_total'];
            $entry['subtotal'] = $calc['subtotal'];
            $entry['finishing_snapshot'] = $calc['finishing_snapshot'];
            $updatedSession[$key] = $entry;

            $normalized[] = $this->formatItemPayload((string) $key, $product, $calc, $entry);
        }

        session([self::SESSION_KEY => $updatedSession]);

        return $this->summarize($normalized);
    }

    /**
     * @param  array<string, mixed>  $calc
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private function formatItemPayload(string $key, Product $product, array $calc, array $meta): array
    {
        return [
            'key' => $key,
            'product' => $product,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'pricing_type' => $product->pricing_type,
            'unit_label' => $product->unit_label,
            'min_order' => $product->min_order,
            'thumbnail' => $product->thumbnail ?: '/images/products/product-card.svg',
            'variant_id' => $calc['variant']?->id,
            'variant_name' => $calc['variant']?->name,
            'length' => $calc['length'],
            'width' => $calc['width'],
            'area' => $calc['area'],
            'total_area' => $calc['total_area'],
            'finishing_snapshot' => $calc['finishing_snapshot'],
            'qty' => $calc['qty'],
            'notes' => $meta['notes'] ?? null,
            'unit_price' => $calc['unit_price'],
            'finishing_total' => $calc['finishing_total'],
            'subtotal' => $calc['subtotal'],
            'requires_design_file' => (bool) ($product->requires_design_file ?? true),
            'design_file_path' => $meta['design_file_path'] ?? null,
            'design_file_name' => $meta['design_file_name'] ?? null,
            'design_file_mime' => $meta['design_file_mime'] ?? null,
            'design_file_size' => $meta['design_file_size'] ?? null,
            'design_page_count' => $meta['design_page_count'] ?? null,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{items: array<int, array<string, mixed>>, item_count: int, total_qty: int, subtotal: int, has_missing_files: bool}
     */
    private function summarize(array $items): array
    {
        return [
            'items' => $items,
            'item_count' => count($items),
            'total_qty' => (int) array_sum(array_column($items, 'qty')),
            'subtotal' => (int) array_sum(array_column($items, 'subtotal')),
            // Barang tanpa file desain (ATK) tidak membuat pesanan tertahan di Menunggu File.
            'has_missing_files' => collect($items)->contains(fn (array $item): bool => $item['requires_design_file'] && empty($item['design_file_path'])),
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, item_count: int, total_qty: int, subtotal: int, has_missing_files: bool}
     */
    private function emptyCartPayload(): array
    {
        return [
            'items' => [],
            'item_count' => 0,
            'total_qty' => 0,
            'subtotal' => 0,
            'has_missing_files' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $entry
     * @param  array<string, mixed>  $calc
     */
    private function matchesConfig(array $entry, array $calc, ?string $notes): bool
    {
        $existingFinishings = array_map('intval', (array) ($entry['finishing_option_ids'] ?? []));
        sort($existingFinishings);

        return ($entry['product_variant_id'] ?? null) === ($calc['variant']?->id)
            && (float) ($entry['length'] ?? 0) === (float) ($calc['length'] ?? 0)
            && (float) ($entry['width'] ?? 0) === (float) ($calc['width'] ?? 0)
            && $existingFinishings === $calc['finishing_option_ids']
            && ($entry['notes'] ?? null) === $notes;
    }

    /**
     * @return array{design_file_path: string|null, design_file_name: string|null, design_file_mime: string|null, design_file_size: int|null, design_page_count: int|null}
     */
    private function storeDesignFile(?UploadedFile $file, string $uploadMode): array
    {
        if (! $file || $uploadMode !== 'now') {
            return [
                'design_file_path' => null,
                'design_file_name' => null,
                'design_file_mime' => null,
                'design_file_size' => null,
                'design_page_count' => null,
            ];
        }

        $pageCount = $this->pdfPageCounter->countUploadedFile($file);
        $storedPath = $file->store('design-files/cart', 'local');
        $safeOriginal = Str::limit(basename($file->getClientOriginalName()), 200, '');

        return [
            'design_file_path' => $storedPath,
            'design_file_name' => $safeOriginal,
            'design_file_mime' => $file->getClientMimeType(),
            'design_file_size' => (int) $file->getSize(),
            'design_page_count' => $pageCount,
        ];
    }

    private function deleteStoredFile(?string $path): void
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}
