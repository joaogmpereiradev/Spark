(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var target = event.target.closest('[data-confirm]');
        if (!target) return;

        if (target.tagName === 'FORM') return;

        var message = target.getAttribute('data-confirm');
        if (message && !window.confirm(message)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.matches || !form.matches('form[data-confirm]')) return;

        var message = form.getAttribute('data-confirm');
        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });
})();
