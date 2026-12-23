<?php

namespace App\Http\Controllers;

use App\Enums\MaterialCategory;
use App\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Material::class);

        $query = Material::query()->orderBy('name');

        if ($request->filled('q')) {
            $q = mb_strtolower($request->string('q'));
            $query->where(function ($builder) use ($q) {
                $builder->whereRaw('LOWER(name) LIKE ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(category) LIKE ?', ["%{$q}%"]);
            });
        }

        $status = $request->query('status');

        if (filled($status) && $status !== 'semua') {
            if ($status === 'kritis') {
                $query->whereColumn('stock', '<=', 'min_stock');
            } elseif ($status === 'aman') {
                $query->whereColumn('stock', '>', 'min_stock');
            }
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        $materials = $query->paginate(10)->withQueryString();

        return view('materials.index', [
            'materials' => $materials,
            'categories' => MaterialCategory::cases(),
            'lowStockCount' => Material::whereColumn('stock', '<=', 'min_stock')->count(),
            'totalValue' => Material::selectRaw('SUM(stock * cost_price) as value')->value('value') ?? 0,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Material::class);

        return view('materials.form', [
            'material' => new Material(['category' => 'flower', 'unit' => 'tangkai', 'min_stock' => 5]),
            'categories' => MaterialCategory::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Material::class);

        Material::create($this->validated($request));

        return redirect()->route('materials.index')->with('success', 'Bahan baku berhasil ditambahkan.');
    }

    public function edit(Material $material): View
    {
        $this->authorize('update', $material);

        return view('materials.form', [
            'material' => $material,
            'categories' => MaterialCategory::cases(),
        ]);
    }

    public function update(Request $request, Material $material): RedirectResponse
    {
        $this->authorize('update', $material);

        $material->update($this->validated($request, true));

        return redirect()->route('materials.index')->with('success', 'Bahan baku berhasil diperbarui.');
    }

    public function destroy(Material $material): RedirectResponse
    {
        $this->authorize('delete', $material);

        $material->delete();

        return redirect()->route('materials.index')->with('success', 'Bahan baku berhasil dihapus.');
    }

    protected function validated(Request $request, bool $isUpdate = false): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:flower,wrapping,ribbon,accessory,other'],
            'unit' => ['required', 'string', 'max:50'],
            'stock' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['required', 'numeric', 'min:0'],
        ]);
    }
}
