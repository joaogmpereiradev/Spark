/**
 * CSRF do SPARK.
 *
 * - Expõe window.sparkCsrfToken(): promessa com o token da sessão.
 * - Injeta o campo csrf_token em todos os formulários POST da página.
 */
(function () {
    var script = document.currentScript;
    var base = '/';

    if (script && script.src) {
        base = script.src.replace(/assets\/js\/csrf\.js.*$/, '');
    }

    var tokenPromise = null;

    window.sparkCsrfToken = function () {
        if (!tokenPromise) {
            tokenPromise = fetch(base + 'csrf-token.php', {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store'
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Falha ao obter o token CSRF.');
                    }
                    return response.json();
                })
                .then(function (data) {
                    return data && data.token ? data.token : '';
                })
                .catch(function (erro) {
                    console.error('CSRF:', erro);
                    return '';
                });
        }

        return tokenPromise;
    };

    function prepararFormulario(form) {
        var metodo = (form.getAttribute('method') || 'get').toLowerCase();
        if (metodo !== 'post') {
            return;
        }

        var campo = form.querySelector('input[name="csrf_token"]');

        if (!campo) {
            campo = document.createElement('input');
            campo.type = 'hidden';
            campo.name = 'csrf_token';
            campo.value = '';
            form.appendChild(campo);
        }

        window.sparkCsrfToken().then(function (token) {
            if (token) {
                campo.value = token;
            }
        });

        form.addEventListener('submit', function (evento) {
            if (campo.value) {
                return;
            }

            evento.preventDefault();

            window.sparkCsrfToken().then(function (token) {
                campo.value = token;

                if (form.requestSubmit) {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        });
    }

    function prepararFormularios() {
        var formularios = document.querySelectorAll('form');
        Array.prototype.forEach.call(formularios, prepararFormulario);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', prepararFormularios);
    } else {
        prepararFormularios();
    }
})();
