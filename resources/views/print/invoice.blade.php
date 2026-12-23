@extends('layouts.print')

@section('title', 'Invoice '.$order->order_number)

@section('content')
@php
    $hpp = 0;
    foreach ($order->details as $d) {
        $hpp += $d->material_quantity_used * ($d->material->cost_price ?? 0);
    }
@endphp

<div class="print-sheet card">
    <div class="invoice-head">
        <div>
            <div class="row" style="gap:10px">
                <div class="brand-mark"><x-icon name="flower" :size="20" /></div>
                <div>
                    <div class="brand-name">RAAFLORIST</div>
                    <div class="brand-sub">Floristry Management</div>
                </div>
            </div>
            <p class="small muted" style="margin-top:14px;max-width:34ch">
                Jl. Senopati No. 42, Kebayoran Baru, Jakarta Selatan<br>
                WhatsApp: +62 811-9900 · billing@raaflorist.id
            </p>
        </div>
        <div class="invoice-meta">
            <div class="section-label">Faktur Penjualan</div>
            <div style="font-size:22px;font-weight:800;letter-spacing:-0.02em;margin-top:6px">INV/{{ now()->format('Ymd') }}/{{ $order->order_number }}</div>
            <div class="muted" style="margin-top:6px">{{ $order->created_at->format('d M Y, H:i') }} WIB</div>
            <div style="margin-top:8px">
                <span class="tag {{ $order->status === 'completed' ? 'tag-sage' : 'tag-amber' }}">
                    STATUS: {{ strtoupper(\App\Enums\OrderStatus::from($order->status)->label()) }}
                </span>
            </div>
        </div>
    </div>

    <div class="grid-2" style="margin-top:24px">
        <div>
            <div class="section-label">Informasi Pemesan (Bill To)</div>
            <div style="margin-top:8px">
                <div class="strong">{{ $order->customer_name }}</div>
                <div class="muted small">{{ $order->customer_phone ?: '—' }}</div>
            </div>
        </div>
        <div>
            <div class="section-label">Jadwal Pengiriman (Ship To)</div>
            <div style="margin-top:8px">
                <div class="strong">{{ $order->delivery_date->format('d M Y, H:i') }} WIB</div>
                <div class="muted small">{{ $order->productName() }}</div>
            </div>
        </div>
    </div>

    <div class="table-wrap" style="margin-top:24px">
        <table class="table">
            <thead>
            <tr>
                <th>Item / Komposisi</th>
                <th>Qty</th>
                <th>Harga Satuan</th>
                <th>Total</th>
            </tr>
            </thead>
            <tbody>
            @foreach($order->details as $detail)
                <tr>
                    <td>
                        <div class="cell-strong">{{ $detail->material->name ?? '—' }}</div>
                        <div class="cell-muted">
                            {{ $detail->product?->name ?? 'Custom' }}
                            @if($detail->custom_notes) · {{ $detail->custom_notes }} @endif
                        </div>
                    </td>
                    <td>
                        {{ rtrim(rtrim(number_format($detail->material_quantity_used, 2, ',', '.'), '0'), '.') }}
                        {{ $detail->material->unit ?? '' }}
                    </td>
                    <td class="money">{{ rupiah($detail->unit_price) }}</td>
                    <td class="money">{{ rupiah($detail->subtotal) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="row-between" style="margin-top:26px;align-items:flex-start">
        <div class="small muted" style="max-width:34ch">
            <div class="section-label">Catatan</div>
            <p style="margin-top:6px">
                {{ $order->greeting_card_text ? 'Kartu ucapan: "'.$order->greeting_card_text.'"' : 'Terima kasih telah berbelanja di Raaflorist.' }}
            </p>
            <p style="margin-top:10px">Estimasi HPP bahan terpakai: <strong>{{ rupiah($hpp) }}</strong></p>
        </div>

        <div style="text-align:right;min-width:260px">
            <div class="total-line"><span>Subtotal Pesanan</span><strong>{{ rupiah($order->total_amount) }}</strong></div>
            <div class="total-line grand">
                <span>Total Tagihan</span>
                <span>{{ rupiah($order->total_amount) }}</span>
            </div>
        </div>
    </div>

    <div class="row-between" style="margin-top:44px">
        <div class="small muted">Hormat kami,</div>
        <div style="text-align:center">
            <div class="strong" style="font-family:Georgia,serif;font-size:19px">{{ $order->creator?->name ?? 'Raaflorist' }}</div>
            <div class="small muted">Authorized Florist Lead</div>
        </div>
    </div>
</div>
@endsection
