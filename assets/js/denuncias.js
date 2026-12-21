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
        modal.style.cssText = 'position:fixed;inset:0;z-index:9999;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(0,0,0,.55);';

        var opcoes = MOTIVOS.map(function (item) {
            return '<option value="' + item[0] + '">' + escaparHtml(item[1]) + '</option>';
        }).join('');

        modal.innerHTML =
            '<div style="background:#fff;color:#212529;width:100%;max-width:460px;border-radius:12px;padding:22px;box-shadow:0 12px 35px rgba(0,0,0,.25);font-family:Inter,system-ui,sans-serif;">' +
                '<h2 id="spark-denuncia-titulo" style="margin:0 0 10px;font-size:1.15rem;color:#2e5a12;">Denunciar avaliação</h2>' +
                '<p style="margin:0 0 14px;font-size:.9rem;color:#555;line-height:1.4;">Avaliação de <strong>' + escaparHtml(autorNome || 'usuário') + '</strong>. Nossa moderação irá analisar o conteúdo denunciado.</p>' +
                '<form id="spark-denuncia-form" style="display:flex;flex-direction:column;gap:12px;">' +
                    '<label for="spark-denuncia-motivo" style="font-size:.85rem;font-weight:600;color:#333;">Motivo</label>' +
                    '<select id="spark-denuncia-motivo" name="motivo" required style="padding:10px;border:1px solid #ccc;border-radius:8px;font:inherit;">' + opcoes + '</select>' +
                    '<label for="spark-denuncia-detalhes" style="font-size:.85rem;font-weight:600;color:#333;">Detalhes (opcional)</label>' +
                    '<textarea id="spark-denuncia-detalhes" name="detalhes" maxlength="500" rows="3" placeholder="Descreva o problema, se quiser..." style="padding:10px;border:1px solid #ccc;border-radius:8px;font:inherit;resize:vertical;"></textarea>' +
                    '<p id="spark-denuncia-status" role="status" aria-live="polite" style="margin:0;min-height:1.2em;font-size:.85rem;"></p>' +
                    '<div style="display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap;">' +
                        '<button type="button" id="spark-denuncia-cancelar" style="padding:10px 14px;border:1px solid #ccc;border-radius:8px;background:#f5f5f5;color:#333;cursor:pointer;font-weight:600;">Cancelar</button>' +
                        '<button type="submit" id="spark-denuncia-enviar" style="padding:10px 14px;border:none;border-radius:8px;background:#448019;color:#fff;cursor:pointer;font-weight:600;">Enviar denúncia</button>' +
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
            status.textContent = 'Enviando...';
            status.style.color = '#555';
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
                        status.textContent = data.message || 'Denúncia registrada.';
                        status.style.color = '#1B5E20';
                        setTimeout(function () { fecharModal(modal); }, 1200);
                    } else {
                        status.textContent = (data && data.message) || 'Não foi possível registrar a denúncia.';
                        status.style.color = '#D32F2F';
                        botao.disabled = false;
                    }
                })
                .catch(function () {
                    status.textContent = 'Erro de conexão ao registrar a denúncia.';
                    status.style.color = '#D32F2F';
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
