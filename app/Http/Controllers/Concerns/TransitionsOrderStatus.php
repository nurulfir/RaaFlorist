<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\OrderStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Dipakai halaman detail pesanan dan papan produksi.
 * Controller pemakai harus menyediakan properti $orders (OrderService).
 */
trait TransitionsOrderStatus
{
    public function transition(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ]);

        $next = OrderStatus::from($data['status']);

        abort_unless(
            Gate::allows('transition', [$order, $next->value]),
            403,
            'Anda tidak memiliki akses memindahkan status pesanan ini.'
        );

        try {
            $this->orders->transition($order, $next);
        } catch (InsufficientStockException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', "Status pesanan {$order->order_number} diperbarui menjadi {$next->label()}.");
    }
}
