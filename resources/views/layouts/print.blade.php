<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Cetak') · Raaflorist</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body style="background:var(--canvas)">
    <div class="content" style="padding-top:24px">
        <div class="row-between no-print" style="max-width:820px;margin:0 auto 16px">
            <a class="btn btn-secondary btn-sm" href="{{ url()->previous() }}">← Kembali</a>
            <button class="btn btn-primary btn-sm" onclick="window.print()">
                <x-icon name="printer" :size="15" /> Cetak / Simpan PDF
            </button>
        </div>

        @if(session('success'))
            <div class="alert alert-success" style="max-width:820px;margin:0 auto 16px">
                <x-icon name="check" :size="17" /><span>{{ session('success') }}</span>
            </div>
        @endif

        @yield('content')
    </div>
</body>
</html>
