{{-- Dijalankan sebelum render agar tema tidak berkedip. --}}
<script>
    (function () {
        var t = null;
        try { t = localStorage.getItem('raaflorist-theme'); } catch (e) {}
        if (t === 'dark' || t === 'light') {
            document.documentElement.setAttribute('data-theme', t);
        }
    })();
</script>
