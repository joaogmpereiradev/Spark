(function () {
    'use strict';

    var urlBase = document.body.dataset.baseUrl || '/';
    var pathAtual = window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/'));

    function escaparUrlCss(valor) {
        return String(valor || '').replace(/\\/g, '\\\\').replace(/"/g, '\\"');
    }

    function criarCardEvento(evento) {
        var link = document.createElement('a');
        link.href = urlBase + 'telas/evento/tela-evento.php?id=' + encodeURIComponent(evento.id);
        link.className = 'event-card-link';

        var card = document.createElement('div');
        card.className = 'event-card featured';
        card.style.setProperty('--event-cover', 'url("' + escaparUrlCss(evento.imagem) + '")');

        var content = document.createElement('div');
        content.className = 'card-content';

        var info = document.createElement('div');
        info.className = 'event-info';

        var titulo = document.createElement('h3');
        titulo.textContent = evento.nome || '';
        var parque = document.createElement('p');
        parque.textContent = evento.parque || '';
        info.appendChild(titulo);
        info.appendChild(parque);

        var host = document.createElement('div');
        host.className = 'event-host';

        var avatar = document.createElement('img');
        avatar.src = evento.avatar || '';
        avatar.alt = 'Avatar do Host';
        var hostNome = document.createElement('span');
        hostNome.textContent = evento.host_nome || '';
        host.appendChild(avatar);
        host.appendChild(hostNome);

        content.appendChild(info);
        content.appendChild(host);
        card.appendChild(content);
        link.appendChild(card);
        return link;
    }

    function iniciarCarrossel() {
        var carousel = document.querySelector('.category-list');
        if (!carousel) return;

        var savedScrollPos = sessionStorage.getItem('carouselScrollPos');
        if (savedScrollPos) {
            carousel.scrollLeft = parseInt(savedScrollPos, 10) || 0;
            sessionStorage.removeItem('carouselScrollPos');
        }

        carousel.querySelectorAll('.category-item-link').forEach(function (link) {
            link.addEventListener('click', function () {
                sessionStorage.setItem('carouselScrollPos', carousel.scrollLeft);
            });
        });
    }

    function iniciarBuscaRapida() {
        var inputBusca = document.getElementById('input-busca');
        var listaSugestoes = document.getElementById('sugestoes-lista');
        if (!inputBusca || !listaSugestoes) return;

        var urlBusca = pathAtual + '/busca_rapida.php';

        inputBusca.addEventListener('input', function () {
            var termo = inputBusca.value;
            if (termo.length < 2) {
                listaSugestoes.replaceChildren();
                listaSugestoes.style.display = 'none';
                return;
            }

            fetch(urlBusca + '?termo=' + encodeURIComponent(termo))
                .then(function (response) {
                    if (!response.ok) throw new Error('Erro na rede');
                    return response.json();
                })
                .then(function (data) {
                    listaSugestoes.replaceChildren();
                    if (data && data.length > 0) {
                        listaSugestoes.style.display = 'block';
                        data.forEach(function (evento) {
                            var item = document.createElement('a');
                            item.className = 'suggestion-item';
                            item.href = urlBase + 'telas/evento/tela-evento.php?id=' + encodeURIComponent(evento.idEvento);

                            var icon = document.createElement('i');
                            icon.className = 'fas fa-calendar-alt';
                            item.appendChild(icon);
                            item.appendChild(document.createTextNode(' ' + evento.nome));
                            listaSugestoes.appendChild(item);
                        });
                    } else {
                        listaSugestoes.style.display = 'none';
                    }
                })
                .catch(function () {
                    listaSugestoes.style.display = 'none';
                });
        });

        document.addEventListener('click', function (event) {
            if (event.target !== inputBusca && !listaSugestoes.contains(event.target)) {
                listaSugestoes.style.display = 'none';
            }
        });
    }

    function iniciarScrollInfinito() {
        var paginaAtual = 1;
        var carregando = false;
        var sentinela = document.getElementById('sentinela');
        var loadingIcon = document.getElementById('loading-icon');
        var feedContainer = document.getElementById('feed-container');
        if (!sentinela || !loadingIcon || !feedContainer) return;

        var params = new URLSearchParams(window.location.search);

        function carregarMaisEventos() {
            if (carregando) return;
            carregando = true;
            loadingIcon.style.display = 'block';

            params.set('pagina', paginaAtual + 1);
            var urlAPI = pathAtual + '/carregar_eventos.php?' + params.toString();

            fetch(urlAPI)
                .then(function (response) {
                    if (!response.ok) throw new Error('Erro na rede');
                    return response.json();
                })
                .then(function (eventos) {
                    if (eventos && eventos.length > 0) {
                        paginaAtual++;
                        eventos.forEach(function (evento) {
                            feedContainer.insertBefore(criarCardEvento(evento), sentinela);
                        });
                    } else if (sentinela.parentNode) {
                        sentinela.remove();
                    }
                })
                .catch(function () {
                    // Silencia falhas de carregamento incremental.
                })
                .finally(function () {
                    carregando = false;
                    loadingIcon.style.display = 'none';
                });
        }

        var observer = new IntersectionObserver(function (entries) {
            if (entries[0].isIntersecting) {
                carregarMaisEventos();
            }
        }, { rootMargin: '100px' });

        observer.observe(sentinela);
    }

    document.addEventListener('DOMContentLoaded', function () {
        iniciarCarrossel();
        iniciarBuscaRapida();
        iniciarScrollInfinito();
    });
})();
