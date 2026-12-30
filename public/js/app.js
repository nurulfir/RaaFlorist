document.addEventListener('submit', function (e) {
    var message = e.target.dataset.confirm;
    if (message && !window.confirm(message)) e.preventDefault();
});

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.alert-success').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity .4s ease';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 400);
        }, 6000);
    });
});
