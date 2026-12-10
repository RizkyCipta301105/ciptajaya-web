<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = [
        'cart_id',
        'product_id',
        'product_variant_id',
        'length',
        'width',
        'area',
        'finishing_option_ids',
        'finishing_snapshot',
        'qty',
        'notes',
        'unit_price',
        'finishing_total',
        'subtotal',
        'design_file_path',
        'design_file_name',
        'design_file_mime',
        'design_file_size',
        'design_page_count',
    ];

    protected function casts(): array
    {
        return [
            'length' => 'float',
            'width' => 'float',
            'area' => 'float',
            'finishing_option_ids' => 'array',
            'finishing_snapshot' => 'array',
            'qty' => 'integer',
            'unit_price' => 'integer',
            'finishing_total' => 'integer',
            'subtotal' => 'integer',
            'design_file_size' => 'integer',
            'design_page_count' => 'integer',
        ];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function hasDesignFile(): bool
    {
        return filled($this->design_file_path);
    }
}
