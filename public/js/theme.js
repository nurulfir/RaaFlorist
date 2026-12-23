(function () {
    var KEY = 'raaflorist-theme';
    var root = document.documentElement;
    var mq = window.matchMedia('(prefers-color-scheme: dark)');

    function stored() {
        try { return localStorage.getItem(KEY); } catch (e) { return null; }
    }

    function save(value) {
        try {
            if (value) localStorage.setItem(KEY, value);
            else localStorage.removeItem(KEY);
        } catch (e) {}
    }

    function system() {
        return mq.matches ? 'dark' : 'light';
    }

    function current() {
        var t = stored();
        return t === 'dark' || t === 'light' ? t : system();
    }

    function sync() {
        var isDark = current() === 'dark';
        var boxes = document.querySelectorAll('input.theme-check');
        for (var i = 0; i < boxes.length; i++) {
            boxes[i].checked = isDark;
        }
    }

    function apply() {
        if (stored()) {
            root.setAttribute('data-theme', current());
        } else {
            root.removeAttribute('data-theme');
        }
        sync();
    }

    document.addEventListener('change', function (e) {
        var el = e.target;
        if (!el || !el.classList || !el.classList.contains('theme-check')) return;
        var value = el.checked ? 'dark' : 'light';
        save(value);
        root.setAttribute('data-theme', value);
        sync();
    });

    if (mq.addEventListener) {
        mq.addEventListener('change', apply);
    } else if (mq.addListener) {
        mq.addListener(apply);
    }

    apply();
})();
