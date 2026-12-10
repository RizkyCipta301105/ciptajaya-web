<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Product $product): View
    {
        if (! $product->is_active) {
            abort(404);
        }

        $product->load([
            'category',
            'subcategory',
            'variants' => fn ($query) => $query->active(),
            'priceTiers',
            'finishingOptions' => fn ($query) => $query->active(),
        ]);

        $relatedProducts = Product::active()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->with(['category', 'priceTiers'])
            ->orderByDesc('sold_count')
            ->limit(4)
            ->get();

        $finishingGroups = $product->finishingOptions
            ->groupBy('group_name')
            ->map(function ($options, string $groupName): array {
                $default = $options->firstWhere('is_default', true) ?? $options->first();

                return [
                    'group_name' => $groupName,
                    'default_id' => $default?->id,
                    'options' => $options->map(fn ($option): array => [
                        'id' => $option->id,
                        'name' => $option->name,
                        'price_type' => $option->price_type,
                        'price' => $option->price,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();

        $defaultVariant = $product->variants->firstWhere('is_default', true) ?? $product->variants->first();

        $calculatorConfig = [
            'pricingType' => $product->pricing_type,
            'unitLabel' => $product->unit_label,
            // Hanya print dokumen per lembar: jumlah lembar diisi dari halaman PDF yang dipilih pelanggan.
            'countsPdfPages' => $product->counts_pdf_pages && $product->requires_design_file && ! $product->isMeteran(),
            'basePrice' => $product->base_price,
            'minOrder' => max(1, $product->min_order),
            'minWidth' => $product->min_width ?? 0.5,
            'minLength' => $product->min_length ?? 0.5,
            'minArea' => $product->min_area ?? 1.0,
            'defaultVariantId' => $defaultVariant?->id,
            'variants' => $product->variants->map(fn ($variant): array => [
                'id' => $variant->id,
                'name' => $variant->name,
                'sku_suffix' => $variant->sku_suffix,
                'price_delta' => $variant->price_delta,
            ])->values()->all(),
            'priceTiers' => $product->priceTiers->map(fn ($tier): array => [
                'id' => $tier->id,
                'min_qty' => $tier->min_qty,
                'max_qty' => $tier->max_qty,
                'unit_price' => $tier->unit_price,
            ])->values()->all(),
            'finishingGroups' => $finishingGroups,
        ];

        return view('storefront.product-show', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'calculatorConfig' => $calculatorConfig,
        ]);
    }
}
