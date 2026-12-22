(function () {
    'use strict';

    var baseUrl = window.location.pathname.replace(/telas\/perfil\/.*$/, '');
    var searchInput = document.getElementById('search-input');
    var searchButton = document.getElementById('search-button');
    var resultsContainer = document.getElementById('search-results-container');
    if (!searchInput || !resultsContainer) return;

    function criarAvatar(user) {
        var imagem = document.createElement('img');
        imagem.className = 'avatar';
        imagem.alt = 'Avatar de ' + (user.nome || '');
        imagem.src = user.avatar_path
            ? baseUrl + String(user.avatar_path).replace(/^\//, '')
            : baseUrl + 'uploads/avatars/default_avatar.jpg';
        imagem.dataset.fallbackSrc = baseUrl + 'uploads/avatars/default_avatar.jpg';
        return imagem;
    }

    function renderizarResultados(usuarios) {
        resultsContainer.replaceChildren();

        if (!usuarios || usuarios.length === 0) {
            var vazio = document.createElement('p');
            vazio.className = 'empty-message';
            vazio.textContent = 'Nenhum usuário encontrado.';
            resultsContainer.appendChild(vazio);
            return;
        }

        var fragment = document.createDocumentFragment();
        usuarios.forEach(function (user) {
            var card = document.createElement('div');
            card.className = 'friend-card search-result';
            card.appendChild(criarAvatar(user));

            var info = document.createElement('div');
            info.className = 'user-info';
            var nome = document.createElement('h3');
            nome.textContent = user.nome || '';
            var username = document.createElement('p');
            username.textContent = '@' + (user.username || '');
            info.appendChild(nome);
            info.appendChild(username);

            var botao = document.createElement('button');
            botao.type = 'button';
            botao.className = 'btn-add';
            botao.dataset.addFriend = String(user.idUsuario);
            botao.setAttribute('aria-label', 'Enviar solicitação para ' + (user.nome || 'usuário'));
            var icone = document.createElement('i');
            icone.className = 'fa-solid fa-user-plus';
            botao.appendChild(icone);

            card.appendChild(info);
            card.appendChild(botao);
            fragment.appendChild(card);
        });
        resultsContainer.appendChild(fragment);
    }

    function buscar() {
        var query = searchInput.value.trim();
        if (query.length < 2) return;

        fetch('buscar_usuarios.php?q=' + encodeURIComponent(query))
            .then(function (response) { return response.json(); })
            .then(function (data) { renderizarResultados(Array.isArray(data) ? data : []); })
            .catch(function () { renderizarResultados([]); });
    }

    function enviarSolicitacao(idAmigo, buttonElement) {
        if (!buttonElement || buttonElement.disabled) return;

        var tokenPromise = typeof window.sparkCsrfToken === 'function'
            ? window.sparkCsrfToken()
            : Promise.resolve('');

        tokenPromise.then(function (token) {
            return fetch('enviar_solicitacao.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    ...(token ? { 'X-CSRF-Token': token } : {})
                },
                body: JSON.stringify({ idAmigo: idAmigo })
            });
        }).then(function (response) {
            return response.json();
        }).then(function (data) {
            if (data && data.success) {
                buttonElement.replaceChildren();
                var icone = document.createElement('i');
                icone.className = 'fa-solid fa-check';
                buttonElement.appendChild(icone);
                buttonElement.disabled = true;
            } else {
                alert('Erro: ' + ((data && data.message) || 'Não foi possível enviar a solicitação.'));
            }
        }).catch(function () {
            alert('Erro de conexão ao enviar a solicitação.');
        });
    }

    if (searchButton) {
        searchButton.addEventListener('click', buscar);
    }
    searchInput.addEventListener('keyup', function (event) {
        if (event.key === 'Enter') buscar();
    });

    resultsContainer.addEventListener('click', function (event) {
        var botao = event.target.closest('[data-add-friend]');
        if (botao) enviarSolicitacao(botao.dataset.addFriend, botao);
    });

    document.addEventListener('error', function (event) {
        var img = event.target;
        if (!img || !img.matches || !img.matches('img[data-fallback-src]')) return;
        var fallback = img.getAttribute('data-fallback-src');
        if (fallback && img.dataset.fallbackApplied !== '1') {
            img.dataset.fallbackApplied = '1';
            img.src = fallback;
        }
    }, true);
})();
