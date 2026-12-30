<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\TransitionsOrderStatus;
use App\Models\Material;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductionController extends Controller
{
    use TransitionsOrderStatus;

    public function __construct(protected OrderService $orders)
    {
    }

    /** FR-06: papan produksi florist, urut delivery_date terdekat. */
    public function index(): View
    {
        $boards = Order::with(['details.material', 'details.product'])
            ->whereIn('status', ['confirmed', 'in_assembly', 'ready'])
            ->orderBy('delivery_date')
            ->orderBy('id')
            ->get()
            ->groupBy('status');

        return view('production.index', [
            'confirmed' => $boards->get('confirmed', collect()),
            'inAssembly' => $boards->get('in_assembly', collect()),
            'ready' => $boards->get('ready', collect()),
            'materials' => Material::orderBy('name')->get(),
        ]);
    }

    /** FR-06: florist melaporkan penyesuaian bahan rusak/layu. */
    public function spoilage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'material_id' => ['required', 'integer', 'exists:materials,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $material = Material::findOrFail($data['material_id']);

        $this->orders->reportSpoilage($material, (float) $data['quantity']);

        return back()->with('success', "Penyesuaian stok {$material->name} tercatat (-{$data['quantity']}).");
    }
}
