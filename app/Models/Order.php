<?php

namespace App\Models;

use App\Enums\OrderStatus;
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

    public function statusEnum(): OrderStatus
    {
        return OrderStatus::from($this->status);
    }

    /** Estimasi HPP: total bahan terpakai x harga beli saat ini. */
    public function materialCost(): float
    {
        return (float) $this->details->sum(
            fn (OrderDetail $detail) => $detail->material_quantity_used * ($detail->material->cost_price ?? 0)
        );
    }

    public function grossProfit(): float
    {
        return $this->total_amount - $this->materialCost();
    }

    public function productName(): string
    {
        $product = $this->details->firstWhere('product_id', '!=', null)?->product;

        return $product?->name ?? 'Custom Bespoke';
    }
}
