@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow"><span class="live"></span> Ringkasan Operasional · Live Real-Time</div>
        <h1 class="page-title">Dashboard Ikhtisar Bisnis</h1>
        <p class="page-sub">Pemantauan pesanan harian, utilitas floristry, dan logistik gerai Raaflorist.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('orders.create') }}" class="btn btn-primary">
            <x-icon name="plus-circle" :size="17" /> Buat Pesanan Baru
        </a>
        <a href="{{ route('reports.index') }}" class="btn btn-secondary">
            <x-icon name="file" :size="17" /> Laporan Bulanan
        </a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-label">Total Pesanan ({{ now()->format('F Y') }})</div>
            <div class="stat-icon"><x-icon name="clipboard" :size="20" /></div>
        </div>
        <div class="stat-value">{{ $stats['total_orders'] }}</div>
        <div class="stat-foot">
            <span class="pill-slate">Bulan berjalan</span>
            <span>seluruh status transaksi</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-label">Total Pendapatan</div>
            <div class="stat-icon"><x-icon name="wallet" :size="20" /></div>
        </div>
        <div class="stat-value sm">{{ rupiah($stats['revenue']) }}</div>
        <div class="stat-foot">
            <span class="pill-up">Omzet bulan ini</span>
            <span>tidak termasuk pembatalan</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-label">Produksi Aktif</div>
            <div class="stat-icon"><x-icon name="scissors" :size="20" /></div>
        </div>
        <div class="stat-value sm">{{ $stats['in_production'] }} Buket</div>
        <div class="stat-foot">
            <span class="pill-slate">{{ $statusCounts->get('confirmed', 0) }} Antre</span>
            <span class="pill-slate">{{ $statusCounts->get('in_assembly', 0) }} Perakitan</span>
            <span class="pill-up">{{ $statusCounts->get('ready', 0) }} Siap</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-label">Peringatan Stok</div>
            <div class="stat-icon rose"><x-icon name="alert" :size="20" /></div>
        </div>
        <div class="stat-value rose">{{ $stats['low_stock'] }} Bahan</div>
        <div class="stat-foot">
            <span class="pill-rose">Perlu PO Segera</span>
            <span>stok &le; batas minimum</span>
        </div>
    </div>
</div>

<div class="grid-main" style="margin-top:18px">
    <div class="card">
        <div class="card-head">
            <div>
                <div class="card-title">Pesanan Terbaru</div>
                <div class="card-desc">Transaksi yang baru dicatat oleh owner</div>
            </div>
            <a href="{{ route('orders.index') }}" class="btn btn-secondary btn-sm">Lihat Semua <x-icon name="arrow-right" :size="14" /></a>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>No. Order</th>
                    <th>Pelanggan</th>
                    <th>Produk Buket</th>
                    <th>Jadwal Kirim</th>
                    <th>Total (Rp)</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse($latestOrders as $order)
                    <tr>
                        <td class="cell-strong">
                            <a href="{{ route('orders.show', $order) }}">{{ $order->order_number }}</a>
                        </td>
                        <td>
                            <div class="cell-strong">{{ $order->customer_name }}</div>
                            <div class="cell-muted">{{ $order->customer_phone ?: '—' }}</div>
                        </td>
                        <td>{{ $order->productName() }}</td>
                        <td class="cell-muted">
                            {{ $order->delivery_date->format('d M Y') }}<br>
                            {{ $order->delivery_date->format('H:i') }} WIB
                        </td>
                        <td class="money">{{ rupiah($order->total_amount) }}</td>
                        <td>
                            @php $st = \App\Enums\OrderStatus::from($order->status); @endphp
                            <span class="tag tag-{{ $st->tone() }}">{{ $st->label() }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty">Belum ada pesanan.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-head">
                <div class="card-title">Jadwal Kirim Hari Ini</div>
                <span class="tag tag-sage">{{ $deliveriesToday->count() }} Rute</span>
            </div>
            <div class="timeline">
                @forelse($deliveriesToday as $order)
                    <div class="tl-item">
                        <span class="tl-dot {{ $order->status === 'ready' ? '' : 'dim' }}"></span>
                        <div class="tl-body">
                            <div class="row-between">
                                <span class="tl-time">{{ $order->delivery_date->format('H:i') }} WIB</span>
                                <span class="tag tag-{{ \App\Enums\OrderStatus::from($order->status)->tone() }}">
                                    {{ \App\Enums\OrderStatus::from($order->status)->label() }}
                                </span>
                            </div>
                            <div class="tl-no">{{ $order->order_number }}</div>
                            <div class="tl-meta">{{ $order->customer_name }} · {{ $order->productName() }}</div>
                        </div>
                    </div>
                @empty
                    <div class="empty" style="padding:20px 0">Tidak ada pengiriman hari ini.</div>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div class="card-title">Peringatan Bahan Kritis</div>
                <span class="tag tag-rose">Urgent</span>
            </div>
            <p class="card-desc mb-4">Bahan di bawah batas minimum pengadaan florist harian.</p>

            <div class="alert-list">
                @forelse($lowStock as $material)
                    <div class="alert-item">
                        <div>
                            <div class="t"><span class="badge-dot red"></span> {{ $material->name }}</div>
                            <div class="s">Sisa {{ rtrim(rtrim(number_format($material->stock, 2, ',', '.'), '0'), '.') }} {{ $material->unit }} (Min. {{ rtrim(rtrim(number_format($material->min_stock, 2, ',', '.'), '0'), '.') }} {{ $material->unit }})</div>
                        </div>
                        <a href="{{ route('materials.index', ['status' => 'kritis']) }}" class="btn btn-sm">Pesan Ulang</a>
                    </div>
                @empty
                    <div class="empty" style="padding:16px 0">Semua stok bahan aman.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
