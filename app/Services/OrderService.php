<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Material;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Buat pesanan baru beserta seluruh baris order_details (multi bahan).
     * total_amount selalu = SUM(order_details.subtotal).
     */
    public function createOrder(array $data, User $creator): Order
    {
        return DB::transaction(function () use ($data, $creator) {
            $details = collect($data['details']);

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'delivery_date' => $data['delivery_date'],
                'greeting_card_text' => $data['greeting_card_text'] ?? null,
                'status' => OrderStatus::Pending->value,
                'total_amount' => 0,
                'created_by' => $creator->id,
            ]);

            $total = 0;

            foreach ($details as $index => $line) {
                $material = Material::findOrFail($line['material_id']);
                $isMain = (bool) ($line['is_main'] ?? false);
                $quantityProduct = max(1, (int) ($line['quantity_product'] ?? 1));
                $linePrice = max(0, (float) ($line['unit_price'] ?? 0));

                $subtotal = $isMain ? round($linePrice * $quantityProduct, 2) : 0;

                $order->details()->create([
                    'product_id' => $line['product_id'] ?? null,
                    'material_id' => $material->id,
                    'quantity_product' => $quantityProduct,
                    'material_quantity_used' => (float) $line['material_quantity_used'],
                    'unit_price' => $isMain ? $linePrice : 0,
                    'subtotal' => $subtotal,
                    'custom_notes' => $line['custom_notes'] ?? null,
                    'is_main' => $isMain,
                ]);

                $total += $subtotal;
            }

            $order->update(['total_amount' => round($total, 2)]);

            return $order->fresh(['details.material', 'details.product']);
        });
    }

    /**
     * Konfirmasi pesanan: memotong stok bahan baku secara atomik
     * dengan row-level lock (lockForUpdate) sesuai FR-05.
     */
    public function confirm(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            if (! in_array($order->status, [OrderStatus::Pending->value, OrderStatus::Cancelled->value], true)) {
                return $order;
            }

            if ($order->status === OrderStatus::Cancelled->value) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan yang dibatalkan tidak dapat dikonfirmasi.',
                ]);
            }

            $this->deductStock($order);

            $order->update(['status' => OrderStatus::Confirmed->value]);

            return $order->fresh(['details.material']);
        });
    }

    /**
     * Pindahkan status pesanan sesuai alur:
     * pending -> confirmed/in_assembly (potong stok) -> in_assembly -> ready -> completed.
     */
    public function transition(Order $order, string $next): Order
    {
        $allowed = match ($order->status) {
            OrderStatus::Pending->value => [OrderStatus::Confirmed->value, OrderStatus::InAssembly->value, OrderStatus::Cancelled->value],
            OrderStatus::Confirmed->value => [OrderStatus::InAssembly->value, OrderStatus::Cancelled->value],
            OrderStatus::InAssembly->value => [OrderStatus::Ready->value],
            OrderStatus::Ready->value => [OrderStatus::Completed->value],
            default => [],
        };

        if (! in_array($next, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => "Transisi status dari '{$order->status}' ke '{$next}' tidak diizinkan.",
            ]);
        }

        return DB::transaction(function () use ($order, $next) {
            $needsDeduction = $order->status === OrderStatus::Pending->value
                && in_array($next, [OrderStatus::Confirmed->value, OrderStatus::InAssembly->value], true);

            if ($needsDeduction) {
                $this->deductStock($order);
            }

            $order->update(['status' => $next]);

            return $order->fresh(['details.material']);
        });
    }

    /**
     * Potong stok material dengan lockForUpdate (mencegah race condition).
     *
     * @throws InsufficientStockException
     */
    protected function deductStock(Order $order): void
    {
        $materialIds = $order->details->pluck('material_id')->unique()->values();

        $materials = Material::whereIn('id', $materialIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        // Satu bahan boleh muncul di beberapa baris resep — akumulasi dulu
        // sebelum cek agar stok tidak pernah menjadi negatif.
        $required = [];
        foreach ($order->details as $detail) {
            $required[$detail->material_id] = round(
                ($required[$detail->material_id] ?? 0) + (float) $detail->material_quantity_used,
                2
            );
        }

        foreach ($required as $materialId => $needed) {
            $material = $materials->get($materialId);

            if ($material === null) {
                continue;
            }

            if ($material->stock < $needed) {
                throw new InsufficientStockException(
                    "Stok {$material->name} tidak mencukupi (tersedia: {$material->stock}, dibutuhkan: {$needed})."
                );
            }
        }

        foreach ($required as $materialId => $needed) {
            $material = $materials->get($materialId);

            if ($material === null) {
                continue;
            }

            $material->stock = round($material->stock - $needed, 2);
            $material->save();
        }
    }

    /**
     * Penyesuaian stok bahan rusak/layu yang dilaporkan florist (FR-06).
     */
    public function reportSpoilage(Material $material, float $quantity, string $reason): Material
    {
        Validator::make(
            ['quantity' => $quantity],
            ['quantity' => ['required', 'numeric', 'gt:0']]
        )->validate();

        return DB::transaction(function () use ($material, $quantity, $reason) {
            $locked = Material::where('id', $material->id)->lockForUpdate()->first();

            if ($locked->stock < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok {$locked->name} tidak mencukupi untuk penyesuaian (tersedia: {$locked->stock}).",
                ]);
            }

            $locked->stock = round($locked->stock - $quantity, 2);
            $locked->save();

            return $locked;
        });
    }

    protected function generateOrderNumber(): string
    {
        $prefix = 'ORD-' . now()->format('Ymd');

        $count = Order::where('order_number', 'like', $prefix . '-%')->count() + 1;

        return sprintf('%s-%04d', $prefix, $count);
    }
}
