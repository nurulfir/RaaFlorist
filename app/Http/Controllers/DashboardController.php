<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $this->authorize('viewDashboard');

        $now = now();

        // Tanpa cache: metrik harus langsung mencerminkan pesanan/stok terbaru.
        $monthOrders = Order::whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()]);

        $stats = [
            'total_orders' => (clone $monthOrders)->count(),
            'revenue' => (float) (clone $monthOrders)->where('status', '!=', 'cancelled')->sum('total_amount'),
            'in_production' => Order::whereIn('status', ['confirmed', 'in_assembly'])->count(),
            'low_stock' => Material::whereColumn('stock', '<=', 'min_stock')->count(),
        ];

        $lowStock = Material::whereColumn('stock', '<=', 'min_stock')
            ->orderByRaw('stock / NULLIF(min_stock, 0) asc')
            ->get();

        $latestOrders = Order::with(['details.product'])
            ->latest()
            ->take(8)
            ->get();

        $deliveriesToday = Order::with(['details.product'])
            ->whereDate('delivery_date', today())
            ->whereIn('status', ['confirmed', 'in_assembly', 'ready'])
            ->orderBy('delivery_date')
            ->get();

        $statusCounts = Order::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('dashboard', [
            'stats' => $stats,
            'lowStock' => $lowStock,
            'latestOrders' => $latestOrders,
            'deliveriesToday' => $deliveriesToday,
            'statusCounts' => $statusCounts,
        ]);
    }
}
