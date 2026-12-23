@extends('layouts.app')

@section('title', 'Manajemen Produksi')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow"><span class="live"></span> Operasional &amp; Florist Bench · FR-06</div>
        <h1 class="page-title">Manajemen Produksi Buket</h1>
        <p class="page-sub">Antrean pesanan <strong>confirmed</strong> &amp; <strong>in_assembly</strong> terurut jadwal kirim terdekat, lengkap dengan takaran bahan pada <code>order_details</code>.</p>
    </div>
    <div class="page-actions">
        @can('create', App\Models\Order::class)
            <a href="{{ route('orders.create') }}" class="btn btn-primary"><x-icon name="plus-circle" :size="17" /> Pesanan Baru</a>
        @endcan
    </div>
</div>

@if($errors->any())
    <div class="alert alert-error">
        <x-icon name="alert" :size="17" />
        <div><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    </div>
@endif

<div class="kanban">
    @php
        $columns = [
            ['key' => 'confirmed', 'title' => 'Dikonfirmasi', 'items' => $confirmed, 'tone' => 'sage'],
            ['key' => 'in_assembly', 'title' => 'Dalam Perakitan', 'items' => $inAssembly, 'tone' => 'sage'],
            ['key' => 'ready', 'title' => 'Siap Kirim', 'items' => $ready, 'tone' => 'amber'],
        ];
        $isOwner = auth()->user()->isOwner();
    @endphp

    @foreach($columns as $col)
        <div class="kanban-col">
            <div class="kanban-head">
                <div class="kanban-title">
                    <span class="bullet" style="background:{{ $col['tone'] === 'amber' ? 'var(--amber)' : 'var(--sage)' }}"></span>
                    {{ $col['title'] }}
                </div>
                <span class="tag tag-{{ $col['tone'] }}">{{ $col['items']->count() }} Antrean</span>
            </div>

            @forelse($col['items'] as $order)
                @php
                    $urgent = $order->delivery_date->lt(now()->addHours(2)) && ! $order->delivery_date->isPast();
                    $late = $order->delivery_date->isPast();
                @endphp
                <div class="kanban-card {{ $late ? 'urgent' : '' }}">
                    <div class="row-between">
                        <span class="kc-no">{{ $order->order_number }}</span>
                        @if($late)
                            <span class="tag tag-rose"><x-icon name="alert" :size="12" /> Lewat Jadwal</span>
                        @elseif($urgent)
                            <span class="tag tag-rose"><x-icon name="clock" :size="12" /> Mendesak</span>
                        @else
                            <span class="tag tag-slate">Normal</span>
                        @endif
                    </div>

                    <div class="kc-name">{{ $order->customer_name }}</div>

                    <div class="kc-line">
                        <x-icon name="calendar" :size="14" />
                        Target: {{ $order->delivery_date->format('d M, H:i') }} WIB
                        <span class="cell-muted">({{ $order->delivery_date->diffForHumans() }})</span>
                    </div>

                    <div class="kc-line">
                        <x-icon name="flower" :size="14" />
                        {{ $order->productName() }}
                    </div>

                    <div class="divider" style="margin:12px 0"></div>
                    <div class="section-label">Resep Bahan (order_details)</div>
                    <div class="bom">
                        @foreach($order->details as $detail)
                            <div class="bom-row" style="padding:7px 0">
                                <span class="bom-name" style="font-weight:500">{{ $detail->material->name ?? '—' }}</span>
                                <span class="bom-qty">
                                    {{ rtrim(rtrim(number_format($detail->material_quantity_used, 2, ',', '.'), '0'), '.') }}
                                    {{ $detail->material->unit ?? '' }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    @php $notes = $order->details->pluck('custom_notes')->filter()->unique()->values(); @endphp
                    @if($notes->isNotEmpty())
                        <div class="kc-notes">
                            <strong>Catatan kustom:</strong><br>
                            @foreach($notes as $note)“{{ $note }}”<br>@endforeach
                        </div>
                    @endif

                    <div class="row" style="margin-top:14px;gap:8px">
                        @if($col['key'] === 'confirmed' && $isOwner)
                            <form method="POST" action="{{ route('production.transition', $order) }}" style="flex:1">
                                @csrf
                                <input type="hidden" name="status" value="in_assembly">
                                <button class="btn btn-primary btn-sm btn-block" type="submit">
                                    <x-icon name="scissors" :size="14" /> Mulai Rakit
                                </button>
                            </form>
                        @elseif($col['key'] === 'in_assembly')
                            <form method="POST" action="{{ route('production.transition', $order) }}" style="flex:1">
                                @csrf
                                <input type="hidden" name="status" value="ready">
                                <button class="btn btn-primary btn-sm btn-block" type="submit">
                                    <x-icon name="check" :size="14" /> Selesai &amp; Tandai Siap
                                </button>
                            </form>
                        @elseif($col['key'] === 'ready' && $isOwner)
                            <form method="POST" action="{{ route('production.transition', $order) }}" style="flex:1">
                                @csrf
                                <input type="hidden" name="status" value="completed">
                                <button class="btn btn-secondary btn-sm btn-block" type="submit">
                                    <x-icon name="truck" :size="14" /> Tandai Selesai
                                </button>
                            </form>
                        @else
                            <span class="hint">Menunggu tindakan {{ $isOwner ? 'owner' : 'owner' }}.</span>
                        @endif

                        @can('print', $order)
                            <a class="btn btn-secondary btn-sm" href="{{ route('print.invoice', $order) }}" title="Cetak invoice">
                                <x-icon name="printer" :size="14" />
                            </a>
                        @endcan
                    </div>
                </div>
            @empty
                <div class="empty" style="padding:26px 10px">
                    <x-icon name="box" :size="26" />
                    <div class="big">Tidak ada pesanan</div>
                    <div class="small">Kolom ini kosong.</div>
                </div>
            @endforelse
        </div>
    @endforeach
</div>

<div class="grid-2 mt-4">
    <div class="card">
        <div class="card-head">
            <div>
                <div class="card-title">Form Cepat: Lapor Bahan Rusak / Layu</div>
                <div class="card-desc">Penyesuaian stok bahan baku yang rusak di meja perakitan (role florist)</div>
            </div>
            <span class="tag tag-rose">Spoilage</span>
        </div>

        <form method="POST" action="{{ route('production.spoilage') }}" class="form-grid">
            @csrf
            <div class="field">
                <label class="label" for="material_id">Pilih Bahan</label>
                <select class="select" id="material_id" name="material_id" required>
                    @foreach($materials as $material)
                        <option value="{{ $material->id }}">{{ $material->name }} ({{ rtrim(rtrim(number_format($material->stock, 2, ',', '.'), '0'), '.') }} {{ $material->unit }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label class="label" for="quantity">Jumlah</label>
                <input class="input" id="quantity" type="number" name="quantity" step="0.01" min="0.01" value="{{ old('quantity', 1) }}" required>
            </div>
            <div class="field" style="grid-column:1/-1">
                <label class="label" for="reason">Penyebab</label>
                <input class="input" id="reason" name="reason" value="{{ old('reason', 'Batang patah di box') }}" required>
            </div>
            <div style="grid-column:1/-1">
                <button class="btn btn-soft" type="submit"><x-icon name="alert" :size="15" /> Submit Laporan ke Owner</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-head">
            <div class="card-title">Panduan Meja Rakit</div>
            <span class="tag tag-sage">SOP 2024</span>
        </div>
        <div class="bom">
            <div class="bom-row"><span class="bom-name">1. Ambil bahan dari chiller sesuai resep</span><span class="tag tag-outline">Wajib</span></div>
            <div class="bom-row"><span class="bom-name">2. Potong batang 45° di bawah air mengalir</span><span class="tag tag-outline">Wajib</span></div>
            <div class="bom-row"><span class="bom-name">3. Rangkai, wrapping 3 layer, ikat pita</span><span class="tag tag-outline">Standar</span></div>
            <div class="bom-row"><span class="bom-name">4. Pasang kartu ucapan &amp; foto QC</span><span class="tag tag-outline">QC</span></div>
            <div class="bom-row"><span class="bom-name">5. Pindahkan ke rak pendingin menunggu kurir</span><span class="tag tag-outline">Selesai</span></div>
        </div>
    </div>
</div>
@endsection
