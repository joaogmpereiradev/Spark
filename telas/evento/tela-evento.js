(function () {
    'use strict';

    function csrfHeaders() {
        if (typeof window.sparkCsrfToken !== 'function') {
            return Promise.resolve({});
        }
        return window.sparkCsrfToken().then(function (token) {
            return token ? { 'X-CSRF-Token': token } : {};
        });
    }

    function abrirModalAvaliacao() {
        var modal = document.getElementById('evaluation-modal');
        if (!modal) return;
        modal.style.display = 'flex';
        var closeButton = modal.querySelector('[data-close-evaluation-modal]');
        if (closeButton) closeButton.focus();
    }

    function fecharModalAvaliacao() {
        var modal = document.getElementById('evaluation-modal');
        if (modal) modal.style.display = 'none';
    }

    function iniciarEvento(idEvento, button) {
        if (!button || button.disabled) return;

        button.textContent = 'Iniciando...';
        button.disabled = true;

        var formData = new FormData();
        formData.append('idEvento', idEvento);

        csrfHeaders()
            .then(function (headers) {
                return fetch('iniciar_evento.php', {
                    method: 'POST',
                    body: formData,
                    headers: headers
                });
            })
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                if (data.success) {
                    window.location.reload();
                    return;
                }
                alert('Erro: ' + (data.message || 'Não foi possível iniciar o evento.'));
                button.textContent = 'Tente Novamente';
                button.disabled = false;
            })
            .catch(function () {
                alert('Ocorreu um erro de conexão.');
                button.textContent = 'Tente Novamente';
                button.disabled = false;
            });
    }

    function excluirAvaliacao(id) {
        if (!window.confirm('Tem certeza que deseja excluir sua avaliação?')) {
            return;
        }

        var dados = new FormData();
        dados.append('id_avaliacao', id);

        csrfHeaders()
            .then(function (headers) {
                return fetch('excluir_avaliacao.php', {
                    method: 'POST',
                    body: dados,
                    headers: headers
                });
            })
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.msg || 'Não foi possível excluir a avaliação.');
                }
            })
            .catch(function () {
                alert('Erro de conexão ao excluir a avaliação.');
            });
    }

    function alternarMenuAvaliacao(button) {
        var dropdown = button.nextElementSibling;
        if (!dropdown) return;

        document.querySelectorAll('.review-dropdown.show').forEach(function (openDropdown) {
            if (openDropdown !== dropdown) {
                openDropdown.classList.remove('show');
            }
        });

        dropdown.classList.toggle('show');
    }

    function fecharMenusAbertos() {
        document.querySelectorAll('.review-dropdown.show').forEach(function (dropdown) {
            dropdown.classList.remove('show');
        });
    }

    function iniciarContador(button) {
        var eventoStartTime = parseInt(button.dataset.starttimeMs, 10);

        if (Number.isNaN(eventoStartTime)) {
            button.textContent = 'Data inválida';
            return;
        }

        var timerInterval = setInterval(function () {
            var distancia = eventoStartTime - Date.now();

            if (distancia <= 0) {
                clearInterval(timerInterval);
                window.location.reload();
                return;
            }

            var dias = Math.floor(distancia / (1000 * 60 * 60 * 24));
            var horas = Math.floor((distancia % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            var minutos = Math.floor((distancia % (1000 * 60 * 60)) / (1000 * 60));
            var segundos = Math.floor((distancia % (1000 * 60)) / 1000);

            var timerText = 'Começa em: ';
            if (dias > 0) timerText += dias + 'd ';
            timerText += String(horas).padStart(2, '0') + ':' +
                String(minutos).padStart(2, '0') + ':' +
                String(segundos).padStart(2, '0');
            button.textContent = timerText;
        }, 1000);
    }

    function iniciarPreviewImagem() {
        var fileInput = document.getElementById('imagemAvaliacao');
        var previewContainer = document.getElementById('image-preview-container');
        if (!fileInput || !previewContainer) return;

        fileInput.addEventListener('change', function () {
            var file = fileInput.files[0];
            previewContainer.replaceChildren();

            if (!file) return;

            var reader = new FileReader();
            reader.onload = function (event) {
                previewContainer.replaceChildren();

                var img = document.createElement('img');
                img.src = event.target.result;
                img.classList.add('image-preview');
                img.alt = 'Pré-visualização da foto';

                var removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.textContent = 'Remover Foto';
                removeBtn.classList.add('remove-image-btn');
                removeBtn.addEventListener('click', function () {
                    fileInput.value = '';
                    previewContainer.replaceChildren();
                });

                previewContainer.appendChild(img);
                previewContainer.appendChild(removeBtn);
            };
            reader.readAsDataURL(file);
        });
    }

    function destacarComentario() {
        var params = new URLSearchParams(window.location.search);
        var highlightId = params.get('highlight');
        if (!highlightId) return;

        var commentElement = document.getElementById('avaliacao-' + highlightId);
        if (!commentElement) return;

        commentElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
        commentElement.classList.add('highlight');
        setTimeout(function () {
            commentElement.classList.remove('highlight');
        }, 2500);
    }

    document.addEventListener('error', function (event) {
        var img = event.target;
        if (!img || !img.matches || !img.matches('img[data-fallback-src]')) return;
        var fallback = img.getAttribute('data-fallback-src');
        if (fallback && img.dataset.fallbackApplied !== '1') {
            img.dataset.fallbackApplied = '1';
            img.src = fallback;
        }
    }, true);

    document.addEventListener('click', function (event) {
        var backButton = event.target.closest('[data-action="back"]');
        if (backButton) {
            if (window.history.length > 1) {
                window.history.back();
            } else {
                window.location.href = document.querySelector('.bottombar a')?.getAttribute('href') || '/';
            }
            return;
        }

        var openModal = event.target.closest('[data-open-evaluation-modal]');
        if (openModal) {
            abrirModalAvaliacao();
            return;
        }

        var closeModal = event.target.closest('[data-close-evaluation-modal]');
        if (closeModal) {
            fecharModalAvaliacao();
            return;
        }

        if (event.target.matches('.modal-overlay')) {
            fecharModalAvaliacao();
            return;
        }

        var menuButton = event.target.closest('.menu-dots-btn');
        if (menuButton) {
            alternarMenuAvaliacao(menuButton);
            event.stopPropagation();
            return;
        }

        var deleteButton = event.target.closest('[data-delete-review]');
        if (deleteButton) {
            event.preventDefault();
            fecharMenusAbertos();
            excluirAvaliacao(deleteButton.dataset.deleteReview);
            return;
        }

        var startButton = event.target.closest('[data-start-event-id]');
        if (startButton) {
            iniciarEvento(startButton.dataset.startEventId, startButton);
            return;
        }

        if (!event.target.closest('.review-menu-container')) {
            fecharMenusAbertos();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            fecharModalAvaliacao();
            fecharMenusAbertos();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        var btnIniciar = document.getElementById('btnIniciarEvento');
        if (btnIniciar && btnIniciar.hasAttribute('data-starttime-ms')) {
            iniciarContador(btnIniciar);
        }

        iniciarPreviewImagem();
        destacarComentario();
    });
})();
