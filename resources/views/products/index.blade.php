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

<div class="card">
    <div class="row-between" style="margin-bottom:16px">
        <form class="search" style="width:340px" method="GET" action="{{ route('products.index') }}">
            <x-icon name="search" :size="16" />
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
                            <div class="thumb"><x-icon name="flower" :size="18" /></div>
                            <span class="cell-strong">{{ $product->name }}</span>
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
                    <td class="cell-muted">{{ $product->order_details_count ?? $product->orderDetails()->count() }} baris detail</td>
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
