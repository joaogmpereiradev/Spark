(function () {
    'use strict';

    var urlBase = document.body.dataset.baseUrl || '/';
    var searchInput = document.getElementById('eventSearch');
    var noResultsBox = document.getElementById('global-no-results');
    var noResultsText = document.getElementById('no-results-text');
    var tabButtons = Array.prototype.slice.call(document.querySelectorAll('.tab-button'));

    function moveIndicator(activeBtn) {
        var indicator = document.querySelector('.active-tab-indicator');
        if (activeBtn && indicator) {
            indicator.style.width = activeBtn.offsetWidth + 'px';
            indicator.style.transform = 'translateX(' + activeBtn.offsetLeft + 'px)';
        }
    }

    function filterEvents() {
        if (!searchInput) return;
        var query = searchInput.value.toLowerCase().trim();
        var activeTab = document.querySelector('.tab-content.active');
        var activeBtn = document.querySelector('.tab-button.active');
        var tabNameFriendly = activeBtn ? activeBtn.dataset.label : 'Aba atual';

        if (!activeTab) return;

        var cards = activeTab.querySelectorAll('.post-link');
        var emptyMessage = activeTab.querySelector('.empty-message');
        var isOriginallyEmpty = cards.length === 0 && emptyMessage;

        if (isOriginallyEmpty && query === '') {
            noResultsBox.style.display = 'none';
            if (emptyMessage) emptyMessage.style.display = 'block';
            return;
        }

        var visibleCount = 0;

        cards.forEach(function (card) {
            var searchText = card.dataset.search || '';
            var container = card.closest('.card-container');

            if (searchText.indexOf(query) !== -1) {
                if (container) container.style.display = '';
                else card.style.display = '';
                visibleCount++;
            } else {
                if (container) container.style.display = 'none';
                else card.style.display = 'none';
            }
        });

        if (visibleCount === 0) {
            if (query !== '') {
                if (emptyMessage) emptyMessage.style.display = 'none';
                noResultsText.replaceChildren();
                noResultsText.appendChild(document.createTextNode('Nenhum evento encontrado na aba '));
                var tabHighlight = document.createElement('span');
                tabHighlight.className = 'highlight-tab';
                tabHighlight.textContent = tabNameFriendly;
                noResultsText.appendChild(tabHighlight);
                noResultsText.appendChild(document.createTextNode(' para a busca '));
                var termHighlight = document.createElement('span');
                termHighlight.className = 'highlight-term';
                termHighlight.textContent = '"' + searchInput.value + '"';
                noResultsText.appendChild(termHighlight);
                noResultsBox.style.display = 'block';
            } else {
                noResultsBox.style.display = 'none';
                if (emptyMessage) emptyMessage.style.display = 'block';
            }
        } else {
            noResultsBox.style.display = 'none';
            if (emptyMessage) emptyMessage.style.display = 'none';
        }
    }

    function showTab(tabName, element) {
        document.querySelectorAll('.tab-content').forEach(function (content) {
            content.classList.remove('active');
        });
        var targetTab = document.getElementById(tabName);
        if (targetTab) targetTab.classList.add('active');

        tabButtons.forEach(function (button) {
            button.classList.remove('active');
        });
        var activeBtn = element || tabButtons.find(function (button) {
            return button.dataset.tab === tabName;
        });
        if (activeBtn) activeBtn.classList.add('active');

        moveIndicator(activeBtn);
        filterEvents();
    }

    function fecharMenus() {
        document.querySelectorAll('.card-menu-dropdown.show').forEach(function (dropdown) {
            dropdown.classList.remove('show');
        });
    }

    function excluirEvento(id) {
        if (!window.confirm('Tem certeza que deseja excluir este evento?')) return;

        var dados = new FormData();
        dados.append('id', id);

        var tokenPromise = typeof window.sparkCsrfToken === 'function'
            ? window.sparkCsrfToken()
            : Promise.resolve('');

        tokenPromise.then(function (token) {
            return fetch(urlBase + 'telas/atividades/excluir-evento.php', {
                method: 'POST',
                body: dados,
                headers: token ? { 'X-CSRF-Token': token } : {}
            });
        }).then(function () {
            window.location.href = urlBase + 'telas/atividades/atividades.php?aba=meus-eventos';
        });
    }

    tabButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            showTab(button.dataset.tab, button);
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', filterEvents);
    }

    document.addEventListener('click', function (event) {
        var menuButton = event.target.closest('[data-card-menu]');
        if (menuButton) {
            event.preventDefault();
            event.stopPropagation();

            var dropdown = menuButton.nextElementSibling;
            if (!dropdown) return;
            var isOpen = dropdown.classList.contains('show');
            fecharMenus();
            if (!isOpen) dropdown.classList.add('show');
            return;
        }

        var deleteButton = event.target.closest('[data-delete-event]');
        if (deleteButton) {
            event.preventDefault();
            event.stopPropagation();
            fecharMenus();
            excluirEvento(deleteButton.dataset.deleteEvent);
            return;
        }

        if (!event.target.closest('.card-menu-btn') && !event.target.closest('.card-menu-dropdown')) {
            fecharMenus();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        var params = new URLSearchParams(window.location.search);
        var abaParaAtivar = params.get('aba') || 'proximos';
        var startBtn = tabButtons.find(function (button) {
            return button.dataset.tab === abaParaAtivar;
        });
        showTab(abaParaAtivar, startBtn);

        window.addEventListener('resize', function () {
            moveIndicator(document.querySelector('.tab-button.active'));
        });
    });
})();
