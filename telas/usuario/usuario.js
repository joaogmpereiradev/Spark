(function () {
    'use strict';

    function tratarImagensComFallback() {
        document.querySelectorAll('img[data-fallback-src]').forEach(function (img) {
            img.addEventListener('error', function () {
                var fallback = img.getAttribute('data-fallback-src');
                if (!fallback || img.dataset.fallbackApplied === '1') return;
                img.dataset.fallbackApplied = '1';
                img.src = fallback;
            });
        });
    }

    function iniciarSeguirPerfil() {
        var btn = document.getElementById('btn-follow-profile');
        if (!btn) return;

        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-perfil-id');
            var countEl = document.getElementById('count-seguidores');
            var totalAtual = countEl ? parseInt(countEl.textContent, 10) || 0 : 0;
            var seguindo = btn.classList.contains('btn-seguindo');

            if (seguindo) {
                btn.className = 'btn-action btn-seguir';
                btn.textContent = 'Seguir';
                if (countEl) countEl.textContent = String(Math.max(0, totalAtual - 1));
            } else {
                btn.className = 'btn-action btn-seguindo';
                btn.textContent = 'Seguindo';
                if (countEl) countEl.textContent = String(totalAtual + 1);
            }

            var dados = new FormData();
            dados.append('id', id);

            var tokenPromise = typeof window.sparkCsrfToken === 'function'
                ? window.sparkCsrfToken()
                : Promise.resolve('');

            tokenPromise
                .then(function (token) {
                    return fetch('../perfil/seguir.php', {
                        method: 'POST',
                        body: dados,
                        credentials: 'same-origin',
                        headers: token ? { 'X-CSRF-Token': token } : {}
                    });
                })
                .then(function (response) {
                    return response.json();
                })
                .then(function (data) {
                    if (!data || !data.success) {
                        window.location.reload();
                    }
                })
                .catch(function () {
                    window.location.reload();
                });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        tratarImagensComFallback();
        iniciarSeguirPerfil();
    });
})();
