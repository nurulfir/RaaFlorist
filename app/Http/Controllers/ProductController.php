<?php

namespace App\Http\Controllers;

use App\Enums\ProductCategory;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $query = Product::query()->withCount('orderDetails');

        $category = ProductCategory::tryFrom($request->string('category')->toString());

        if ($category) {
            // SKU memuat jumlah tangkai (06, 10, 50) sehingga urutannya benar.
            $query->where('category', $category->value)->orderBy('code');
        } else {
            $query->orderBy('name');
        }

        if ($request->filled('q')) {
            $q = mb_strtolower($request->string('q'));
            $query->where(function ($builder) use ($q) {
                $builder->whereRaw('LOWER(name) LIKE ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(code) LIKE ?', ["%{$q}%"]);
            });
        }

        $products = $query->paginate(10)->withQueryString();

        return view('products.index', [
            'products' => $products,
            'activeCategory' => $category,
            'categoryCounts' => Product::toBase()
                ->selectRaw('category, COUNT(*) as total')
                ->whereNotNull('category')
                ->groupBy('category')
                ->pluck('total', 'category'),
            'totalProducts' => Product::count(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('products.form', ['product' => new Product(['is_ready_stock' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Product::class);

        Product::create($this->validated($request));

        return redirect()->route('products.index')->with('success', 'Produk buket berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('products.form', ['product' => $product]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $product->update($this->validated($request));

        return redirect()->route('products.index')->with('success', 'Produk buket berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produk buket berhasil dihapus.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:100', 'unique:products,code' . ($request->route('product') ? ',' . $request->route('product')->id : '')],
            'name' => ['required', 'string', 'max:255'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'category' => ['nullable', Rule::enum(ProductCategory::class)],
            'is_ready_stock' => ['nullable', 'boolean'],
        ]);

        $data['is_ready_stock'] = $request->boolean('is_ready_stock');

        return $data;
    }
}
