<?php
// Define o fuso horário para todas as funções de data e hora
date_default_timezone_set('America/Sao_Paulo');

// Inclui o guardião de sessão
require_once __DIR__ . '/../../auth/verificacao.php';
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { die("Erro: ID de evento inválido."); }
$idEvento = $_GET['id'];
$idUsuarioLogado = $_SESSION['id_usuario'];

// Conexão com o Banco de Dados
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/csrf.php';
$url_base = BASE_URL;

// Busca os detalhes do Evento
$stmt_evento = $conexao->prepare("SELECT e.*, p.nome AS nome_parque FROM Evento AS e JOIN Parque AS p ON e.idParque = p.idParque WHERE e.idEvento = ?");
$stmt_evento->bind_param("i", $idEvento);
$stmt_evento->execute();
$resultado_evento = $stmt_evento->get_result();
if ($resultado_evento->num_rows === 0) { die("Erro: Evento não encontrado."); }
$evento = $resultado_evento->fetch_assoc();
$idParqueDoEvento = $evento['idParque'];

// Verifica se o usuário logado é o dono do evento
$souDono = ($evento['idUsuario'] == $idUsuarioLogado);

// Busca os Participantes do evento
$stmt_participantes = $conexao->prepare("
    SELECT u.nome, u.username, u.avatar_path FROM Usuario AS u
    JOIN Participantes AS pa ON u.idUsuario = pa.idUsuario
    WHERE pa.idEvento = ? ORDER BY pa.dataInscricao ASC
");
$stmt_participantes->bind_param("i", $idEvento);
$stmt_participantes->execute();
$resultado_participantes = $stmt_participantes->get_result();

// Busca as Avaliações do Evento
$stmt_avaliacoes = $conexao->prepare("
    SELECT av.*, u.nome, u.username, u.avatar_path 
    FROM Avaliacao_evento AS av 
    JOIN Usuario AS u ON av.idUsuario = u.idUsuario 
    WHERE av.idEvento = ? 
    ORDER BY (av.idUsuario = ?) DESC, av.data_avaliacao DESC
");

$stmt_avaliacoes->bind_param("ii", $idEvento, $idUsuarioLogado);
$stmt_avaliacoes->execute();
$resultado_avaliacoes = $stmt_avaliacoes->get_result();

// Lógica para o botão dinâmico
$stmt_participacao = $conexao->prepare("SELECT status FROM Participantes WHERE idUsuario = ? AND idEvento = ?");
$stmt_participacao->bind_param("ii", $idUsuarioLogado, $idEvento);
$stmt_participacao->execute();
$participacao = $stmt_participacao->get_result()->fetch_assoc();
$status_participacao = $participacao['status'] ?? null;

// Lógica de Tempo
$data_inicio_ts = strtotime($evento['dia'] . ' ' . $evento['horario_inicio']);
$data_termino_ts = strtotime($evento['dia'] . ' ' . $evento['horario_termino']);
$agora_ts = time();
$evento_esta_acontecendo = ($agora_ts >= $data_inicio_ts && $agora_ts < $data_termino_ts);
$evento_ja_terminou = $agora_ts >= $data_termino_ts;

// Verifica se já avaliou
$stmt_check_avaliacao = $conexao->prepare("SELECT idAvaliacao FROM Avaliacao_evento WHERE idUsuario = ? AND idEvento = ?");
$stmt_check_avaliacao->bind_param("ii", $idUsuarioLogado, $idEvento);
$stmt_check_avaliacao->execute();
$ja_avaliou = $stmt_check_avaliacao->get_result()->num_rows > 0;

$data_inicio_evento_js = date('c', $data_inicio_ts);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <link rel="stylesheet" href="../../assets/css/tokens.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes: <?php echo htmlspecialchars($evento['nome']); ?></title>
    <link rel="stylesheet" href="tela-evento.css">
    <link rel="stylesheet" href="<?php echo $url_base; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .review-card { scroll-margin-top: 80px; }
    </style>
</head>
<body>
    <header class="topbar">
        <a href="javascript:history.go(-1)" class="back-button"><i class="fa-solid fa-chevron-left"></i></a>
        <h1>Detalhes do Evento</h1>
    </header>

    <main>
        <div class="event-container">
            <?php 
                $img_path = !empty($evento['imagem_path']) ? $url_base . htmlspecialchars($evento['imagem_path']) : $url_base . 'uploads/eventos/default_event.jpg';
            ?>
            <img src="<?php echo $img_path; ?>" 
                 alt="Imagem do Evento" 
                 class="event-image-header"
                 onerror="this.onerror=null;this.src='<?php echo $url_base; ?>uploads/eventos/default_event.jpg';">

            <div class="event-info">
                <h1 class="event-title"><?php echo htmlspecialchars($evento['nome']); ?></h1>
                <p class="event-park"><?php echo htmlspecialchars($evento['nome_parque']); ?></p>
                <ul class="event-details">
                    <li><i class="fa-solid fa-calendar"></i><div><strong>Data:</strong><span><?php echo date("d/m/Y", strtotime($evento['dia'])); ?></span></div></li>
                    <li><i class="fa-solid fa-clock"></i><div><strong>Horário de Início:</strong><span><?php echo date("H:i", strtotime($evento['horario_inicio'])); ?></span></div></li>
                    <li><i class="fa-regular fa-clock"></i><div><strong>Horário de Término:</strong><span><?php echo date("H:i", strtotime($evento['horario_termino'])); ?></span></div></li>
                </ul>
                <?php if (!empty($evento['descricao'])): ?>
                    <div class="event-description"><h2>Sobre o Evento</h2><p><?php echo nl2br(htmlspecialchars($evento['descricao'])); ?></p></div>
                <?php endif; ?>

                <div class="button-container">
                    <?php 
                    // --- LÓGICA REVISADA DE BOTÕES ---
                    
                    // 1. Se já avaliou (independente do status): Botão Desabilitado
                    if ($ja_avaliou): ?>
                        <button class="cta-button disabled" disabled>Evento Finalizado e Avaliado</button>
                    
                    <?php 
                    // 2. Se o evento está ATIVO: Botão Finalizar
                    elseif ($status_participacao === 'ativo'): ?>
                        <button class="cta-button participate" onclick="openEvaluationModal()">Finalizar Evento</button>
                    
                    <?php 
                    // 3. Se já participou OU (estava inscrito e acabou) E não avaliou ainda: Botão Avaliar
                    elseif ($status_participacao === 'participou' || ($status_participacao === 'inscrito' && $evento_ja_terminou)): ?>
                        <button class="cta-button participate" onclick="openEvaluationModal()">Avaliar Evento</button>
                    
                    <?php 
                    // 4. Se está acontecendo agora (Inscrito ou Dono): Botão Iniciar
                    elseif (($status_participacao === 'inscrito' || $souDono) && $evento_esta_acontecendo): ?>
                        <button id="btnIniciarEvento" class="cta-button participate" onclick="iniciarEvento(<?php echo $idEvento; ?>)">Iniciar Evento</button>
                    
                    <?php 
                    // 5. Aguardando início (Inscrito):
                    elseif ($status_participacao === 'inscrito'): ?>
                        <button id="btnIniciarEvento" class="cta-button" data-starttime-ms="<?php echo htmlspecialchars($data_inicio_ts * 1000); ?>" disabled>Carregando...</button>
                    
                    <?php 
                    // 6. Aguardando início (Dono):
                    elseif ($souDono): ?>
                         <button id="btnIniciarEvento" class="cta-button" data-starttime-ms="<?php echo htmlspecialchars($data_inicio_ts * 1000); ?>">Calculando tempo...</button>
                    
                    <?php 
                    // 7. Visitante: Confirmar Presença
                    else: ?>
                        <form action="confirmar_presenca.php" method="POST" style="margin:0;">
                            <?php echo spark_csrf_field(); ?>
                            <input type="hidden" name="idEvento" value="<?php echo $evento['idEvento']; ?>">
                            <button type="submit" class="cta-button">Confirmar Presença</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <section class="participants-section">
            <h2>Participantes (<?php echo $resultado_participantes->num_rows; ?>)</h2>
            <?php if ($resultado_participantes->num_rows > 0): ?>
                <div class="participants-list">
                    <?php while($participante = $resultado_participantes->fetch_assoc()): 
                        $avatar_participante = !empty($participante['avatar_path']) ? $participante['avatar_path'] : 'uploads/avatars/default_avatar.jpg';
                    ?>
                        <img src="<?php echo $url_base; ?><?php echo htmlspecialchars($avatar_participante); ?>" 
                             alt="Avatar de <?php echo htmlspecialchars($participante['nome']); ?>"
                             title="<?php echo htmlspecialchars($participante['nome']); ?> (@<?php echo htmlspecialchars($participante['username']); ?>)"
                             class="participant-avatar"
                             onerror="this.onerror=null;this.src='<?php echo $url_base; ?>uploads/avatars/default_avatar.jpg';">
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="no-participants">Seja o primeiro a confirmar presença!</p>
            <?php endif; ?>
        </section>

        <section class="reviews-section">
            <h2>Avaliações sobre o Evento</h2>
            <?php if ($resultado_avaliacoes && $resultado_avaliacoes->num_rows > 0): ?>
                <?php while($avaliacao = $resultado_avaliacoes->fetch_assoc()): 
                    $avatar_avaliacao = !empty($avaliacao['avatar_path']) ? $avaliacao['avatar_path'] : 'uploads/avatars/default_avatar.jpg';
                    $isMinhaAvaliacao = ($avaliacao['idUsuario'] == $idUsuarioLogado);
                ?>
                <div class="review-card" id="avaliacao-<?php echo $avaliacao['idAvaliacao']; ?>">
                    <img src="<?php echo $url_base; ?><?php echo htmlspecialchars($avatar_avaliacao); ?>" 
                         alt="avatar" 
                         class="avatar"
                         onerror="this.onerror=null;this.src='<?php echo $url_base; ?>uploads/avatars/default_avatar.jpg';">
                    
                    <div class="review-content">
                        <div class="review-header">
                            <h3>
                                <?php echo htmlspecialchars($avaliacao['nome']); ?>
                                <?php if($isMinhaAvaliacao) echo " <small>(Você)</small>"; ?>
                            </h3>
                            
                            <div class="review-menu-container">
                                <button type="button" class="menu-dots-btn" aria-label="Opções da avaliação" onclick="toggleReviewMenu(this, event)">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <div class="review-dropdown">
                                    <?php if ($isMinhaAvaliacao): ?>
                                        <a href="#" class="text-danger" onclick="excluirAvaliacao(<?php echo $avaliacao['idAvaliacao']; ?>); return false;">
                                            <i class="fa-solid fa-trash"></i> Excluir
                                        </a>
                                    <?php else: ?>
                                        <a href="#" class="text-warning" data-spark-denunciar data-tipo="evento" data-id="<?php echo (int) $avaliacao['idAvaliacao']; ?>" data-autor="<?php echo htmlspecialchars($avaliacao['nome'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <i class="fa-solid fa-flag"></i> Denunciar
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="stars">
                            <?php for ($i = 1; $i <= 5; $i++) { echo ($i <= $avaliacao['nota']) ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>'; } ?>
                        </div>
                        
                        <p><?php echo htmlspecialchars($avaliacao['comentario']); ?></p>
                        
                        <?php if (!empty($avaliacao['imagem_path'])): ?>
                            <img src="<?php echo $url_base; ?><?php echo htmlspecialchars($avaliacao['imagem_path']); ?>" alt="Imagem da avaliação">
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
        <button class="nav-btn" aria-label="Perfil e amigos" onclick="window.location.href='<?php echo $url_base; ?>telas/perfil/perfil.php'"><i class="fa-solid fa-users"></i><span></span></button>
        <button class="nav-btn active" aria-label="Atividades" aria-current="page"><i class="fa-solid fa-person-walking"></i><span></span></button>
        <button class="nav-btn" aria-label="Início" onclick="window.location.href='<?php echo $url_base; ?>telas/principal/telaprincipal.php'"><i class="fa-solid fa-house"></i><span></span></button>
        <button class="nav-btn" aria-label="Favoritos"><i class="fa-solid fa-star"></i><span></span></button>
        <button class="nav-btn" aria-label="Minha conta" onclick="window.location.href='<?php echo $url_base; ?>telas/usuario/teladeusuario.php'"><i class="fa-solid fa-user"></i><span></span></button>
    </nav>

    <div id="evaluation-modal" class="modal-overlay">
        <div class="modal-content">
            <button type="button" class="close-modal" aria-label="Fechar avaliação" onclick="closeEvaluationModal()">&times;</button>
            <h2>Avaliar Evento</h2>
            <p>Conte-nos como foi sua experiência no evento "<?php echo htmlspecialchars($evento['nome']); ?>"!</p>
            <form action="avaliar_evento.php" method="POST" enctype="multipart/form-data">
                <?php echo spark_csrf_field(); ?>
                <input type="hidden" name="idEvento" value="<?php echo $evento['idEvento']; ?>">
                <div class="star-rating">
                    <input type="radio" id="star5" name="nota" value="5" aria-label="5 estrelas" required/><label for="star5"></label>
                    <input type="radio" id="star4" name="nota" value="4" aria-label="4 estrelas"/><label for="star4"></label>
                    <input type="radio" id="star3" name="nota" value="3" aria-label="3 estrelas"/><label for="star3"></label>
                    <input type="radio" id="star2" name="nota" value="2" aria-label="2 estrelas"/><label for="star2"></label>
                    <input type="radio" id="star1" name="nota" value="1" aria-label="1 estrela"/><label for="star1"></label>
                </div>
                <textarea name="comentario" aria-label="Comentário da avaliação" placeholder="Escreva seu comentário (opcional)..."></textarea>
                <label for="imagemAvaliacao" class="file-upload-label"><i class="fa-solid fa-camera"></i> Adicionar Foto (Opcional)</label>
                <input type="file" id="imagemAvaliacao" name="imagemAvaliacao" accept="image/*" style="display:none;">
                <div id="image-preview-container"></div>
                <button type="submit" class="cta-button">Enviar Avaliação</button>
            </form>
        </div>
    </div>

    <script src="<?php echo $url_base; ?>assets/js/csrf.js"></script>
    <script src="<?php echo $url_base; ?>assets/js/denuncias.js"></script>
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
