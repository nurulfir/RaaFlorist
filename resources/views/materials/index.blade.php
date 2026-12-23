@extends('layouts.app')

@section('title', 'Inventaris Bahan')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow"><span class="live"></span> Katalog &amp; Pergudangan</div>
        <h1 class="page-title">Inventaris Bahan &amp; Stok Bunga</h1>
        <p class="page-sub">Pantau kesebaran tangkai bunga, kelengkapan wrapping, dan cegah kekurangan stok pesanan aktif.</p>
    </div>
    <div class="page-actions">
        @can('create', App\Models\Material::class)
            <a href="{{ route('materials.create') }}" class="btn btn-primary">
                <x-icon name="plus-circle" :size="17" /> Tambah Bahan Baru
            </a>
        @endcan
    </div>
</div>

<div class="stat-grid cols-3">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-label">Total Nilai Inventaris</div>
            <div class="stat-icon"><x-icon name="wallet" :size="20" /></div>
        </div>
        <div class="stat-value sm">{{ rupiah($totalValue) }}</div>
        <div class="stat-foot"><span class="pill-slate">{{ $materials->total() }} jenis bahan</span></div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-label">Bahan Kritis / Di Bawah Min</div>
            <div class="stat-icon rose"><x-icon name="alert" :size="20" /></div>
        </div>
        <div class="stat-value sm rose">{{ $lowStockCount }} Bahan</div>
        <div class="stat-foot"><span class="pill-rose">Perlu PO Segera</span></div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-label">Kategori Terpantau</div>
            <div class="stat-icon"><x-icon name="layers" :size="20" /></div>
        </div>
        <div class="stat-value sm">{{ count($categories) }} Kategori</div>
        <div class="stat-foot"><span class="pill-slate">flower · wrapping · ribbon · accessory · other</span></div>
    </div>
</div>

<div class="card mt-4">
    <div class="row-between" style="margin-bottom:16px">
        <form class="row" method="GET" action="{{ route('materials.index') }}">
            <div class="search" style="width:300px">
                <x-icon name="search" :size="16" />
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama bahan...">
            </div>
            <select class="select" name="category" style="width:190px;height:42px">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->value }}" @selected(request('category') === $cat->value)>{{ $cat->label() }}</option>
                @endforeach
            </select>
            <button class="btn btn-secondary btn-sm" type="submit"><x-icon name="filter" :size="15" /> Terapkan</button>
        </form>

        <div class="tabs">
            @foreach(['semua' => 'Semua', 'aman' => 'Aman', 'kritis' => 'Kritis / Habis'] as $key => $label)
                <a class="tab {{ request('status', 'semua') === $key ? 'active' : '' }}"
                   href="{{ route('materials.index', array_merge(request()->query(), ['status' => $key])) }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Bahan &amp; SKU</th>
                <th>Kategori</th>
                <th>Satuan</th>
                <th>Stok Saat Ini</th>
                <th>Stok Min</th>
                <th>Harga Beli (HPP)</th>
                <th>Status</th>
                @can('create', App\Models\Material::class)
                    <th>Aksi</th>
                @endcan
            </tr>
            </thead>
            <tbody>
            @forelse($materials as $material)
                <tr>
                    <td>
                        <div class="row-flex">
                            <div class="thumb"><x-icon name="flower" :size="18" /></div>
                            <div>
                                <div class="cell-strong">{{ $material->name }}</div>
                                <div class="cell-muted">#{{ str_pad($material->id, 4, '0', STR_PAD_LEFT) }} · {{ \App\Enums\MaterialCategory::from($material->category)->label() }}</div>
                            </div>
                        </div>
                    </td>
                    <td><span class="tag tag-outline">{{ \App\Enums\MaterialCategory::from($material->category)->label() }}</span></td>
                    <td class="cell-muted">{{ $material->unit }}</td>
                    <td>
                        <div class="cell-strong" style="color:{{ $material->isLowStock() ? 'var(--danger)' : 'inherit' }}">
                            {{ rtrim(rtrim(number_format($material->stock, 2, ',', '.'), '0'), '.') }} {{ $material->unit }}
                        </div>
                        @php $pct = $material->min_stock > 0 ? min(100, ($material->stock / ($material->min_stock * 2)) * 100) : 100; @endphp
                        <div class="bar {{ $material->isLowStock() ? 'low' : '' }}" style="margin-top:6px">
                            <i style="width:{{ $pct }}%"></i>
                        </div>
                    </td>
                    <td class="cell-muted">{{ rtrim(rtrim(number_format($material->min_stock, 2, ',', '.'), '0'), '.') }} {{ $material->unit }}</td>
                    <td class="money">{{ rupiah($material->cost_price) }}/{{ $material->unit }}</td>
                    <td>
                        @if($material->status() === 'kritis')
                            <span class="tag tag-rose"><x-icon name="alert" :size="12" /> Kritis</span>
                        @elseif($material->status() === 'habis')
                            <span class="tag tag-rose"><x-icon name="alert" :size="12" /> Habis</span>
                        @else
                            <span class="tag tag-sage"><x-icon name="check" :size="12" /> Aman</span>
                        @endif
                    </td>
                    @can('create', App\Models\Material::class)
                        <td>
                            <div class="row" style="gap:6px">
                                <a class="btn btn-secondary btn-sm" href="{{ route('materials.edit', $material) }}"><x-icon name="edit" :size="14" /></a>
                                <form method="POST" action="{{ route('materials.destroy', $material) }}"
                                      onsubmit="return confirm('Hapus bahan {{ $material->name }}?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-soft btn-sm" type="submit"><x-icon name="trash" :size="14" /></button>
                                </form>
                            </div>
                        </td>
                    @endcan
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty">Tidak ada bahan ditemukan.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">{{ $materials->links() }}</div>
</div>
@endsection
