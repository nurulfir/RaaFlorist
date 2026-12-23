<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'customer_name',
        'customer_phone',
        'delivery_date',
        'greeting_card_text',
        'status',
        'total_amount',
        'created_by',
    ];

    protected $casts = [
        'delivery_date' => 'datetime',
        'total_amount' => 'float',
    ];

    public function details(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function mainDetail(): ?OrderDetail
    {
        return $this->details->firstWhere('is_main', true) ?? $this->details->first();
    }

    public function productName(): string
    {
        $product = $this->details->firstWhere('product_id', '!=', null)?->product;

        return $product?->name ?? 'Custom Bespoke';
    }
}
