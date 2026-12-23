@extends('layouts.app')

@section('title', 'Laporan Keuangan')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow"><span class="live"></span> Laporan Penjualan &amp; Laba · FR-08</div>
        <h1 class="page-title">Laporan Keuangan &amp; Profitabilitas</h1>
        <p class="page-sub">Total omzet, estimasi HPP bahan terpakai (<code>material_quantity_used &times; cost_price</code>), dan selisih laba kotor per rentang tanggal.</p>
    </div>
    <div class="page-actions">
        <form class="row" method="GET" action="{{ route('reports.index') }}">
            <div class="field">
                <label class="label small" for="from">Dari</label>
                <input class="input" type="date" id="from" name="from" value="{{ $from }}">
            </div>
            <div class="field">
                <label class="label small" for="to">Sampai</label>
                <input class="input" type="date" id="to" name="to" value="{{ $to }}">
            </div>
            <button class="btn btn-primary" type="submit" style="margin-top:22px"><x-icon name="filter" :size="15" /> Terapkan</button>
        </form>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-label">Total Pendapatan (Omzet)</div>
            <div class="stat-icon"><x-icon name="wallet" :size="20" /></div>
        </div>
        <div class="stat-value sm">{{ rupiah($revenue) }}</div>
        <div class="stat-foot"><span class="pill-up">{{ $orderCount }} pesanan</span><span>{{ \Illuminate\Support\Carbon::parse($from)->format('d M') }} – {{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}</span></div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-label">HPP Bahan Baku (COGS)</div>
            <div class="stat-icon rose"><x-icon name="box" :size="20" /></div>
        </div>
        <div class="stat-value sm">{{ rupiah($hpp) }}</div>
        <div class="stat-foot">
            <span class="pill-rose">{{ $revenue > 0 ? number_format(($hpp / $revenue) * 100, 1, ',', '.') : '0,0' }}% dari omzet</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-label">Laba Kotor (Gross Profit)</div>
            <div class="stat-icon"><x-icon name="trending" :size="20" /></div>
        </div>
        <div class="stat-value sm" style="color:{{ $grossProfit >= 0 ? 'var(--primary)' : 'var(--danger)' }}">{{ rupiah($grossProfit) }}</div>
        <div class="stat-foot"><span class="pill-up">Margin {{ number_format($margin, 1, ',', '.') }}%</span></div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-label">Rata-rata Nilai Pesanan</div>
            <div class="stat-icon amber"><x-icon name="chart" :size="20" /></div>
        </div>
        <div class="stat-value sm">{{ rupiah($avgOrder) }}</div>
        <div class="stat-foot"><span class="pill-slate">AOV periode berjalan</span></div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-head">
        <div>
            <div class="card-title">Tabel Rincian Transaksi &amp; Keuntungan per Pesanan</div>
            <div class="card-desc">Selisih harga jual dengan akumulasi pemakaian bahan baku (BOM)</div>
        </div>
        <span class="tag tag-sage">{{ $orders->count() }} transaksi</span>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>No. Order</th>
                <th>Tanggal Kirim</th>
                <th>Pelanggan</th>
                <th>Produk Buket</th>
                <th>Harga Jual</th>
                <th>Biaya Bahan (HPP)</th>
                <th>Laba Kotor</th>
                <th>Margin</th>
            </tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
                @php
                    $orderHpp = 0;
                    foreach ($order->details as $d) {
                        $orderHpp += $d->material_quantity_used * ($d->material->cost_price ?? 0);
                    }
                    $profit = $order->total_amount - $orderHpp;
                    $m = $order->total_amount > 0 ? round(($profit / $order->total_amount) * 100, 1) : 0;
                @endphp
                <tr>
                    <td class="cell-strong">
                        <a href="{{ route('orders.show', $order) }}">{{ $order->order_number }}</a>
                    </td>
                    <td class="cell-muted">{{ $order->delivery_date->format('d M Y') }}</td>
                    <td>{{ $order->customer_name }}</td>
                    <td>{{ $order->productName() }}</td>
                    <td class="money">{{ rupiah($order->total_amount) }}</td>
                    <td class="money" style="color:var(--danger)">{{ rupiah($orderHpp) }}</td>
                    <td class="money">{{ rupiah($profit) }}</td>
                    <td><span class="tag {{ $m >= 50 ? 'tag-sage' : 'tag-amber' }}">{{ number_format($m, 1, ',', '.') }}%</span></td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty">Tidak ada transaksi pada rentang tanggal ini.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
