<?php

namespace App\Models;

use App\Enums\ProductCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'selling_price',
        'is_ready_stock',
        'category',
        'image',
    ];

    protected $casts = [
        'selling_price' => 'float',
        'is_ready_stock' => 'boolean',
        'category' => ProductCategory::class,
    ];

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function imageUrl(): ?string
    {
        return $this->image ? asset('images/products/' . $this->image) : null;
    }
}
