<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Concerns\TransitionsOrderStatus;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    use TransitionsOrderStatus;

    public function __construct(protected OrderService $orders)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);

        $status = $request->string('status')->toString();

        $query = Order::with(['details.product'])
            ->orderBy('delivery_date');

        if (OrderStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        if ($request->filled('q')) {
            $q = mb_strtolower($request->string('q'));
            $query->where(function ($builder) use ($q) {
                $builder->whereRaw('LOWER(order_number) LIKE ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(customer_name) LIKE ?', ["%{$q}%"]);
            });
        }

        $statusCounts = Order::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('orders.index', [
            'orders' => $query->paginate(10)->withQueryString(),
            'statusCounts' => $statusCounts,
            'activeStatus' => $status,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Order::class);

        return view('orders.create', [
            'products' => Product::all()->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            'materials' => Material::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Order::class);

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'delivery_date' => ['required', 'date'],
            'greeting_card_text' => ['nullable', 'string'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'details.*.material_id' => ['required', 'integer', 'exists:materials,id'],
            'details.*.material_quantity_used' => ['required', 'numeric', 'gt:0'],
            'details.*.quantity_product' => ['nullable', 'integer', 'min:1'],
            'details.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'details.*.is_main' => ['nullable', 'boolean'],
            'details.*.custom_notes' => ['nullable', 'string'],
            'action' => ['nullable', 'in:draft,confirm'],
        ]);

        try {
            $order = DB::transaction(function () use ($data, $request) {
                $order = $this->orders->createOrder($data, $request->user());

                if ($request->input('action') === 'confirm') {
                    $this->orders->confirm($order);
                }

                return $order;
            });
        } catch (InsufficientStockException $e) {
            return back()->withErrors(['details' => $e->getMessage()])->withInput();
        }

        return redirect()->route('orders.show', $order)
            ->with('success', $request->input('action') === 'confirm'
                ? "Pesanan {$order->order_number} dikonfirmasi & stok bahan dipotong otomatis."
                : "Pesanan {$order->order_number} berhasil disimpan.");
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $order->load(['details.material', 'details.product', 'creator']);

        return view('orders.show', [
            'order' => $order,
            'nextStatuses' => $order->statusEnum()->nextStatuses(),
        ]);
    }

    public function confirm(Order $order): RedirectResponse
    {
        $this->authorize('confirm', $order);

        try {
            $this->orders->confirm($order);
        } catch (InsufficientStockException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', "Pesanan {$order->order_number} dikonfirmasi. Stok bahan baku dipotong otomatis.");
    }
}
