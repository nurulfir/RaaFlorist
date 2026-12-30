<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') · Raaflorist</title>
    @include('layouts.partials.assets')
    @include('layouts.partials.theme-init')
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
