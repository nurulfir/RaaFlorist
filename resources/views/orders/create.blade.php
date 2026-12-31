@extends('layouts.app')

@section('title', 'Buat Pesanan Baru')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow"><span class="live"></span> Live Order Entry · FR-04</div>
        <h1 class="page-title">Buat Pesanan Baru</h1>
        <p class="page-sub">Rincian item menggabungkan referensi produk katalog dan komposisi bahan baku pada <code>order_details</code>.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('orders.index') }}" class="btn btn-secondary">Kembali</a>
    </div>
</div>

<form method="POST" action="{{ route('orders.store') }}" id="order-form">
    @csrf
    <input type="hidden" name="action" id="submit-action" value="draft">

    <div class="grid-main">
        <div class="stack">
            <div class="card">
                <div class="card-head">
                    <div>
                        <div class="card-title">1 · Data Pelanggan &amp; Pengiriman</div>
                        <div class="card-desc">Identitas pemesan, jadwal kirim, dan teks kartu ucapan</div>
                    </div>
                    <span class="tag tag-sage">Wajib</span>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="label" for="customer_name">Nama Lengkap Pemesan <span class="req">*</span></label>
                        <input class="input" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required>
                        @error('customer_name') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="customer_phone">Nomor WhatsApp / HP</label>
                        <input class="input" id="customer_phone" name="customer_phone" value="{{ old('customer_phone') }}" placeholder="0812-...">
                        @error('customer_phone') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="delivery_date">Tanggal &amp; Jam Pengiriman <span class="req">*</span></label>
                        <input class="input" id="delivery_date" type="datetime-local" name="delivery_date"
                               value="{{ old('delivery_date', now()->addDay()->setTime(14, 0)->format('Y-m-d\TH:i')) }}" required>
                        @error('delivery_date') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label class="label" for="greeting_card_text">Teks Kartu Ucapan</label>
                        <textarea class="textarea" id="greeting_card_text" name="greeting_card_text" placeholder="Happy Birthday my dearest...">{{ old('greeting_card_text') }}</textarea>
                        @error('greeting_card_text') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <div>
                        <div class="card-title">2 · Pilihan Buket &amp; Resep Bahan</div>
                        <div class="card-desc">Multi-bahan per item; baris pertama menjadi baris utama (pembawa subtotal)</div>
                    </div>
                    <button class="btn btn-secondary btn-sm" type="button" id="add-group">
                        <x-icon name="plus-circle" :size="15" /> Tambah Item Buket
                    </button>
                </div>

                <div id="groups"></div>

                @error('details') <span class="error-text">{{ $message }}</span> @enderror
                @error('details.0.material_id') <span class="error-text">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="stack">
            <div class="card">
                <div class="card-head">
                    <div class="card-title">Ringkasan Pesanan</div>
                    <span class="tag tag-slate">Draft</span>
                </div>

                <div class="total-box">
                    <div class="total-line"><span>Jumlah item buket</span><strong id="sum-groups">0</strong></div>
                    <div class="total-line"><span>Komponen bahan</span><strong id="sum-lines">0</strong></div>
                    <div class="total-line grand">
                        <span>Total Pembayaran</span>
                        <span id="total-preview">Rp 0</span>
                    </div>
                </div>

                <p class="hint mt-4">
                    <code>orders.total_amount = SUM(order_details.subtotal)</code> — subtotal hanya dihitung
                    pada baris utama tiap item.
                </p>

                <div class="stack mt-4" style="gap:10px">
                    <button class="btn btn-primary btn-block" type="button" id="btn-confirm">
                        <x-icon name="check" :size="16" /> Konfirmasi &amp; Kirim ke Florist
                    </button>
                    <button class="btn btn-secondary btn-block" type="submit" id="btn-draft">
                        <x-icon name="save" :size="16" /> Simpan Draft
                    </button>
                </div>

                <div class="alert alert-success mt-4 mb-0" style="margin-top:16px">
                    <x-icon name="box" :size="17" />
                    <span style="font-weight:500">Konfirmasi memicu auto stock deduction (FR-05) dengan row-level lock.</span>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><div class="card-title">Stok Bahan Tersedia</div></div>
                <div class="bom">
                    @foreach($materials as $material)
                        <div class="bom-row">
                            <div>
                                <div class="bom-name">{{ $material->name }}</div>
                                <div class="cell-muted">{{ \App\Enums\MaterialCategory::from($material->category)->label() }}</div>
                            </div>
                            <span class="tag {{ $material->isLowStock() ? 'tag-rose' : 'tag-sage' }}">
                                {{ jumlah($material->stock) }} {{ $material->unit }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
(function () {
    const products = {{ Illuminate\Support\Js::from($products->map(fn($p) => ['id' => $p->id, 'name' => $p->name, 'price' => (float) $p->selling_price, 'code' => $p->code, 'category' => $p->category?->label() ?? 'Lainnya'])) }};
    const materials = {{ Illuminate\Support\Js::from($materials->map(fn($m) => ['id' => $m->id, 'name' => $m->name, 'unit' => $m->unit, 'stock' => (float) $m->stock])) }};

    const groupsEl = document.getElementById('groups');
    const form = document.getElementById('order-form');
    let groupSeq = 0;

    const esc = value => String(value).replace(/[&<>"']/g, c => `&#${c.charCodeAt(0)};`);
    const money = n => 'Rp ' + Number(n).toLocaleString('id-ID');

    function materialRow() {
        const options = materials.map(m =>
            `<option value="${m.id}" data-stock="${m.stock}" data-unit="${esc(m.unit)}">${esc(m.name)} — stok ${m.stock} ${esc(m.unit)}</option>`
        ).join('');

        return `
        <div class="mat-row" data-row>
            <div class="field">
                <label class="label">Bahan Baku <span class="req">*</span></label>
                <select class="select js-material" required>${options}</select>
            </div>
            <div class="field">
                <label class="label">Qty per Buket <span class="req">*</span></label>
                <input class="input js-qty" type="number" step="0.01" min="0.01" value="1" required>
            </div>
            <div class="field">
                <label class="label">Catatan Kustom</label>
                <input class="input js-note" type="text" placeholder="opsional">
            </div>
            <button class="btn btn-soft btn-sm" type="button" data-remove-row>Hapus</button>
        </div>`;
    }

    function createGroup() {
        const index = groupSeq++;
        const byCategory = {};
        products.forEach(p => (byCategory[p.category] ||= []).push(p));
        const productOptions = Object.entries(byCategory).map(([category, items]) =>
            `<optgroup label="${esc(category)}">` + items.map(p =>
                `<option value="${p.id}" data-price="${p.price}">${esc(p.name)} — ${money(p.price)}</option>`
            ).join('') + '</optgroup>'
        ).join('');

        const wrapper = document.createElement('div');
        wrapper.className = 'line-card';
        wrapper.dataset.group = index;
        wrapper.innerHTML = `
            <div class="line-card-head">
                <div class="line-card-title">Item Buket #${index + 1}</div>
                <button class="btn btn-soft btn-sm" type="button" data-remove-group>Hapus Item</button>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label class="label">Produk Katalog</label>
                    <select class="select js-product">
                        <option value="" data-price="0">— Custom Bespoke (tanpa katalog) —</option>
                        ${productOptions}
                    </select>
                </div>
                <div class="field">
                    <label class="label">Jumlah Buket</label>
                    <input class="input js-qty-product" type="number" min="1" step="1" value="1">
                </div>
                <div class="field" style="grid-column:1/-1">
                    <label class="label">Harga Jual Item (subtotal utama)</label>
                    <div class="input-money">
                        <span class="prefix">Rp</span>
                        <input class="input js-price" type="number" min="0" step="1" value="0">
                    </div>
                </div>
            </div>
            <div class="section-label" style="margin:14px 0 10px">Resep Bahan per Buket &amp; Validasi Stok</div>
            <p class="hint" style="margin:0 0 10px">Isi kebutuhan untuk 1 buket; sistem mengalikannya dengan Jumlah Buket saat disimpan.</p>
            <div data-rows>${materialRow()}</div>
            <button class="btn btn-secondary btn-sm" type="button" data-add-row style="margin-top:6px">
                + Tambah Bahan
            </button>
        `;
        groupsEl.appendChild(wrapper);
        recalc();
    }

    function recalc() {
        let total = 0, lineCount = 0;
        groupsEl.querySelectorAll('[data-group]').forEach(g => {
            const price = parseFloat(g.querySelector('.js-price').value) || 0;
            const qty = parseInt(g.querySelector('.js-qty-product').value) || 1;
            total += price * qty;
            lineCount += g.querySelectorAll('[data-row]').length;
        });
        document.getElementById('total-preview').textContent = money(total);
        document.getElementById('sum-groups').textContent = groupsEl.querySelectorAll('[data-group]').length;
        document.getElementById('sum-lines').textContent = lineCount;
    }

    groupsEl.addEventListener('click', e => {
        if (e.target.closest('[data-add-row]')) {
            const rows = e.target.closest('[data-group]').querySelector('[data-rows]');
            const div = document.createElement('div');
            div.innerHTML = materialRow();
            rows.appendChild(div.firstElementChild);
            recalc();
        }
        if (e.target.closest('[data-remove-row]')) {
            const row = e.target.closest('[data-row]');
            const rows = row.parentElement;
            if (rows.querySelectorAll('[data-row]').length > 1) row.remove();
            recalc();
        }
        if (e.target.closest('[data-remove-group]')) {
            e.target.closest('[data-group]').remove();
            recalc();
        }
    });

    groupsEl.addEventListener('change', e => {
        if (e.target.classList.contains('js-product')) {
            const price = e.target.selectedOptions[0].dataset.price || 0;
            e.target.closest('[data-group]').querySelector('.js-price').value = price;
        }
        recalc();
    });
    groupsEl.addEventListener('input', recalc);

    document.getElementById('add-group').addEventListener('click', createGroup);

    function submit(action) {
        document.getElementById('submit-action').value = action;

        const old = document.getElementById('details-holder');
        if (old) old.remove();

        const holder = document.createElement('div');
        holder.id = 'details-holder';
        let index = 0;
        let valid = true;

        groupsEl.querySelectorAll('[data-group]').forEach(g => {
            const productId = g.querySelector('.js-product').value || '';
            const qtyProduct = parseInt(g.querySelector('.js-qty-product').value) || 1;
            const price = parseFloat(g.querySelector('.js-price').value) || 0;
            const rows = g.querySelectorAll('[data-row]');
            if (!rows.length) valid = false;

            rows.forEach((row, i) => {
                const materialId = row.querySelector('.js-material').value;
                const qty = parseFloat(row.querySelector('.js-qty').value) || 0;
                const note = row.querySelector('.js-note').value || '';
                if (!materialId || qty <= 0) valid = false;

                const add = (name, value) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `details[${index}][${name}]`;
                    input.value = value;
                    holder.appendChild(input);
                };
                add('product_id', productId);
                add('quantity_product', qtyProduct);
                add('unit_price', price);
                add('material_id', materialId);
                add('material_quantity_used', qty);
                add('custom_notes', note);
                add('is_main', i === 0 ? '1' : '0');
                index++;
            });
        });

        if (!valid || index === 0) {
            alert('Lengkapi minimal satu item buket dengan bahan dan jumlah yang valid.');
            return false;
        }

        form.appendChild(holder);
        return true;
    }

    document.getElementById('btn-draft').addEventListener('click', e => {
        if (!submit('draft')) e.preventDefault();
    });
    document.getElementById('btn-confirm').addEventListener('click', () => {
        if (submit('confirm')) form.submit();
    });

    createGroup();
})();
</script>
@endpush
@endsection
