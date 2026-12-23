<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderDetail extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'product_id',
        'material_id',
        'quantity_product',
        'material_quantity_used',
        'unit_price',
        'subtotal',
        'custom_notes',
        'is_main',
    ];

    protected $casts = [
        'quantity_product' => 'integer',
        'material_quantity_used' => 'float',
        'unit_price' => 'float',
        'subtotal' => 'float',
        'is_main' => 'boolean',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
