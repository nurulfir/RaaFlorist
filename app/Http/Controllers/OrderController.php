<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orders)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);

        $status = $request->string('status')->toString();

        $query = Order::with(['details.product', 'details.material'])
            ->orderBy('delivery_date');

        if (in_array($status, array_column(OrderStatus::cases(), 'value'), true)) {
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
            'products' => Product::orderBy('category')->orderBy('code')->get(),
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
            'nextStatuses' => $this->allowedTransitions($order),
        ]);
    }

    public function confirm(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('confirm', $order);

        try {
            $this->orders->confirm($order);
        } catch (InsufficientStockException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', "Pesanan {$order->order_number} dikonfirmasi. Stok bahan baku dipotong otomatis.");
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

        return back()->with('success', "Status pesanan {$order->order_number} diperbarui menjadi {$data['status']}.");
    }

    protected function allowedTransitions(Order $order): array
    {
        return match ($order->status) {
            OrderStatus::Pending->value => ['confirmed', 'in_assembly', 'cancelled'],
            OrderStatus::Confirmed->value => ['in_assembly', 'cancelled'],
            OrderStatus::InAssembly->value => ['ready'],
            OrderStatus::Ready->value => ['completed'],
            default => [],
        };
    }
}
