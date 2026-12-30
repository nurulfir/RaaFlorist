@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="auth-wrap">
    <div class="auth-hero">
        <div>
            <div class="row" style="gap:11px">
                <div class="brand-mark" style="background:rgba(255,255,255,.16)"><x-icon name="flower" :size="20" /></div>
                <div>
                    <div class="brand-name" style="color:#fff">Raaflorist</div>
                    <div class="brand-sub" style="color:rgba(255,255,255,.7)">Floristry Management</div>
                </div>
            </div>

            <h2 style="margin-top:44px">Operasional buket yang tenang, rapi, dan terlacak.</h2>
            <p>Sistem manajemen buket bunga Raaflorist: inventaris bahan baku, katalog buket, antrean perakitan florist, cetak invoice & kartu ucapan, hingga laporan laba rugi.</p>

            <div class="auth-points">
                <div class="auth-point">
                    <x-icon name="box" :size="18" />
                    <div><b>Auto Stock Deduction</b><span>Pemotongan stok bahan atomik dengan row-level lock saat pesanan dikonfirmasi.</span></div>
                </div>
                <div class="auth-point">
                    <x-icon name="grid" :size="18" />
                    <div><b>Papan Produksi Florist</b><span>Antrean perakitan terurut jadwal kirim terdekat beserta resep bahan.</span></div>
                </div>
                <div class="auth-point">
                    <x-icon name="chart" :size="18" />
                    <div><b>Laporan Omzet & HPP</b><span>Estimasi laba kotor per rentang tanggal untuk pengambilan keputusan.</span></div>
                </div>
            </div>
        </div>
        <div class="small" style="color:rgba(255,255,255,.6)">© {{ date('Y') }} Raaflorist · Jakarta</div>
    </div>

    <div class="auth-panel">
        <div class="auth-card">
            <div class="auth-brand">
                <div class="brand-mark"><x-icon name="flower" :size="20" /></div>
                <div>
                    <div class="brand-name">Masuk ke Akun</div>
                    <div class="brand-sub">Silakan kredensial Anda</div>
                </div>
            </div>

            @if($errors->any())
                <div class="alert alert-error">
                    <x-icon name="alert" :size="17" />
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="stack" style="gap:14px">
                @csrf
                <div class="field">
                    <label class="label" for="email">Email <span class="req">*</span></label>
                    <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" placeholder="owner@raaflorist.id" required autofocus>
                </div>
                <div class="field">
                    <label class="label" for="password">Kata Sandi <span class="req">*</span></label>
                    <input class="input" id="password" type="password" name="password" placeholder="••••••••" required>
                </div>
                <label class="checkline">
                    <input type="checkbox" name="remember" value="1"> Ingat saya
                </label>
                <button class="btn btn-primary btn-block" type="submit">
                    Masuk <x-icon name="arrow-right" :size="16" />
                </button>
            </form>

            @unless(app()->isProduction())
            <div class="demo-box">
                Akun demo:<br>
                Owner — <code>owner@raaflorist.id</code> / <code>password</code><br>
                Florist — <code>florist@raaflorist.id</code> / <code>password</code>
            </div>
            @endunless
        </div>
    </div>
</div>
@endsection
