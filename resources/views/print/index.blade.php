@extends('layouts.app')

@section('title', 'Dokumen Cetak')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow"><span class="live"></span> Dokumen &amp; Percetakan · FR-07</div>
        <h1 class="page-title">Dokumen Cetak &amp; Kartu Ucapan</h1>
        <p class="page-sub">Cetak invoice transaksi resmi dan kartu ucapan siap potong untuk setiap pesanan.</p>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>No. Order</th>
                <th>Pelanggan</th>
                <th>Produk</th>
                <th>Total</th>
                <th>Kartu Ucapan</th>
                <th>Aksi Cetak</th>
            </tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
                <tr>
                    <td class="cell-strong">{{ $order->order_number }}</td>
                    <td>{{ $order->customer_name }}</td>
                    <td>{{ $order->productName() }}</td>
                    <td class="money">{{ rupiah($order->total_amount) }}</td>
                    <td>
                        @if($order->greeting_card_text)
                            <span class="tag tag-sage"><x-icon name="check" :size="12" /> Tersedia</span>
                        @else
                            <span class="tag tag-slate">Kosong</span>
                        @endif
                    </td>
                    <td>
                        <div class="row" style="gap:6px">
                            <a class="btn btn-secondary btn-sm" href="{{ route('print.invoice', $order) }}">
                                <x-icon name="printer" :size="14" /> Invoice
                            </a>
                            <a class="btn btn-secondary btn-sm" href="{{ route('print.card', $order) }}">
                                <x-icon name="gift" :size="14" /> Kartu Ucapan
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty">Belum ada pesanan untuk dicetak.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $orders->links() }}</div>
</div>
@endsection
