<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Material;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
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

            foreach ($data['details'] as $line) {
                $isMain = (bool) ($line['is_main'] ?? false);
                $quantityProduct = max(1, (int) ($line['quantity_product'] ?? 1));
                $linePrice = max(0, (float) ($line['unit_price'] ?? 0));

                $subtotal = $isMain ? round($linePrice * $quantityProduct, 2) : 0;

                $order->details()->create([
                    'product_id' => $line['product_id'] ?? null,
                    'material_id' => $line['material_id'],
                    'quantity_product' => $quantityProduct,
                    // Input form = kebutuhan per buket; yang disimpan = total terpakai.
                    'material_quantity_used' => round((float) $line['material_quantity_used'] * $quantityProduct, 2),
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
            $this->lockOrder($order);

            if ($order->status === OrderStatus::Cancelled->value) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan yang dibatalkan tidak dapat dikonfirmasi.',
                ]);
            }

            // Sudah dikonfirmasi sebelumnya: stok tidak boleh dipotong lagi.
            if ($order->status !== OrderStatus::Pending->value) {
                return $order;
            }

            $this->deductStock($order);

            $order->update(['status' => OrderStatus::Confirmed->value]);

            return $order->fresh(['details.material']);
        });
    }

    /**
     * Pindahkan status sesuai OrderStatus::nextStatuses(). Stok dipotong
     * saat pesanan keluar dari pending menuju confirmed/in_assembly.
     */
    public function transition(Order $order, OrderStatus $next): Order
    {
        return DB::transaction(function () use ($order, $next) {
            $this->lockOrder($order);

            $current = $order->statusEnum();

            if (! in_array($next, $current->nextStatuses(), true)) {
                throw ValidationException::withMessages([
                    'status' => "Transisi status dari '{$current->label()}' ke '{$next->label()}' tidak diizinkan.",
                ]);
            }

            if ($current === OrderStatus::Pending && $next !== OrderStatus::Cancelled) {
                $this->deductStock($order);
            }

            // Belum dirakit, jadi bahan yang sudah dipotong kembali ke stok.
            if ($current === OrderStatus::Confirmed && $next === OrderStatus::Cancelled) {
                $this->restoreStock($order);
            }

            $order->update(['status' => $next->value]);

            return $order->fresh(['details.material']);
        });
    }

    /**
     * Kunci baris pesanan lalu muat ulang statusnya, agar dua permintaan
     * bersamaan tidak memotong stok dua kali.
     */
    protected function lockOrder(Order $order): void
    {
        $order->setRawAttributes(
            Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail()->getAttributes(),
            true
        );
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
            ->orderBy('id')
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

    protected function restoreStock(Order $order): void
    {
        // Urut id agar urutan penguncian konsisten antar transaksi.
        $returned = $order->details->groupBy('material_id')->sortKeys();

        foreach ($returned as $materialId => $details) {
            $material = Material::whereKey($materialId)->lockForUpdate()->first();
            $material->stock = round($material->stock + $details->sum('material_quantity_used'), 2);
            $material->save();
        }
    }

    /**
     * Penyesuaian stok bahan rusak/layu yang dilaporkan florist (FR-06).
     */
    public function reportSpoilage(Material $material, float $quantity): Material
    {
        return DB::transaction(function () use ($material, $quantity) {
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
