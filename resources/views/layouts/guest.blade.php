<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') · Raaflorist</title>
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
    <div class="theme-bar">
        <label class="theme-toggle" title="Mode terang / gelap">
            <x-icon name="sun" :size="15" />
            <input type="checkbox" class="theme-check" aria-label="Mode gelap">
            <span class="theme-slider"></span>
            <x-icon name="moon" :size="15" />
        </label>
    </div>
    @yield('content')
    <script src="{{ asset('js/theme.js') }}" defer></script>
</body>
</html>
