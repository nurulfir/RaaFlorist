<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Material;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ProductionController extends Controller
{
    public function __construct(protected OrderService $orders)
    {
    }

    /** FR-06: papan produksi florist, urut delivery_date terdekat. */
    public function index(Request $request): View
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
            'activeStatus' => $request->string('tab')->toString(),
        ]);
    }

    public function transition(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_column(OrderStatus::cases(), 'value'))],
        ]);

        if (! Gate::forUser($request->user())->allows('transition', [$order, $data['status']])) {
            throw new AccessDeniedHttpException('Anda tidak memiliki akses memindahkan status pesanan ini.');
        }

        try {
            $this->orders->transition($order, $data['status']);
        } catch (InsufficientStockException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', "Pesanan {$order->order_number} dipindahkan ke {$data['status']}.");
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

        try {
            $this->orders->reportSpoilage($material, (float) $data['quantity'], $data['reason']);
        } catch (InsufficientStockException | ValidationException $e) {
            return back()->withErrors($e->errors() ?? ['quantity' => $e->getMessage()])->withInput();
        }

        return back()->with('success', "Penyesuaian stok {$material->name} tercatat (-{$data['quantity']}).");
    }
}
