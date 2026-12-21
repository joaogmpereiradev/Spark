<?php
require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/csrf.php';

$idAdmin = (int) $_SESSION['id_usuario'];
$url_base = BASE_URL;

$stmtAdmin = $conn->prepare("SELECT nome, tipo FROM Usuario WHERE idUsuario = ? LIMIT 1");
$stmtAdmin->bind_param('i', $idAdmin);
$stmtAdmin->execute();
$admin = $stmtAdmin->get_result()->fetch_assoc();
$stmtAdmin->close();

if (!$admin || $admin['tipo'] !== 'admin') {
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<link rel="stylesheet" href="../../assets/css/tokens.css"><title>Acesso negado - Spark</title></head>'
        . '<body style="font-family:system-ui,sans-serif;background:#f6f8ff;color:#212529;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0;padding:20px;">'
        . '<main style="background:#fff;padding:28px;border-radius:12px;max-width:420px;text-align:center;box-shadow:0 10px 25px rgba(0,0,0,.12);">'
        . '<h1 style="font-size:1.25rem;color:#b42318;margin:0 0 10px;">Acesso negado</h1>'
        . '<p style="margin:0 0 18px;line-height:1.5;">Esta área é restrita à moderação (usuários administradores).</p>'
        . '<a href="' . htmlspecialchars($url_base . 'telas/usuario/teladeusuario.php', ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#448019;color:#fff;text-decoration:none;padding:10px 16px;border-radius:8px;font-weight:600;">Voltar para a conta</a>'
        . '</main></body></html>';
    $conn->close();
    exit();
}

$mensagens = [
    'status' => 'Status da denúncia atualizado.',
    'removida' => 'Avaliação removida e denúncia marcada como aceita.',
    'nao_encontrada' => 'Denúncia ou avaliação não encontrada.',
    'invalida' => 'Ação inválida.',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    spark_csrf_exigir();

    $idDenuncia = (int) ($_POST['idDenuncia'] ?? 0);
    $acao = trim((string) ($_POST['acao'] ?? ''));

    $stmtDen = $conn->prepare("SELECT idDenuncia, tipoAvaliacao, idAvaliacao FROM Denuncias WHERE idDenuncia = ? LIMIT 1");
    $stmtDen->bind_param('i', $idDenuncia);
    $stmtDen->execute();
    $denuncia = $stmtDen->get_result()->fetch_assoc();
    $stmtDen->close();

    if (!$denuncia) {
        $conn->close();
        header('Location: ' . $url_base . 'telas/admin/denuncias.php?msg=nao_encontrada');
        exit();
    }

    $statusPermitidos = ['pendente', 'em_analise', 'aceita', 'rejeitada'];
    $msg = 'invalida';

    if (in_array($acao, $statusPermitidos, true)) {
        $stmtUp = $conn->prepare("UPDATE Denuncias SET status = ?, resolvido_por = NULL, resolvido_em = NULL WHERE idDenuncia = ?");
        $stmtUp->bind_param('si', $acao, $idDenuncia);
        $stmtUp->execute();
        $stmtUp->close();

        if (in_array($acao, ['aceita', 'rejeitada'], true)) {
            $stmtUp = $conn->prepare("UPDATE Denuncias SET status = ?, resolvido_por = ?, resolvido_em = NOW() WHERE idDenuncia = ?");
            $stmtUp->bind_param('sii', $acao, $idAdmin, $idDenuncia);
            $stmtUp->execute();
            $stmtUp->close();
        }
        $msg = 'status';
    } elseif ($acao === 'remover') {
        $tipo = $denuncia['tipoAvaliacao'];
        $idAvaliacao = (int) $denuncia['idAvaliacao'];
        $imagem = null;
        $existe = false;

        if ($tipo === 'evento') {
            $stmtAv = $conn->prepare("SELECT imagem_path FROM Avaliacao_evento WHERE idAvaliacao = ? LIMIT 1");
            $stmtAv->bind_param('i', $idAvaliacao);
            $stmtAv->execute();
            $av = $stmtAv->get_result()->fetch_assoc();
            $stmtAv->close();
            if ($av) {
                $existe = true;
                $imagem = $av['imagem_path'] ?? null;
            }
        } else {
            $stmtAv = $conn->prepare("SELECT idAvaliacao FROM Avaliacao_parque WHERE idAvaliacao = ? LIMIT 1");
            $stmtAv->bind_param('i', $idAvaliacao);
            $stmtAv->execute();
            $existe = (bool) $stmtAv->get_result()->fetch_assoc();
            $stmtAv->close();
        }

        if ($existe) {
            try {
                $conn->begin_transaction();

                if ($tipo === 'evento') {
                    $stmtDel = $conn->prepare("DELETE FROM Avaliacao_evento WHERE idAvaliacao = ?");
                } else {
                    $stmtDel = $conn->prepare("DELETE FROM Avaliacao_parque WHERE idAvaliacao = ?");
                }
                $stmtDel->bind_param('i', $idAvaliacao);
                $stmtDel->execute();
                $stmtDel->close();

                $stmtResolve = $conn->prepare(
                    "UPDATE Denuncias
                     SET status = 'aceita', resolvido_por = ?, resolvido_em = NOW()
                     WHERE tipoAvaliacao = ? AND idAvaliacao = ?"
                );
                $stmtResolve->bind_param('isi', $idAdmin, $tipo, $idAvaliacao);
                $stmtResolve->execute();
                $stmtResolve->close();

                $conn->commit();
                $msg = 'removida';
            } catch (Throwable $e) {
                $conn->rollback();
                error_log('Erro ao remover avaliação denunciada: ' . $e->getMessage());
                $msg = 'invalida';
            }

            if ($msg === 'removida' && is_string($imagem) && $imagem !== '') {
                $rel = ltrim(str_replace('\\', '/', $imagem), '/');
                $baseUploads = realpath(__DIR__ . '/../../uploads/avaliacoes');
                $arquivo = realpath(__DIR__ . '/../../' . $rel);
                if ($baseUploads !== false && $arquivo !== false
                    && strpos($arquivo, $baseUploads . DIRECTORY_SEPARATOR) === 0
                    && is_file($arquivo)) {
                    @unlink($arquivo);
                }
            }
        } else {
            $msg = 'nao_encontrada';
        }
    }

    $conn->close();
    spark_log('info', 'moderacao.acao', [
        'idDenuncia' => $idDenuncia,
        'acao' => $acao,
        'resultado' => $msg,
    ]);
    header('Location: ' . $url_base . 'telas/admin/denuncias.php?msg=' . $msg);
    exit();
}

$resumo = ['pendente' => 0, 'em_analise' => 0, 'aceita' => 0, 'rejeitada' => 0];
$resResumo = $conn->query("SELECT status, COUNT(*) AS total FROM Denuncias GROUP BY status");
if ($resResumo) {
    while ($linha = $resResumo->fetch_assoc()) {
        if (isset($resumo[$linha['status']])) {
            $resumo[$linha['status']] = (int) $linha['total'];
        }
    }
}

$sqlLista = "
    SELECT
        d.idDenuncia,
        d.tipoAvaliacao,
        d.idAvaliacao,
        d.motivo,
        d.detalhes,
        d.status,
        d.criado_em,
        d.resolvido_em,
        den.nome AS denunciante_nome,
        den.username AS denunciante_username,
        resp.nome AS resolvido_por_nome,
        CASE WHEN d.tipoAvaliacao = 'evento' THEN ae.comentario ELSE ap.comentario END AS comentario,
        CASE WHEN d.tipoAvaliacao = 'evento' THEN ae.imagem_path ELSE NULL END AS imagem_path,
        CASE WHEN d.tipoAvaliacao = 'evento' THEN ae.nota ELSE ap.nota END AS nota,
        CASE WHEN d.tipoAvaliacao = 'evento' THEN ae.idEvento ELSE ap.idParque END AS alvo_id,
        CASE WHEN d.tipoAvaliacao = 'evento' THEN ev.nome ELSE p.nome END AS alvo_nome,
        CASE WHEN d.tipoAvaliacao = 'evento' THEN ev.dia ELSE NULL END AS evento_dia,
        CASE WHEN d.tipoAvaliacao = 'evento' THEN ae.idUsuario ELSE ap.idUsuario END AS autor_id,
        CASE WHEN d.tipoAvaliacao = 'evento' THEN ae.data_avaliacao ELSE ap.created_at END AS data_avaliacao,
        autor.nome AS autor_nome,
        autor.username AS autor_username
    FROM Denuncias d
    JOIN Usuario den ON d.idUsuarioDenunciante = den.idUsuario
    LEFT JOIN Usuario resp ON d.resolvido_por = resp.idUsuario
    LEFT JOIN Avaliacao_evento ae ON d.tipoAvaliacao = 'evento' AND d.idAvaliacao = ae.idAvaliacao
    LEFT JOIN Evento ev ON ae.idEvento = ev.idEvento
    LEFT JOIN Avaliacao_parque ap ON d.tipoAvaliacao = 'parque' AND d.idAvaliacao = ap.idAvaliacao
    LEFT JOIN Parque p ON ap.idParque = p.idParque
    LEFT JOIN Usuario autor ON autor.idUsuario = CASE
        WHEN d.tipoAvaliacao = 'evento' THEN ae.idUsuario
        ELSE ap.idUsuario
    END
    ORDER BY FIELD(d.status, 'pendente', 'em_analise', 'aceita', 'rejeitada'), d.criado_em DESC, d.idDenuncia DESC
";
$resultado = $conn->query($sqlLista);

$rotulosStatus = [
    'pendente' => 'Pendente',
    'em_analise' => 'Em análise',
    'aceita' => 'Aceita',
    'rejeitada' => 'Rejeitada',
];
$rotulosMotivo = [
    'spam' => 'Spam ou propaganda',
    'ofensa' => 'Ofensa, discurso de ódio ou assédio',
    'informacao_falsa' => 'Informação falsa ou enganosa',
    'assedio' => 'Assédio ou conteúdo impróprio',
    'outro' => 'Outro motivo',
];
$msgAtual = isset($_GET['msg']) ? (string) $_GET['msg'] : '';
$totalDenuncias = array_sum($resumo);
$nomeAdmin = $admin['nome'] ?? 'Administrador';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <link rel="stylesheet" href="../../assets/css/tokens.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moderação de Denúncias - Spark</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="denuncias.css">
</head>
<body>
    <header class="admin-header">
        <div>
            <span class="admin-eyebrow">Área restrita</span>
            <h1>Moderação de Denúncias</h1>
            <p class="admin-subtitulo">Olá, <?php echo htmlspecialchars($nomeAdmin, ENT_QUOTES, 'UTF-8'); ?>. Analise os relatos da comunidade e tome uma decisão.</p>
        </div>
        <a class="btn-voltar" href="../usuario/teladeusuario.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Minha conta</a>
    </header>

    <main class="admin-main">
        <?php if (isset($mensagens[$msgAtual])): ?>
            <p class="alerta sucesso" role="status"><?php echo htmlspecialchars($mensagens[$msgAtual], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <section class="resumo" aria-label="Resumo das denúncias">
            <div class="resumo-card"><span>Pendentes</span><strong><?php echo $resumo['pendente']; ?></strong></div>
            <div class="resumo-card"><span>Em análise</span><strong><?php echo $resumo['em_analise']; ?></strong></div>
            <div class="resumo-card"><span>Aceitas</span><strong><?php echo $resumo['aceita']; ?></strong></div>
            <div class="resumo-card"><span>Rejeitadas</span><strong><?php echo $resumo['rejeitada']; ?></strong></div>
            <div class="resumo-card total"><span>Total</span><strong><?php echo $totalDenuncias; ?></strong></div>
        </section>

        <?php if ($resultado && $resultado->num_rows > 0): ?>
            <section class="lista-denuncias" aria-label="Denúncias registradas">
                <?php while ($d = $resultado->fetch_assoc()):
                    $tipo = $d['tipoAvaliacao'];
                    $removida = $d['comentario'] === null && $d['autor_id'] === null && $d['nota'] === null;
                    $status = $d['status'];
                    $labelStatus = $rotulosStatus[$status] ?? $status;
                    $labelMotivo = $rotulosMotivo[$d['motivo']] ?? $d['motivo'];
                ?>
                <article class="denuncia-card status-<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>">
                    <header class="denuncia-topo">
                        <div class="denuncia-tags">
                            <span class="tag tipo"><?php echo $tipo === 'evento' ? 'Evento' : 'Parque'; ?></span>
                            <span class="tag status status-<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($labelStatus, ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="denuncia-id">#<?php echo (int) $d['idDenuncia']; ?></span>
                        </div>
                        <time class="denuncia-data" datetime="<?php echo htmlspecialchars((string) $d['criado_em'], ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo date('d/m/Y H:i', strtotime($d['criado_em'])); ?>
                        </time>
                    </header>

                    <div class="denuncia-corpo">
                        <div class="bloco">
                            <h2>Avaliação denunciada</h2>
                            <?php if ($removida): ?>
                                <p class="aviso-removida"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Esta avaliação já foi removida do banco.</p>
                            <?php else: ?>
                                <p class="alvo">
                                    <strong><?php echo $tipo === 'evento' ? 'Evento' : 'Parque'; ?>:</strong>
                                    <?php if ($tipo === 'evento' && !empty($d['alvo_id'])): ?>
                                        <a href="../evento/tela-evento.php?id=<?php echo (int) $d['alvo_id']; ?>"><?php echo htmlspecialchars((string) $d['alvo_nome'], ENT_QUOTES, 'UTF-8'); ?></a>
                                    <?php else: ?>
                                        <?php echo htmlspecialchars((string) $d['alvo_nome'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php endif; ?>
                                </p>
                                <p class="autor">
                                    <strong>Autor:</strong>
                                    <?php echo htmlspecialchars((string) $d['autor_nome'], ENT_QUOTES, 'UTF-8'); ?>
                                    (@<?php echo htmlspecialchars((string) $d['autor_username'], ENT_QUOTES, 'UTF-8'); ?>)
                                    &middot; Nota <?php echo (int) $d['nota']; ?>/5
                                </p>
                                <blockquote class="comentario"><?php echo nl2br(htmlspecialchars((string) $d['comentario'], ENT_QUOTES, 'UTF-8')); ?></blockquote>
                                <?php if (!empty($d['imagem_path'])): ?>
                                    <p class="imagem-link">
                                        <a href="<?php echo htmlspecialchars($url_base . $d['imagem_path'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">Ver imagem anexada</a>
                                    </p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <div class="bloco">
                            <h2>Denúncia</h2>
                            <p><strong>Motivo:</strong> <?php echo htmlspecialchars($labelMotivo, ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php if (!empty($d['detalhes'])): ?>
                                <p><strong>Detalhes:</strong> <?php echo nl2br(htmlspecialchars((string) $d['detalhes'], ENT_QUOTES, 'UTF-8')); ?></p>
                            <?php endif; ?>
                            <p><strong>Denunciante:</strong> <?php echo htmlspecialchars((string) $d['denunciante_nome'], ENT_QUOTES, 'UTF-8'); ?> (@<?php echo htmlspecialchars((string) $d['denunciante_username'], ENT_QUOTES, 'UTF-8'); ?>)</p>
                            <?php if (!empty($d['resolvido_em'])): ?>
                                <p class="resolvido-info">
                                    <strong>Resolvido em:</strong> <?php echo date('d/m/Y H:i', strtotime($d['resolvido_em'])); ?>
                                    <?php if (!empty($d['resolvido_por_nome'])): ?> por <?php echo htmlspecialchars((string) $d['resolvido_por_nome'], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <form class="acoes-form" method="POST" action="denuncias.php">
                        <?php echo spark_csrf_field(); ?>
                        <input type="hidden" name="idDenuncia" value="<?php echo (int) $d['idDenuncia']; ?>">
                        <button type="submit" name="acao" value="em_analise" class="btn-acao">Marcar em análise</button>
                        <button type="submit" name="acao" value="aceita" class="btn-acao aceitar">Aceitar denúncia</button>
                        <button type="submit" name="acao" value="rejeitada" class="btn-acao rejeitar">Rejeitar denúncia</button>
                        <?php if (!$removida): ?>
                            <button type="submit" name="acao" value="remover" class="btn-acao remover" onclick="return confirm('Remover definitivamente esta avaliação? Esta ação não pode ser desfeita.');">Remover avaliação</button>
                        <?php endif; ?>
                    </form>
                </article>
                <?php endwhile; ?>
            </section>
        <?php else: ?>
            <div class="vazio">
                <i class="fa-regular fa-flag" aria-hidden="true"></i>
                <h2>Nenhuma denúncia registrada</h2>
                <p>Quando alguém denunciar uma avaliação de evento ou parque, ela aparecerá aqui para análise.</p>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
<?php $conn->close(); ?>
