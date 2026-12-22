(function () {
    'use strict';

    var body = document.body;
    var urlBase = body.dataset.baseUrl || '/';
    var meuId = Number(body.dataset.userId || 0);
    var listaEl = document.getElementById('friends-list');
    var searchInput = document.getElementById('searchInput');
    var searchSection = document.getElementById('search-section');
    if (!listaEl || !searchInput || !searchSection) return;

    var tabButtons = Array.prototype.slice.call(document.querySelectorAll('.tab-btn'));
    var avatarPadrao = listaEl.dataset.avatarPadrao || (urlBase + 'uploads/avatars/default_avatar.jpg');

    var listas = {
        seguindo: JSON.parse(listaEl.dataset.seguindo || '[]'),
        seguidores: JSON.parse(listaEl.dataset.seguidores || '[]'),
        eventos: JSON.parse(listaEl.dataset.eventos || '[]')
    };

    var tabAtual = 'seguindo';
    var typingTimer = null;

    function criarMensagemVazia(texto) {
        var p = document.createElement('p');
        p.className = 'empty-feed-message';
        p.textContent = texto;
        return p;
    }

    function criarImagem(src, alt, classe, fallbackSrc) {
        var img = document.createElement('img');
        img.src = src || fallbackSrc;
        img.alt = alt || '';
        if (classe) img.className = classe;
        if (fallbackSrc) img.dataset.fallbackSrc = fallbackSrc;
        return img;
    }

    function renderizarEventos(lista) {
        if (lista.length === 0) {
            listaEl.replaceChildren(criarMensagemVazia('Nenhum evento de amigos encontrado.'));
            return;
        }

        var fragment = document.createDocumentFragment();
        lista.forEach(function (evt) {
            var dataObj = new Date(evt.dia + 'T00:00:00');
            var dia = String(dataObj.getDate()).padStart(2, '0');
            var mes = String(dataObj.getMonth() + 1).padStart(2, '0');
            var dataFormatada = dia + '/' + mes;
            var horaFormatada = String(evt.horario_inicio || '').substring(0, 5);

            var link = document.createElement('a');
            link.className = 'feed-event-card';
            link.href = urlBase + 'telas/evento/tela-evento.php?id=' + encodeURIComponent(evt.idEvento);

            var header = document.createElement('div');
            header.className = 'feed-card-header';

            header.appendChild(criarImagem(evt.avatar_criador_url, 'Avatar de ' + (evt.nome_criador || ''), 'feed-avatar', evt.avatar_padrao_url || avatarPadrao));

            var userInfo = document.createElement('div');
            userInfo.className = 'feed-user-info';
            var userName = document.createElement('span');
            userName.className = 'feed-user-name';
            userName.textContent = evt.nome_criador || '';
            var username = document.createElement('span');
            username.className = 'feed-username';
            username.textContent = '@' + (evt.username_criador || 'usuario');
            userInfo.appendChild(userName);
            userInfo.appendChild(username);
            header.appendChild(userInfo);

            var imageContainer = document.createElement('div');
            imageContainer.className = 'feed-image-container';
            imageContainer.appendChild(criarImagem(evt.imagem_evento_url, evt.nome || '', 'feed-event-img', evt.evento_padrao_url || (urlBase + 'uploads/eventos/default_event.jpg')));

            var cardBody = document.createElement('div');
            cardBody.className = 'feed-card-body';

            var titleRow = document.createElement('div');
            titleRow.className = 'feed-title-row';
            var titulo = document.createElement('h3');
            titulo.className = 'feed-event-title';
            titulo.textContent = evt.nome || '';
            var dataSpan = document.createElement('span');
            dataSpan.className = 'feed-event-date';
            var calendarIcon = document.createElement('i');
            calendarIcon.className = 'far fa-calendar-alt';
            dataSpan.appendChild(calendarIcon);
            dataSpan.appendChild(document.createTextNode(' ' + dataFormatada + ', ' + horaFormatada));
            titleRow.appendChild(titulo);
            titleRow.appendChild(dataSpan);

            var local = document.createElement('p');
            local.className = 'feed-event-location';
            local.textContent = evt.nome_parque || 'Local a definir';

            var descricao = document.createElement('p');
            descricao.className = 'feed-event-desc';
            descricao.textContent = evt.descricao || 'Sem descrição.';

            cardBody.appendChild(titleRow);
            cardBody.appendChild(local);
            cardBody.appendChild(descricao);
            link.appendChild(header);
            link.appendChild(imageContainer);
            link.appendChild(cardBody);
            fragment.appendChild(link);
        });

        listaEl.replaceChildren(fragment);
    }

    function renderizarPessoas(lista, msgVazia) {
        var filtrada = lista.filter(function (u) {
            return Number(u.idUsuario || u.id) !== meuId;
        });

        if (filtrada.length === 0) {
            var msg = msgVazia || (tabAtual === 'seguindo' ? 'Você não segue ninguém.' : 'Você não tem seguidores ainda.');
            listaEl.replaceChildren(criarMensagemVazia(msg));
            return;
        }

        var fragment = document.createDocumentFragment();
        filtrada.forEach(function (u) {
            var idUsuario = Number(u.idUsuario || u.id);
            var seguindo = u.status_seguir === 'seguindo';

            var item = document.createElement('div');
            item.className = 'friend-item';

            var link = document.createElement('a');
            link.className = 'friend-content-left';
            link.href = urlBase + 'telas/usuario/usuario.php?id=' + encodeURIComponent(idUsuario);
            link.appendChild(criarImagem(u.avatar, u.nome || 'Avatar', 'friend-avatar', avatarPadrao));

            var info = document.createElement('div');
            var nome = document.createElement('span');
            nome.className = 'friend-name';
            nome.textContent = u.nome || '';
            var username = document.createElement('span');
            username.className = 'username-small';
            username.textContent = '@' + (u.username || 'usuario');
            info.appendChild(nome);
            info.appendChild(username);
            link.appendChild(info);

            var botao = document.createElement('button');
            botao.type = 'button';
            botao.className = 'btn-follow ' + (seguindo ? 'seguindo' : 'nao-seguindo');
            botao.dataset.followUser = String(idUsuario);
            botao.textContent = seguindo ? 'Seguindo' : 'Seguir';

            item.appendChild(link);
            item.appendChild(botao);
            fragment.appendChild(item);
        });
        listaEl.replaceChildren(fragment);
    }

    function renderizarLista(lista, msgVazia) {
        if (tabAtual === 'eventos') {
            renderizarEventos(lista);
            return;
        }
        renderizarPessoas(lista, msgVazia);
    }

    function switchTab(tab) {
        tabAtual = tab;
        searchInput.value = '';

        tabButtons.forEach(function (button) {
            button.classList.toggle('active', button.dataset.tab === tab);
        });

        searchSection.hidden = tab === 'eventos';
        renderizarLista(listas[tab] || []);
    }

    function followButtonPara(id) {
        return listaEl.querySelector('[data-follow-user="' + String(id) + '"]');
    }

    function toggleSeguir(id, btn) {
        if (!btn) return;
        var estaSeguindo = btn.classList.contains('seguindo');

        btn.classList.toggle('seguindo', !estaSeguindo);
        btn.classList.toggle('nao-seguindo', estaSeguindo);
        btn.textContent = estaSeguindo ? 'Seguir' : 'Seguindo';

        var formData = new FormData();
        formData.append('id', id);

        var tokenPromise = typeof window.sparkCsrfToken === 'function'
            ? window.sparkCsrfToken()
            : Promise.resolve('');

        tokenPromise.then(function (token) {
            return fetch('seguir.php', {
                method: 'POST',
                body: formData,
                headers: token ? { 'X-CSRF-Token': token } : {}
            });
        }).then(function (response) {
            return response.json();
        }).then(function (data) {
            if (!data || !data.success) {
                var atual = followButtonPara(id);
                if (atual) {
                    atual.classList.toggle('seguindo', estaSeguindo);
                    atual.classList.toggle('nao-seguindo', !estaSeguindo);
                    atual.textContent = estaSeguindo ? 'Seguindo' : 'Seguir';
                }
                alert((data && data.msg) || 'Não foi possível atualizar a relação.');
            }
        }).catch(function () {
            var atual = followButtonPara(id);
            if (atual) {
                atual.classList.toggle('seguindo', estaSeguindo);
                atual.classList.toggle('nao-seguindo', !estaSeguindo);
                atual.textContent = estaSeguindo ? 'Seguindo' : 'Seguir';
            }
            alert('Erro de conexão.');
        });
    }

    tabButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            switchTab(button.dataset.tab);
        });
    });

    listaEl.addEventListener('click', function (event) {
        var botao = event.target.closest('[data-follow-user]');
        if (!botao) return;
        toggleSeguir(botao.dataset.followUser, botao);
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

    searchInput.addEventListener('input', function (event) {
        if (tabAtual === 'eventos') return;
        clearTimeout(typingTimer);
        var termo = event.target.value.trim();
        if (termo.length === 0) {
            switchTab(tabAtual);
            return;
        }
        typingTimer = setTimeout(function () {
            fetch('buscar_usuarios.php?q=' + encodeURIComponent(termo))
                .then(function (response) { return response.json(); })
                .then(function (data) { renderizarLista(Array.isArray(data) ? data : [], 'Nenhum usuário encontrado.'); })
                .catch(function () { renderizarLista([], 'Nenhum usuário encontrado.'); });
        }, 400);
    });

    switchTab('seguindo');
})();
