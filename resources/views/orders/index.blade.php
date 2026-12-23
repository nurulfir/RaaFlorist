@extends('layouts.app')

@section('title', 'Pesanan')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow"><span class="live"></span> Manajemen Pesanan · FR-04</div>
        <h1 class="page-title">Manajemen Pesanan</h1>
        <p class="page-sub">Antrean pesanan prioritas, urut jadwal kirim terdekat.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('orders.create') }}" class="btn btn-primary"><x-icon name="plus-circle" :size="17" /> Pesanan Baru</a>
    </div>
</div>

<div class="tabs" style="margin-bottom:18px">
    <a class="tab {{ $activeStatus === '' ? 'active' : '' }}" href="{{ route('orders.index') }}">
        Semua Pesanan <span class="count">{{ $statusCounts->sum() }}</span>
    </a>
    @foreach(\App\Enums\OrderStatus::cases() as $status)
        <a class="tab {{ $activeStatus === $status->value ? 'active' : '' }}"
           href="{{ route('orders.index', ['status' => $status->value]) }}">
            {{ $status->label() }} <span class="count">{{ $statusCounts->get($status->value, 0) }}</span>
        </a>
    @endforeach
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>No. Order &amp; Pemesan</th>
                <th>Rincian Buket</th>
                <th>Jadwal Kirim</th>
                <th>Total (Rp)</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
                @php
                    $st = \App\Enums\OrderStatus::from($order->status);
                    $isUrgent = $order->delivery_date->isPast() && ! in_array($order->status, ['completed', 'cancelled'], true);
                @endphp
                <tr>
                    <td>
                        <div class="cell-strong">{{ $order->order_number }}</div>
                        <div class="cell-muted">{{ $order->customer_name }}<br>{{ $order->customer_phone ?: '—' }}</div>
                    </td>
                    <td>
                        <div class="cell-strong">{{ $order->productName() }}</div>
                        <div class="cell-muted">{{ $order->details->count() }} komponen bahan</div>
                    </td>
                    <td>
                        <div class="cell-strong" style="color:{{ $isUrgent ? 'var(--danger)' : 'inherit' }}">
                            {{ $order->delivery_date->format('d M Y') }}, {{ $order->delivery_date->format('H:i') }} WIB
                        </div>
                        <div class="cell-muted">{{ $isUrgent ? 'Lewat jadwal' : $order->delivery_date->diffForHumans() }}</div>
                    </td>
                    <td class="money">{{ rupiah($order->total_amount) }}</td>
                    <td><span class="tag tag-{{ $st->tone() }}">{{ $st->label() }}</span></td>
                    <td>
                        <a class="btn btn-secondary btn-sm" href="{{ route('orders.show', $order) }}">
                            <x-icon name="eye" :size="14" /> Detail
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty">Tidak ada pesanan pada filter ini.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">{{ $orders->links() }}</div>
</div>
@endsection
