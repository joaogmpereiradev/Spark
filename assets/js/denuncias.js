/**
 * Canal de denúncias do Spark.
 *
 * - Delegação para elementos com data-spark-denunciar (tipo, id, autor).
 * - Modal acessível (role=dialog, foco inicial, fechar com Esc/clique fora).
 * - Envia denúncia via POST com token CSRF para telas/denuncias/api.php.
 */
(function () {
    var scriptAtual = document.currentScript;
    var base = '/';
    if (scriptAtual && scriptAtual.src) {
        base = scriptAtual.src.replace(/assets\/js\/denuncias\.js.*$/, '');
    }
    var API_URL = base + 'telas/denuncias/api.php';

    var MOTIVOS = [
        ['spam', 'Spam ou propaganda'],
        ['ofensa', 'Ofensa, discurso de ódio ou assédio'],
        ['informacao_falsa', 'Informação falsa ou enganosa'],
        ['assedio', 'Conteúdo impróprio'],
        ['outro', 'Outro motivo']
    ];

    function escaparHtml(valor) {
        return String(valor == null ? '' : valor)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function fecharModal(modal) {
        if (!modal) return;
        modal.remove();
        document.removeEventListener('keydown', aoTeclar);
    }

    function definirStatus(status, texto, estado) {
        status.textContent = texto;
        status.classList.remove('is-enviando', 'is-sucesso', 'is-erro');
        if (estado) status.classList.add(estado);
    }

    function aoTeclar(evento) {
        if (evento.key === 'Escape') {
            var modalAberto = document.getElementById('spark-denuncia-modal');
            fecharModal(modalAberto);
        }
    }

    window.sparkAbrirDenuncia = function (tipo, idAvaliacao, autorNome) {
        var anterior = document.getElementById('spark-denuncia-modal');
        if (anterior) anterior.remove();

        var modal = document.createElement('div');
        modal.id = 'spark-denuncia-modal';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-labelledby', 'spark-denuncia-titulo');
        modal.className = 'spark-denuncia-modal';

        var opcoes = MOTIVOS.map(function (item) {
            return '<option value="' + item[0] + '">' + escaparHtml(item[1]) + '</option>';
        }).join('');

        modal.innerHTML =
            '<div class="spark-denuncia-card">' +
                '<h2 id="spark-denuncia-titulo" class="spark-denuncia-titulo">Denunciar avaliação</h2>' +
                '<p class="spark-denuncia-descricao">Avaliação de <strong>' + escaparHtml(autorNome || 'usuário') + '</strong>. Nossa moderação irá analisar o conteúdo denunciado.</p>' +
                '<form id="spark-denuncia-form" class="spark-denuncia-form">' +
                    '<label for="spark-denuncia-motivo" class="spark-denuncia-label">Motivo</label>' +
                    '<select id="spark-denuncia-motivo" name="motivo" required class="spark-denuncia-campo">' + opcoes + '</select>' +
                    '<label for="spark-denuncia-detalhes" class="spark-denuncia-label">Detalhes (opcional)</label>' +
                    '<textarea id="spark-denuncia-detalhes" name="detalhes" maxlength="500" rows="3" placeholder="Descreva o problema, se quiser..." class="spark-denuncia-campo spark-denuncia-textarea"></textarea>' +
                    '<p id="spark-denuncia-status" role="status" aria-live="polite" class="spark-denuncia-status"></p>' +
                    '<div class="spark-denuncia-acoes">' +
                        '<button type="button" id="spark-denuncia-cancelar" class="spark-denuncia-btn spark-denuncia-btn-cancelar">Cancelar</button>' +
                        '<button type="submit" id="spark-denuncia-enviar" class="spark-denuncia-btn spark-denuncia-btn-enviar">Enviar denúncia</button>' +
                    '</div>' +
                '</form>' +
            '</div>';

        document.body.appendChild(modal);
        document.addEventListener('keydown', aoTeclar);

        modal.addEventListener('click', function (evento) {
            if (evento.target === modal) fecharModal(modal);
        });

        var cancelar = modal.querySelector('#spark-denuncia-cancelar');
        var form = modal.querySelector('#spark-denuncia-form');
        var status = modal.querySelector('#spark-denuncia-status');
        var botao = modal.querySelector('#spark-denuncia-enviar');
        var selectMotivo = modal.querySelector('#spark-denuncia-motivo');

        cancelar.addEventListener('click', function () { fecharModal(modal); });
        selectMotivo.focus();

        form.addEventListener('submit', function (evento) {
            evento.preventDefault();
            definirStatus(status, 'Enviando...', 'is-enviando');
            botao.disabled = true;

            var dados = new FormData();
            dados.append('action', 'create');
            dados.append('tipo', tipo);
            dados.append('id_avaliacao', String(idAvaliacao));
            dados.append('motivo', form.motivo.value);
            dados.append('detalhes', form.detalhes.value.trim());

            var tokenPromise = (typeof window.sparkCsrfToken === 'function')
                ? window.sparkCsrfToken()
                : Promise.resolve('');

            tokenPromise.then(function (token) {
                if (token) dados.append('csrf_token', token);
                return fetch(API_URL, {
                    method: 'POST',
                    body: dados,
                    credentials: 'same-origin'
                });
            })
                .then(function (resposta) {
                    return resposta.json().catch(function () { return { success: false, message: 'Resposta inválida do servidor.' }; });
                })
                .then(function (data) {
                    if (data && data.success) {
                        definirStatus(status, data.message || 'Denúncia registrada.', 'is-sucesso');
                        setTimeout(function () { fecharModal(modal); }, 1200);
                    } else {
                        definirStatus(status, (data && data.message) || 'Não foi possível registrar a denúncia.', 'is-erro');
                        botao.disabled = false;
                    }
                })
                .catch(function () {
                    definirStatus(status, 'Erro de conexão ao registrar a denúncia.', 'is-erro');
                    botao.disabled = false;
                });
        });
    };

    document.addEventListener('click', function (evento) {
        var alvo = evento.target && evento.target.closest ? evento.target.closest('[data-spark-denunciar]') : null;
        if (!alvo) return;
        evento.preventDefault();
        window.sparkAbrirDenuncia(
            alvo.getAttribute('data-tipo') || 'evento',
            Number(alvo.getAttribute('data-id') || 0),
            alvo.getAttribute('data-autor') || ''
        );
    });
})();
