@extends('layouts.app')

@section('title', 'Detail Pesanan '.$order->order_number)

@php
    $st = \App\Enums\OrderStatus::from($order->status);
@endphp

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow"><span class="live"></span> Detail Pesanan · FR-04 / FR-05</div>
        <h1 class="page-title">{{ $order->order_number }}</h1>
        <p class="page-sub">
            Dibuat {{ $order->created_at->format('d M Y H:i') }} oleh {{ $order->creator?->name ?? '—' }}
            · <span class="tag tag-{{ $st->tone() }}">{{ $st->label() }}</span>
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="{{ route('orders.index') }}">Kembali</a>
        <a class="btn btn-secondary" href="{{ route('print.invoice', $order) }}"><x-icon name="printer" :size="16" /> Cetak Invoice</a>
        <a class="btn btn-secondary" href="{{ route('print.card', $order) }}"><x-icon name="gift" :size="16" /> Kartu Ucapan</a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-error">
        <x-icon name="alert" :size="17" />
        <div><strong>Gagal memproses:</strong><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    </div>
@endif

<div class="grid-main">
    <div class="stack">
        <div class="card">
            <div class="card-head">
                <div class="card-title">Informasi Pemesan &amp; Pengiriman</div>
                <span class="tag tag-outline">{{ $order->delivery_date->format('d M Y, H:i') }} WIB</span>
            </div>
            <dl class="kv">
                <dt>Nama Pemesan</dt><dd>{{ $order->customer_name }}</dd>
                <dt>No. WhatsApp</dt><dd>{{ $order->customer_phone ?: '—' }}</dd>
                <dt>Produk Buket</dt><dd>{{ $order->productName() }}</dd>
                <dt>Jadwal Kirim</dt><dd>{{ $order->delivery_date->format('l, d M Y H:i') }} WIB</dd>
                <dt>Jumlah Baris Detail</dt><dd>{{ $order->details->count() }} baris order_details</dd>
            </dl>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <div class="card-title">Komposisi Bahan &amp; Rincian Biaya</div>
                    <div class="card-desc">Subtotal dihitung pada baris utama; total = SUM(subtotal)</div>
                </div>
                <span class="tag tag-sage">BOM</span>
            </div>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>Bahan Baku</th>
                        <th>Qty Terpakai</th>
                        <th>Harga Satuan</th>
                        <th>Subtotal</th>
                        <th>Catatan Kustom</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($order->details as $detail)
                        <tr>
                            <td>
                                <div class="cell-strong">{{ $detail->material->name ?? '—' }}</div>
                                <div class="cell-muted">
                                    {{ $detail->is_main ? 'Baris utama' : 'Komponen' }}
                                    @if($detail->product) · {{ $detail->product->code }} @endif
                                </div>
                            </td>
                            <td class="cell-strong">
                                {{ rtrim(rtrim(number_format($detail->material_quantity_used, 2, ',', '.'), '0'), '.') }}
                                {{ $detail->material->unit ?? '' }}
                            </td>
                            <td class="money">{{ rupiah($detail->unit_price) }}</td>
                            <td class="money">{{ rupiah($detail->subtotal) }}</td>
                            <td class="cell-muted">{{ $detail->custom_notes ?: '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="total-box mt-4">
                <div class="total-line grand mb-0">
                    <span>Total Amount</span>
                    <span>{{ rupiah($order->total_amount) }}</span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div class="card-title">Kartu Ucapan</div>
                <a class="btn btn-secondary btn-sm" href="{{ route('print.card', $order) }}">Cetak Kartu</a>
            </div>
            @if($order->greeting_card_text)
                <div class="card-preview" style="padding:28px 24px">
                    <div class="brandline">Raaflorist Floristry</div>
                    <div class="body" style="margin-top:14px">“{{ $order->greeting_card_text }}”</div>
                    <div class="sign">With love<b>{{ $order->customer_name }}</b></div>
                </div>
            @else
                <div class="empty" style="padding:20px">Teks kartu ucapan kosong.</div>
            @endif
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-head">
                <div class="card-title">Status &amp; Aksi</div>
                <span class="tag tag-{{ $st->tone() }}">{{ $st->label() }}</span>
            </div>

            @if($order->status === 'pending')
                <form method="POST" action="{{ route('orders.confirm', $order) }}">
                    @csrf
                    <button class="btn btn-primary btn-block" type="submit">
                        <x-icon name="check" :size="16" /> Konfirmasi Pembayaran &amp; Potong Stok
                    </button>
                </form>
                <p class="hint mt-4">FR-05: stok bahan dipotong atomik dengan <code>lockForUpdate()</code>; diblokir bila stok tidak mencukupi.</p>
            @endif

            @if(count($nextStatuses) > 0 && ($order->status !== 'pending' || auth()->user()->isFlorist()))
                <hr class="divider">
                <form method="POST" action="{{ route('orders.transition', $order) }}" class="field">
                    @csrf
                    <label class="label" for="status">Pindahkan Status</label>
                    <select class="select" id="status" name="status">
                        @foreach($nextStatuses as $next)
                            <option value="{{ $next }}">{{ \App\Enums\OrderStatus::from($next)->label() }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-secondary btn-block mt-4" type="submit" style="margin-top:12px">
                        <x-icon name="refresh" :size="15" /> Terapkan Status
                    </button>
                </form>
            @elseif(count($nextStatuses) === 0)
                <p class="hint">Pesanan sudah berada di status akhir.</p>
            @endif
        </div>

        <div class="card">
            <div class="card-head"><div class="card-title">Alur Status</div></div>
            <div class="timeline">
                @foreach(['pending', 'confirmed', 'in_assembly', 'ready', 'completed'] as $step)
                    @php
                        $orderStates = ['pending', 'confirmed', 'in_assembly', 'ready', 'completed'];
                        $currentIndex = array_search($order->status, $orderStates, true);
                        $stepIndex = array_search($step, $orderStates, true);
                        $done = $order->status !== 'cancelled' && $currentIndex !== false && $stepIndex <= $currentIndex;
                    @endphp
                    <div class="tl-item">
                        <span class="tl-dot {{ $done ? '' : 'dim' }}"></span>
                        <div class="tl-body">
                            <div class="row-between">
                                <span class="tl-no" style="margin-top:0">{{ \App\Enums\OrderStatus::from($step)->label() }}</span>
                                @if($order->status === $step)<span class="tag tag-sage">Saat ini</span>@endif
                            </div>
                        </div>
                    </div>
                @endforeach
                @if($order->status === 'cancelled')
                    <div class="tl-item">
                        <span class="tl-dot" style="background:var(--danger)"></span>
                        <div class="tl-body"><span class="tl-no" style="margin-top:0">Dibatalkan</span></div>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div class="card-title">Estimasi HPP Bahan</div><span class="tag tag-amber">Owner Only</span></div>
            @php
                $hpp = 0;
                foreach ($order->details as $d) { $hpp += $d->material_quantity_used * ($d->material->cost_price ?? 0); }
            @endphp
            <div class="total-box">
                <div class="total-line"><span>Estimasi HPP bahan terpakai</span><strong>{{ rupiah($hpp) }}</strong></div>
                <div class="total-line"><span>Estimasi laba kotor</span><strong>{{ rupiah($order->total_amount - $hpp) }}</strong></div>
            </div>
        </div>
    </div>
</div>
@endsection
