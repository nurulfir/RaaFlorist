@extends('layouts.app')

@section('title', isset($material->id) ? 'Ubah Bahan' : 'Tambah Bahan')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow"><span class="live"></span> Master Bahan Baku · FR-02</div>
        <h1 class="page-title">{{ isset($material->id) ? 'Ubah Bahan Baku' : 'Tambah Bahan Baku' }}</h1>
        <p class="page-sub">Kelola nama, kategori, satuan, stok aktual, batas minimum, dan harga beli (HPP).</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('materials.index') }}" class="btn btn-secondary">Kembali</a>
    </div>
</div>

<div class="card" style="max-width:760px">
    <form method="POST"
          action="{{ isset($material->id) ? route('materials.update', $material) : route('materials.store') }}">
        @csrf
        @if(isset($material->id)) @method('PUT') @endif

        <div class="form-grid">
            <div class="field" style="grid-column:1/-1">
                <label class="label" for="name">Nama Bahan <span class="req">*</span></label>
                <input class="input" id="name" name="name" value="{{ old('name', $material->name) }}" placeholder="cth. Mawar Merah Holland Super" required>
                @error('name') <span class="error-text">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label class="label" for="category">Kategori <span class="req">*</span></label>
                <select class="select" id="category" name="category" required>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->value }}" @selected(old('category', $material->category) === $cat->value)>{{ $cat->label() }}</option>
                    @endforeach
                </select>
                @error('category') <span class="error-text">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label class="label" for="unit">Satuan <span class="req">*</span></label>
                <input class="input" id="unit" name="unit" value="{{ old('unit', $material->unit) }}" placeholder="tangkai / lembar / meter / pcs" required>
                @error('unit') <span class="error-text">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label class="label" for="stock">Stok Aktual <span class="req">*</span></label>
                <input class="input" id="stock" type="number" step="0.01" min="0" name="stock" value="{{ old('stock', $material->stock ?? 0) }}" required>
                @error('stock') <span class="error-text">{{ $message }}</span> @enderror
                <span class="hint">Constraint CHECK (stock &ge; 0) ditegakkan di level database.</span>
            </div>

            <div class="field">
                <label class="label" for="min_stock">Batas Stok Minimum <span class="req">*</span></label>
                <input class="input" id="min_stock" type="number" step="0.01" min="0" name="min_stock" value="{{ old('min_stock', $material->min_stock ?? 5) }}" required>
                @error('min_stock') <span class="error-text">{{ $message }}</span> @enderror
                <span class="hint">Peringatan merah muncul saat stok &le; nilai ini.</span>
            </div>

            <div class="field" style="grid-column:1/-1">
                <label class="label" for="cost_price">Harga Beli / HPP <span class="req">*</span></label>
                <div class="input-money">
                    <span class="prefix">Rp</span>
                    <input class="input" id="cost_price" type="number" step="1" min="0" name="cost_price" value="{{ old('cost_price', $material->cost_price ?? 0) }}" required>
                </div>
                @error('cost_price') <span class="error-text">{{ $message }}</span> @enderror
            </div>
        </div>

        <hr class="divider">

        <div class="row" style="justify-content:flex-end">
            <a href="{{ route('materials.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary" type="submit"><x-icon name="save" :size="16" /> Simpan Bahan</button>
        </div>
    </form>
</div>
@endsection
