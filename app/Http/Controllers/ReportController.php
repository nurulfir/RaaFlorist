<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /** FR-08: laporan omzet, estimasi HPP, dan laba kotor per rentang tanggal. */
    public function index(Request $request): View
    {
        $this->authorize('viewReports');

        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to') ?? now()->endOfMonth();

        $orders = Order::with(['details.material', 'details.product'])
            ->whereNotNull('delivery_date')
            ->whereDate('delivery_date', '>=', $from->toDateString())
            ->whereDate('delivery_date', '<=', $to->toDateString())
            ->where('status', '!=', 'cancelled')
            ->orderBy('delivery_date')
            ->get();

        $revenue = (float) $orders->sum('total_amount');

        $hpp = 0.0;
        foreach ($orders as $order) {
            foreach ($order->details as $detail) {
                $hpp += $detail->material_quantity_used * ($detail->material->cost_price ?? 0);
            }
        }

        $grossProfit = $revenue - $hpp;
        $margin = $revenue > 0 ? round(($grossProfit / $revenue) * 100, 1) : 0;

        return view('reports.index', [
            'orders' => $orders->take(50),
            'revenue' => $revenue,
            'hpp' => $hpp,
            'grossProfit' => $grossProfit,
            'margin' => $margin,
            'orderCount' => $orders->count(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'avgOrder' => $orders->count() > 0 ? $revenue / $orders->count() : 0,
        ]);
    }
}
