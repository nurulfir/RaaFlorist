@extends('layouts.app')

@section('title', 'Katalog Buket')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow"><span class="live"></span> Katalog Produk · FR-03</div>
        <h1 class="page-title">Katalog Buket</h1>
        <p class="page-sub">Daftar produk buket dengan kode SKU unik, harga jual, dan penanda status stok siap jual.</p>
    </div>
    <div class="page-actions">
        @can('create', App\Models\Product::class)
            <a href="{{ route('products.create') }}" class="btn btn-primary">
                <x-icon name="plus-circle" :size="17" /> Tambah Produk
            </a>
        @endcan
    </div>
</div>

<div class="tabs" style="margin-bottom:18px">
    <a class="tab {{ $activeCategory === null ? 'active' : '' }}" href="{{ route('products.index', array_filter(['q' => request('q')])) }}">
        Semua <span class="count">{{ $totalProducts }}</span>
    </a>
    @foreach(\App\Enums\ProductCategory::cases() as $category)
        <a class="tab {{ $activeCategory === $category ? 'active' : '' }}"
           href="{{ route('products.index', array_filter(['category' => $category->value, 'q' => request('q')])) }}">
            {{ $category->label() }} <span class="count">{{ $categoryCounts->get($category->value, 0) }}</span>
        </a>
    @endforeach
</div>

<div class="card">
    <div class="row-between" style="margin-bottom:16px">
        <form class="search" style="width:340px" method="GET" action="{{ route('products.index') }}">
            <x-icon name="search" :size="16" />
            @if($activeCategory)
                <input type="hidden" name="category" value="{{ $activeCategory->value }}">
            @endif
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama buket atau kode SKU...">
        </form>
        <span class="small muted">{{ $products->total() }} produk terdaftar</span>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Produk</th>
                <th>Kode SKU</th>
                <th>Harga Jual</th>
                <th>Status Stok</th>
                <th>Dipakai di Pesanan</th>
                @can('create', App\Models\Product::class)
                    <th>Aksi</th>
                @endcan
            </tr>
            </thead>
            <tbody>
            @forelse($products as $product)
                <tr>
                    <td>
                        <div class="row-flex">
                            @if($product->imageUrl())
                                <a class="thumb thumb-photo" href="{{ $product->imageUrl() }}" target="_blank" title="Lihat foto">
                                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy">
                                </a>
                            @else
                                <div class="thumb"><x-icon name="flower" :size="18" /></div>
                            @endif
                            <div>
                                <div class="cell-strong">{{ $product->name }}</div>
                                @if($product->category)
                                    <div class="cell-muted">{{ $product->category->label() }}</div>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td><span class="tag tag-outline">{{ $product->code }}</span></td>
                    <td class="money">{{ rupiah($product->selling_price) }}</td>
                    <td>
                        @if($product->is_ready_stock)
                            <span class="tag tag-sage"><x-icon name="check" :size="12" /> Ready Stock</span>
                        @else
                            <span class="tag tag-amber"><x-icon name="clock" :size="12" /> Pre-Order</span>
                        @endif
                    </td>
                    <td class="cell-muted">{{ $product->order_details_count }} baris detail</td>
                    @can('create', App\Models\Product::class)
                        <td>
                            <div class="row" style="gap:6px">
                                <a class="btn btn-secondary btn-sm" href="{{ route('products.edit', $product) }}"><x-icon name="edit" :size="14" /></a>
                                <form method="POST" action="{{ route('products.destroy', $product) }}"
                                      onsubmit="return confirm('Hapus produk {{ $product->name }}?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-soft btn-sm" type="submit"><x-icon name="trash" :size="14" /></button>
                                </form>
                            </div>
                        </td>
                    @endcan
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty">Belum ada produk di katalog.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">{{ $products->links() }}</div>
</div>
@endsection
