(function () {
    'use strict';

    function normalizar(texto) {
        return (texto || '')
            .toString()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    function iniciar() {
        var lista = document.getElementById('favorites-list');
        if (!lista) return;

        var apiUrl = lista.getAttribute('data-api-url') || '';
        var searchInput = document.getElementById('favorites-search');
        var statusEl = document.getElementById('favorites-status');
        var countEl = document.getElementById('favorites-count');
        var emptyEl = document.getElementById('favorites-empty');
        var noResultsEl = document.getElementById('favorites-no-results');

        function cartoes() {
            return Array.prototype.slice.call(lista.querySelectorAll('.favorite-card'));
        }

        function atualizarContagem(total) {
            if (countEl) {
                countEl.textContent = total + (total === 1 ? ' parque salvo' : ' parques salvos');
            }
        }

        function mostrarStatus(mensagem, tinhaErro) {
            if (!statusEl) return;
            statusEl.textContent = mensagem || '';
            statusEl.classList.toggle('is-error', !!tinhaErro);
        }

        function aplicarFiltro() {
            var termo = normalizar(searchInput ? searchInput.value : '');
            var visiveis = 0;
            cartoes().forEach(function (card) {
                var texto = normalizar(card.textContent + ' ' + (card.getAttribute('data-place-id') || ''));
                var mostrar = !termo || texto.indexOf(termo) !== -1;
                card.hidden = !mostrar;
                if (mostrar) visiveis++;
            });
            if (noResultsEl) {
                noResultsEl.hidden = !(termo && visiveis === 0 && cartoes().length > 0);
            }
        }

        function atualizarEstadoVazio() {
            var restantes = cartoes().length;
            atualizarContagem(restantes);
            if (emptyEl) {
                emptyEl.hidden = restantes > 0;
            }
            if (restantes === 0) {
                if (noResultsEl) noResultsEl.hidden = true;
                if (searchInput) searchInput.value = '';
            }
            aplicarFiltro();
        }

        if (searchInput) {
            searchInput.addEventListener('input', aplicarFiltro);
        }

        var searchButton = document.getElementById('favorites-search-button');
        if (searchButton) {
            searchButton.addEventListener('click', aplicarFiltro);
        }

        lista.addEventListener('click', function (event) {
            var botao = event.target.closest ? event.target.closest('.favorite-remove-button') : null;
            if (!botao) return;

            var placeId = botao.getAttribute('data-place-id');
            if (!placeId || !apiUrl) return;

            botao.disabled = true;
            mostrarStatus('Removendo dos favoritos...', false);

            var formData = new FormData();
            formData.append('action', 'remove');
            formData.append('place_id', placeId);

            window.sparkCsrfToken().then(function (token) {
                if (token) formData.append('csrf_token', token);
                return fetch(apiUrl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                });
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('Erro HTTP ' + response.status);
                }
                return response.json();
            }).then(function (data) {
                if (!data || data.success !== true) {
                    throw new Error((data && data.message) || 'Não foi possível remover o favorito.');
                }
                var card = botao.closest ? botao.closest('.favorite-card') : null;
                if (card) card.remove();
                atualizarEstadoVazio();
                mostrarStatus('Parque removido dos favoritos.', false);
            }).catch(function (erro) {
                botao.disabled = false;
                mostrarStatus(erro && erro.message ? erro.message : 'Erro ao remover favorito.', true);
            });
        });

        atualizarEstadoVazio();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
})();
