<?php
date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/csrf.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    die('ID de evento inválido.');
}

$idEvento = (int) $_GET['id'];
$idUsuarioLogado = (int) $_SESSION['id_usuario'];
$url_base = BASE_URL;
$url_base_esc = htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8');

$stmt_evento = $conexao->prepare(
    'SELECT e.*, p.nome AS nome_parque FROM Evento AS e JOIN Parque AS p ON e.idParque = p.idParque WHERE e.idEvento = ?'
);
$stmt_evento->bind_param('i', $idEvento);
$stmt_evento->execute();
$resultado_evento = $stmt_evento->get_result();

if ($resultado_evento->num_rows === 0) {
    http_response_code(404);
    die('Evento não encontrado.');
}

$evento = $resultado_evento->fetch_assoc();
$souDono = ((int) $evento['idUsuario'] === $idUsuarioLogado);

$stmt_participantes = $conexao->prepare("
    SELECT u.nome, u.username, u.avatar_path
    FROM Usuario AS u
    JOIN Participantes AS pa ON u.idUsuario = pa.idUsuario
    WHERE pa.idEvento = ?
    ORDER BY pa.dataInscricao ASC
");
$stmt_participantes->bind_param('i', $idEvento);
$stmt_participantes->execute();
$resultado_participantes = $stmt_participantes->get_result();

$stmt_avaliacoes = $conexao->prepare("
    SELECT av.*, u.nome, u.username, u.avatar_path
    FROM Avaliacao_evento AS av
    JOIN Usuario AS u ON av.idUsuario = u.idUsuario
    WHERE av.idEvento = ?
    ORDER BY (av.idUsuario = ?) DESC, av.data_avaliacao DESC
");
$stmt_avaliacoes->bind_param('ii', $idEvento, $idUsuarioLogado);
$stmt_avaliacoes->execute();
$resultado_avaliacoes = $stmt_avaliacoes->get_result();

$stmt_participacao = $conexao->prepare('SELECT status FROM Participantes WHERE idUsuario = ? AND idEvento = ?');
$stmt_participacao->bind_param('ii', $idUsuarioLogado, $idEvento);
$stmt_participacao->execute();
$participacao = $stmt_participacao->get_result()->fetch_assoc();
$status_participacao = $participacao['status'] ?? null;

$data_inicio_ts = strtotime($evento['dia'] . ' ' . $evento['horario_inicio']);
$data_termino_ts = strtotime($evento['dia'] . ' ' . $evento['horario_termino']);
$agora_ts = time();
$evento_esta_acontecendo = ($agora_ts >= $data_inicio_ts && $agora_ts < $data_termino_ts);
$evento_ja_terminou = $agora_ts >= $data_termino_ts;

$stmt_check_avaliacao = $conexao->prepare('SELECT idAvaliacao FROM Avaliacao_evento WHERE idUsuario = ? AND idEvento = ?');
$stmt_check_avaliacao->bind_param('ii', $idUsuarioLogado, $idEvento);
$stmt_check_avaliacao->execute();
$ja_avaliou = $stmt_check_avaliacao->get_result()->num_rows > 0;

$imagem_padrao_evento = $url_base . 'uploads/eventos/default_event.jpg';
$avatar_padrao = $url_base . 'uploads/avatars/default_avatar.jpg';
$imagem_evento = !empty($evento['imagem_path'])
    ? $url_base . ltrim((string) $evento['imagem_path'], '/')
    : $imagem_padrao_evento;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes: <?php echo htmlspecialchars($evento['nome'], ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body class="spark-app page-evento">
    <header class="topbar">
        <button type="button" class="back-button" data-action="back" aria-label="Voltar">
            <i class="fa-solid fa-chevron-left"></i>
        </button>
        <h1>Detalhes do Evento</h1>
    </header>

    <main>
        <div class="event-container">
            <img src="<?php echo htmlspecialchars($imagem_evento, ENT_QUOTES, 'UTF-8'); ?>"
                 alt="Imagem do Evento"
                 class="event-image-header"
                 data-fallback-src="<?php echo htmlspecialchars($imagem_padrao_evento, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="event-info">
                <h1 class="event-title"><?php echo htmlspecialchars($evento['nome'], ENT_QUOTES, 'UTF-8'); ?></h1>
                <p class="event-park"><?php echo htmlspecialchars($evento['nome_parque'], ENT_QUOTES, 'UTF-8'); ?></p>
                <ul class="event-details">
                    <li><i class="fa-solid fa-calendar"></i><div><strong>Data:</strong><span><?php echo date('d/m/Y', strtotime($evento['dia'])); ?></span></div></li>
                    <li><i class="fa-solid fa-clock"></i><div><strong>Horário de Início:</strong><span><?php echo date('H:i', strtotime($evento['horario_inicio'])); ?></span></div></li>
                    <li><i class="fa-regular fa-clock"></i><div><strong>Horário de Término:</strong><span><?php echo date('H:i', strtotime($evento['horario_termino'])); ?></span></div></li>
                </ul>
                <?php if (!empty($evento['descricao'])): ?>
                    <div class="event-description">
                        <h2>Sobre o Evento</h2>
                        <p><?php echo nl2br(htmlspecialchars($evento['descricao'], ENT_QUOTES, 'UTF-8')); ?></p>
                    </div>
                <?php endif; ?>

                <div class="button-container">
                    <?php if ($ja_avaliou): ?>
                        <button class="cta-button disabled" disabled>Evento Finalizado e Avaliado</button>
                    <?php elseif ($status_participacao === 'ativo'): ?>
                        <button type="button" class="cta-button participate" data-open-evaluation-modal>Finalizar Evento</button>
                    <?php elseif ($status_participacao === 'participou' || ($status_participacao === 'inscrito' && $evento_ja_terminou)): ?>
                        <button type="button" class="cta-button participate" data-open-evaluation-modal>Avaliar Evento</button>
                    <?php elseif (($status_participacao === 'inscrito' || $souDono) && $evento_esta_acontecendo): ?>
                        <button type="button" id="btnIniciarEvento" class="cta-button participate" data-start-event-id="<?php echo $idEvento; ?>">Iniciar Evento</button>
                    <?php elseif ($status_participacao === 'inscrito'): ?>
                        <button type="button" id="btnIniciarEvento" class="cta-button" data-starttime-ms="<?php echo (int) ($data_inicio_ts * 1000); ?>" disabled>Carregando...</button>
                    <?php elseif ($souDono): ?>
                        <button type="button" id="btnIniciarEvento" class="cta-button" data-starttime-ms="<?php echo (int) ($data_inicio_ts * 1000); ?>">Calculando tempo...</button>
                    <?php else: ?>
                        <form action="confirmar_presenca.php" method="POST" class="confirmar-presenca-form">
                            <?php echo spark_csrf_field(); ?>
                            <input type="hidden" name="idEvento" value="<?php echo $idEvento; ?>">
                            <button type="submit" class="cta-button">Confirmar Presença</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <section class="participants-section">
            <h2>Participantes (<?php echo (int) $resultado_participantes->num_rows; ?>)</h2>
            <?php if ($resultado_participantes->num_rows > 0): ?>
                <div class="participants-list">
                    <?php while ($participante = $resultado_participantes->fetch_assoc()): ?>
                        <?php
                        $avatar_participante = !empty($participante['avatar_path'])
                            ? $url_base . ltrim((string) $participante['avatar_path'], '/')
                            : $avatar_padrao;
                        ?>
                        <img src="<?php echo htmlspecialchars($avatar_participante, ENT_QUOTES, 'UTF-8'); ?>"
                             alt="Avatar de <?php echo htmlspecialchars($participante['nome'], ENT_QUOTES, 'UTF-8'); ?>"
                             title="<?php echo htmlspecialchars($participante['nome'] . ' (@' . $participante['username'] . ')', ENT_QUOTES, 'UTF-8'); ?>"
                             class="participant-avatar"
                             data-fallback-src="<?php echo htmlspecialchars($avatar_padrao, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="no-participants">Seja o primeiro a confirmar presença!</p>
            <?php endif; ?>
        </section>

        <section class="reviews-section">
            <h2>Avaliações sobre o Evento</h2>
            <?php if ($resultado_avaliacoes && $resultado_avaliacoes->num_rows > 0): ?>
                <?php while ($avaliacao = $resultado_avaliacoes->fetch_assoc()): ?>
                    <?php
                    $avatar_avaliacao = !empty($avaliacao['avatar_path'])
                        ? $url_base . ltrim((string) $avaliacao['avatar_path'], '/')
                        : $avatar_padrao;
                    $isMinhaAvaliacao = ((int) $avaliacao['idUsuario'] === $idUsuarioLogado);
                    $idAvaliacao = (int) $avaliacao['idAvaliacao'];
                    ?>
                    <div class="review-card" id="avaliacao-<?php echo $idAvaliacao; ?>">
                        <img src="<?php echo htmlspecialchars($avatar_avaliacao, ENT_QUOTES, 'UTF-8'); ?>"
                             alt="Avatar de <?php echo htmlspecialchars($avaliacao['nome'], ENT_QUOTES, 'UTF-8'); ?>"
                             class="avatar"
                             data-fallback-src="<?php echo htmlspecialchars($avatar_padrao, ENT_QUOTES, 'UTF-8'); ?>">

                        <div class="review-content">
                            <div class="review-header">
                                <h3>
                                    <?php echo htmlspecialchars($avaliacao['nome'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if ($isMinhaAvaliacao): ?> <small>(Você)</small><?php endif; ?>
                                </h3>

                                <div class="review-menu-container">
                                    <button type="button" class="menu-dots-btn" aria-label="Opções da avaliação" aria-haspopup="true">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <div class="review-dropdown">
                                        <?php if ($isMinhaAvaliacao): ?>
                                            <a href="#" class="text-danger" data-delete-review="<?php echo $idAvaliacao; ?>">
                                                <i class="fa-solid fa-trash"></i> Excluir
                                            </a>
                                        <?php else: ?>
                                            <a href="#" class="text-warning" data-spark-denunciar data-tipo="evento" data-id="<?php echo $idAvaliacao; ?>" data-autor="<?php echo htmlspecialchars($avaliacao['nome'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <i class="fa-solid fa-flag"></i> Denunciar
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="<?php echo $i <= (int) $avaliacao['nota'] ? 'fa-solid' : 'fa-regular'; ?> fa-star"></i>
                                <?php endfor; ?>
                            </div>

                            <p><?php echo nl2br(htmlspecialchars($avaliacao['comentario'], ENT_QUOTES, 'UTF-8')); ?></p>

                            <?php if (!empty($avaliacao['imagem_path'])): ?>
                                <img src="<?php echo $url_base_esc . htmlspecialchars(ltrim((string) $avaliacao['imagem_path'], '/'), ENT_QUOTES, 'UTF-8'); ?>" alt="Imagem da avaliação">
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="no-reviews">Este evento ainda não possui avaliações.</p>
            <?php endif; ?>
        </section>
    </main>

    <nav class="bottombar">
        <a href="<?php echo $url_base_esc; ?>telas/perfil/perfil.php" class="nav-btn" aria-label="Perfil e amigos">
            <i class="fa-solid fa-users"></i>
        </a>
        <a href="<?php echo $url_base_esc; ?>telas/atividades/atividades.php" class="nav-btn active" aria-label="Atividades" aria-current="page">
            <i class="fa-solid fa-person-walking"></i>
        </a>
        <a href="<?php echo $url_base_esc; ?>telas/principal/telaprincipal.php" class="nav-btn" aria-label="Início">
            <i class="fa-solid fa-house"></i>
        </a>
        <a href="<?php echo $url_base_esc; ?>telas/favoritos/index.php" class="nav-btn" aria-label="Favoritos">
            <i class="fa-solid fa-star"></i>
        </a>
        <a href="<?php echo $url_base_esc; ?>telas/usuario/teladeusuario.php" class="nav-btn" aria-label="Minha conta">
            <i class="fa-solid fa-user"></i>
        </a>
    </nav>

    <div id="evaluation-modal" class="modal-overlay">
        <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="evaluation-modal-title">
            <button type="button" class="close-modal" aria-label="Fechar avaliação" data-close-evaluation-modal>&times;</button>
            <h2 id="evaluation-modal-title">Avaliar Evento</h2>
            <p>Conte-nos como foi sua experiência no evento "<?php echo htmlspecialchars($evento['nome'], ENT_QUOTES, 'UTF-8'); ?>"!</p>
            <form action="avaliar_evento.php" method="POST" enctype="multipart/form-data">
                <?php echo spark_csrf_field(); ?>
                <input type="hidden" name="idEvento" value="<?php echo $idEvento; ?>">
                <div class="star-rating">
                    <input type="radio" id="star5" name="nota" value="5" aria-label="5 estrelas" required/><label for="star5"></label>
                    <input type="radio" id="star4" name="nota" value="4" aria-label="4 estrelas"/><label for="star4"></label>
                    <input type="radio" id="star3" name="nota" value="3" aria-label="3 estrelas"/><label for="star3"></label>
                    <input type="radio" id="star2" name="nota" value="2" aria-label="2 estrelas"/><label for="star2"></label>
                    <input type="radio" id="star1" name="nota" value="1" aria-label="1 estrela"/><label for="star1"></label>
                </div>
                <textarea name="comentario" aria-label="Comentário da avaliação" placeholder="Escreva seu comentário (opcional)..."></textarea>
                <label for="imagemAvaliacao" class="file-upload-label"><i class="fa-solid fa-camera"></i> Adicionar Foto (Opcional)</label>
                <input type="file" id="imagemAvaliacao" name="imagemAvaliacao" accept="image/*">
                <div id="image-preview-container"></div>
                <button type="submit" class="cta-button">Enviar Avaliação</button>
            </form>
        </div>
    </div>

    <script src="<?php echo $url_base_esc; ?>assets/js/csrf.js"></script>
    <script src="<?php echo $url_base_esc; ?>assets/js/denuncias.js"></script>
    <script src="tela-evento.js"></script>
</body>
</html>
<?php
$stmt_evento->close();
$stmt_participantes->close();
$stmt_avaliacoes->close();
$stmt_participacao->close();
$stmt_check_avaliacao->close();
$conexao->close();
?>
