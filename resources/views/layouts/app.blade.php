<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · Raaflorist</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script>
        (function () {
            var t = null;
            try { t = localStorage.getItem('raaflorist-theme'); } catch (e) {}
            if (t === 'dark' || t === 'light') {
                document.documentElement.setAttribute('data-theme', t);
            }
        })();
    </script>
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-mark"><x-icon name="flower" :size="20" /></div>
            <div>
                <div class="brand-name">Raaflorist</div>
                <div class="brand-sub">Floristry Management</div>
            </div>
        </div>

        <nav class="nav">
            @php
                $owner = auth()->user()?->isOwner();
                $nav = [
                    ['label' => 'Main', 'items' => array_values(array_filter([
                        $owner ? ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home'] : null,
                        $owner ? ['route' => 'orders.index', 'label' => 'Pesanan', 'icon' => 'clipboard'] : null,
                        $owner ? ['route' => 'orders.create', 'label' => 'Buat Pesanan Baru', 'icon' => 'plus-circle'] : null,
                        ! $owner ? ['route' => 'production.index', 'label' => 'Papan Produksi', 'icon' => 'grid'] : null,
                    ]))],
                    ['label' => 'Operasional', 'items' => [
                        ['route' => 'production.index', 'label' => 'Manajemen Produksi', 'icon' => 'grid'],
                        ['route' => 'products.index', 'label' => 'Katalog Buket', 'icon' => 'flower'],
                        ['route' => 'materials.index', 'label' => 'Inventaris Bahan', 'icon' => 'box'],
                    ]],
                    ['label' => 'Bisnis & Tim', 'items' => array_values(array_filter([
                        $owner ? ['route' => 'reports.index', 'label' => 'Laporan & Keuangan', 'icon' => 'chart'] : null,
                        $owner ? ['route' => 'users.index', 'label' => 'Manajemen Pengguna', 'icon' => 'users'] : null,
                        $owner ? ['route' => 'documents.index', 'label' => 'Dokumen Cetak', 'icon' => 'printer'] : null,
                    ]))],
                ];
            @endphp

            @foreach($nav as $group)
                <div class="nav-label">{{ $group['label'] }}</div>
                @foreach($group['items'] as $item)
                    <a href="{{ route($item['route']) }}"
                       class="nav-item {{ request()->routeIs($item['route']) || request()->routeIs($item['route'].'.*') ? 'active' : '' }}">
                        <x-icon :name="$item['icon']" :size="18" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="sidebar-foot">
            <div class="mode-chip">
                <span class="k">MODE TAMPILAN</span>
                <label class="theme-toggle" title="Mode terang / gelap">
                    <input type="checkbox" class="theme-check" aria-label="Mode gelap">
                    <span class="theme-slider"></span>
                </label>
            </div>
            <div class="mode-role">
                <x-icon name="shield" :size="16" />
                <span>{{ auth()->user()->roleLabel() }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="margin-top:10px">
                @csrf
                <button class="btn btn-secondary btn-sm btn-block" type="submit">
                    <x-icon name="logout" :size="15" /> Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <form class="search" action="{{ route('orders.index') }}" method="GET">
                <x-icon name="search" :size="17" />
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari pesanan, pelanggan, bahan bunga...">
            </form>
            <div class="topbar-spacer"></div>
            <div class="date-chip">
                <x-icon name="calendar" :size="15" />
                {{ now()->isoFormat('dddd, D MMMM YYYY') }}
            </div>
            <div class="bell">
                <x-icon name="bell" :size="19" />
                <span class="dot"></span>
            </div>
            <div class="topbar-user">
                <div class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div>
                    <div class="name">{{ auth()->user()->name }}</div>
                    <div class="role">{{ auth()->user()->roleLabel() }}</div>
                </div>
            </div>
        </header>

        <main class="content">
            @if(session('success'))
                <div class="alert alert-success" style="margin-top:14px">
                    <x-icon name="check" :size="17" />
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-error" style="margin-top:14px">
                    <x-icon name="alert" :size="17" />
                    <div>
                        <strong>Terjadi kesalahan validasi:</strong>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="{{ asset('js/app.js') }}" defer></script>
<script src="{{ asset('js/theme.js') }}" defer></script>
@stack('scripts')
</body>
</html>
