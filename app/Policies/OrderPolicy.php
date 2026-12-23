<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Order $order): bool
    {
        return true;
    }

    /** Hanya owner yang boleh membuat & mengubah transaksi (FR-04). */
    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, Order $order): bool
    {
        return $user->isOwner();
    }

    /** Konfirmasi pembayaran & pemotongan stok hanya owner (FR-05). */
    public function confirm(User $user, Order $order): bool
    {
        return $user->isOwner();
    }

    /**
     * Owner bebas memindahkan status; florist hanya boleh mendorong
     * pesanan dari in_assembly ke ready (FR-06).
     */
    public function transition(User $user, Order $order, string $next): bool
    {
        if ($user->isOwner()) {
            return true;
        }

        return $user->isFlorist()
            && $order->status === 'in_assembly'
            && $next === 'ready';
    }

    public function print(User $user, Order $order): bool
    {
        return $user->isOwner();
    }
}
