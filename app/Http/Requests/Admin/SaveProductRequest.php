<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $productId = $this->route('product')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($productId)],
            'sku' => ['required', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($productId)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'subcategory_id' => [
                'nullable',
                'integer',
                Rule::exists('subcategories', 'id')->where(fn ($query) => $query->where('category_id', $this->input('category_id'))),
            ],
            'pricing_type' => ['required', Rule::in([Product::PRICING_SATUAN, Product::PRICING_METERAN])],
            'unit_label' => ['required', 'string', 'max:30'],
            'base_price' => ['required', 'integer', 'min:0'],
            'min_order' => ['required', 'integer', 'min:1'],
            'min_length' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'min_width' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'min_area' => ['nullable', 'numeric', 'min:0.1', 'max:1000'],
            'lead_time_days' => ['required', 'integer', 'min:0', 'max:90'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'file_guidelines' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['nullable', 'boolean'],
            'is_partner_made' => ['nullable', 'boolean'],
            'requires_design_file' => ['nullable', 'boolean'],
            'counts_pdf_pages' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],

            'thumbnail_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:4096'],
            'gallery_files' => ['nullable', 'array', 'max:6'],
            'gallery_files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:4096'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['string', 'max:255'],

            'variants' => ['nullable', 'array'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['required_with:variants.*', 'string', 'max:120'],
            'variants.*.sku_suffix' => ['nullable', 'string', 'max:30'],
            'variants.*.price_delta' => ['nullable', 'integer'],
            'variants.*.is_default' => ['nullable', 'boolean'],
            'variants.*.is_active' => ['nullable', 'boolean'],

            'price_tiers' => ['nullable', 'array'],
            'price_tiers.*.min_qty' => ['required_with:price_tiers.*', 'integer', 'min:1'],
            'price_tiers.*.max_qty' => ['nullable', 'integer', 'min:1'],
            'price_tiers.*.unit_price' => ['required_with:price_tiers.*', 'integer', 'min:0'],

            'finishing_options' => ['nullable', 'array'],
            'finishing_options.*.group_name' => ['required_with:finishing_options.*', 'string', 'max:100'],
            'finishing_options.*.name' => ['required_with:finishing_options.*', 'string', 'max:150'],
            'finishing_options.*.price_type' => ['required_with:finishing_options.*', Rule::in(['per_unit', 'per_area', 'flat'])],
            'finishing_options.*.price' => ['required_with:finishing_options.*', 'integer', 'min:0'],
            'finishing_options.*.is_default' => ['nullable', 'boolean'],
        ];
    }
}
