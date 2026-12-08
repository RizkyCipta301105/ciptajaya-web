<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'product_sku',
        'pricing_type',
        'unit_label',
        'variant_name',
        'length',
        'width',
        'area',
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
    ];

    protected function casts(): array
    {
        return [
            'length' => 'float',
            'width' => 'float',
            'area' => 'float',
            'finishing_snapshot' => 'array',
            'qty' => 'integer',
            'unit_price' => 'integer',
            'finishing_total' => 'integer',
            'subtotal' => 'integer',
            'design_file_size' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function hasDesignFile(): bool
    {
        return filled($this->design_file_path);
    }

    /**
     * Item yang wajib punya file desain tapi belum diunggah. Barang ATK tidak butuh file.
     */
    public function isMissingDesignFile(): bool
    {
        return ($this->product?->requires_design_file ?? true) && ! $this->hasDesignFile();
    }
}
