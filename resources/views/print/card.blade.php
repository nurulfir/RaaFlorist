@extends('layouts.print')

@section('title', 'Kartu Ucapan '.$order->order_number)

@section('content')
<div class="print-sheet">
    <div class="row-between no-print" style="max-width:560px;margin:0 auto 18px">
        <div>
            <div class="section-label">Kartu Ucapan · {{ $order->order_number }}</div>
            <div class="small muted">Format kartu lipat 10 × 15 cm · siap potong</div>
        </div>
        <a class="btn btn-secondary btn-sm" href="{{ route('documents.index') }}">Kembali</a>
    </div>

    <div class="card-preview">
        <div class="brandline">✦ Raaflorist Floristry ✦</div>
        <div class="small muted" style="margin-top:6px;letter-spacing:.18em">EST. JAKARTA</div>

        @if($order->greeting_card_text)
            <h2>{{ \Illuminate\Support\Str::before($order->greeting_card_text, '!') ?: $order->greeting_card_text }}</h2>
            <div class="body">“{{ $order->greeting_card_text }}”</div>
        @else
            <h2>With Gratitude &amp; Blooms</h2>
            <div class="body">“Semoga hari-harimu mekar penuh kebahagiaan seperti buket ini.”</div>
        @endif

        <div class="sign">
            With immense love,
            <b>{{ $order->customer_name }}</b>
        </div>

        <div class="small muted" style="margin-top:26px">
            Handcrafted with love by Raaflorist · {{ $order->order_number }}<br>
            Batasan cetak: cardstock 260 gsm · bleed 3 mm clear
        </div>
    </div>

    <div class="row" style="justify-content:center;gap:10px;margin-top:26px" class="no-print">
        <button class="btn btn-primary btn-sm no-print" onclick="window.print()">
            <x-icon name="printer" :size="15" /> Cetak Kartu Ucapan
        </button>
        <a class="btn btn-secondary btn-sm no-print" href="{{ route('print.invoice', $order) }}">
            <x-icon name="file" :size="15" /> Lihat Invoice
        </a>
    </div>
</div>
@endsection
