<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\View\View;

class PrintController extends Controller
{
    /** FR-07: daftar dokumen siap cetak (invoice & kartu ucapan). */
    public function index()
    {
        $this->authorize('viewAny', \App\Models\Order::class);

        return view('print.index', [
            'orders' => \App\Models\Order::with(['details.product'])->latest()->paginate(10),
        ]);
    }

    /** FR-07: cetak invoice transaksi. */
    public function invoice(Order $order): View
    {
        $this->authorize('print', $order);

        $order->load(['details.material', 'details.product', 'creator']);

        return view('print.invoice', ['order' => $order]);
    }

    /** FR-07: cetak kartu ucapan siap potong. */
    public function card(Order $order): View
    {
        $this->authorize('print', $order);

        $order->load(['details.product', 'creator']);

        return view('print.card', ['order' => $order]);
    }
}
