(function () {
    'use strict';

    document.addEventListener('change', function (event) {
        var input = event.target;
        if (!input || !input.matches || !input.matches('input[data-redirect]')) return;
        var destino = input.getAttribute('data-redirect');
        if (destino) {
            window.location.href = destino;
        }
    });
})();
