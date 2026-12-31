@extends('layouts.app')

@section('title', isset($product->id) ? 'Ubah Produk' : 'Tambah Produk')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow"><span class="live"></span> Katalog Produk · FR-03</div>
        <h1 class="page-title">{{ isset($product->id) ? 'Ubah Produk Buket' : 'Tambah Produk Buket' }}</h1>
        <p class="page-sub">Kode SKU unik, nama buket, harga jual, dan penanda status stok siap jual.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('products.index') }}" class="btn btn-secondary">Kembali</a>
    </div>
</div>

<div class="card" style="max-width:680px">
    <form method="POST"
          action="{{ isset($product->id) ? route('products.update', $product) : route('products.store') }}">
        @csrf
        @if(isset($product->id)) @method('PUT') @endif

        <div class="form-grid">
            <div class="field">
                <label class="label" for="code">Kode SKU <span class="req">*</span></label>
                <input class="input" id="code" name="code" value="{{ old('code', $product->code) }}" placeholder="BQT-ELY-04" required>
                @error('code') <span class="error-text">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label class="label" for="selling_price">Harga Jual <span class="req">*</span></label>
                <div class="input-money">
                    <span class="prefix">Rp</span>
                    <input class="input" id="selling_price" type="number" step="1" min="0" name="selling_price"
                           value="{{ old('selling_price', $product->selling_price ?? 0) }}" required>
                </div>
                @error('selling_price') <span class="error-text">{{ $message }}</span> @enderror
            </div>

            <div class="field" style="grid-column:1/-1">
                <label class="label" for="name">Nama Buket <span class="req">*</span></label>
                <input class="input" id="name" name="name" value="{{ old('name', $product->name) }}" placeholder="cth. Elysian Pastel Hydrangea & Rose" required>
                @error('name') <span class="error-text">{{ $message }}</span> @enderror
            </div>

            <div class="field" style="grid-column:1/-1">
                <label class="label" for="category">Kategori</label>
                <select class="select" id="category" name="category">
                    <option value="">— Tanpa kategori —</option>
                    @foreach(\App\Enums\ProductCategory::cases() as $category)
                        <option value="{{ $category->value }}" @selected(old('category', $product->category?->value) === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </select>
                @error('category') <span class="error-text">{{ $message }}</span> @enderror
            </div>

            <div class="field" style="grid-column:1/-1">
                <label class="checkline">
                    <input type="checkbox" name="is_ready_stock" value="1" @checked(old('is_ready_stock', $product->is_ready_stock ?? true))>
                    <span>Penanda status <strong>stok siap jual</strong> (ready stock)</span>
                </label>
            </div>
        </div>

        <hr class="divider">

        <div class="row" style="justify-content:flex-end">
            <a href="{{ route('products.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary" type="submit"><x-icon name="save" :size="16" /> Simpan Produk</button>
        </div>
    </form>
</div>
@endsection
