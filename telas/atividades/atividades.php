<?php
date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/conexao.php';

$idUsuarioLogado = (int) $_SESSION['id_usuario'];
$url_base = BASE_URL;
$url_base_esc = htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8');
$agora_sql = date('Y-m-d H:i:s');

$sql_proximos = "
    SELECT e.idEvento, e.nome AS nome_evento, e.descricao, e.dia, e.horario_inicio, e.imagem_path,
           p.nome AS nome_parque, u.nome AS nome_usuario, u.username, u.avatar_path
    FROM Evento AS e
    JOIN Parque AS p ON e.idParque = p.idParque
    JOIN Usuario AS u ON e.idUsuario = u.idUsuario
    INNER JOIN Participantes AS pa ON e.idEvento = pa.idEvento
    WHERE pa.idUsuario = ?
      AND pa.status IN ('inscrito', 'ativo')
      AND u.status = 'ativo'
      AND STR_TO_DATE(CONCAT(e.dia, ' ', e.horario_inicio), '%Y-%m-%d %H:%i:%s') >= ?
    ORDER BY e.dia, e.horario_inicio
";
$stmt_proximos = $conexao->prepare($sql_proximos);
$stmt_proximos->bind_param('is', $idUsuarioLogado, $agora_sql);
$stmt_proximos->execute();
$resultado_proximos = $stmt_proximos->get_result();

$sql_meus_eventos = "
    SELECT e.idEvento, e.nome AS nome_evento, e.descricao, e.dia, e.horario_inicio, e.imagem_path,
           p.nome AS nome_parque, u.nome AS nome_usuario, u.username, u.avatar_path
    FROM Evento AS e
    JOIN Parque AS p ON e.idParque = p.idParque
    JOIN Usuario AS u ON e.idUsuario = u.idUsuario
    WHERE e.idUsuario = ?
      AND STR_TO_DATE(CONCAT(e.dia, ' ', e.horario_termino), '%Y-%m-%d %H:%i:%s') >= ?
    ORDER BY e.dia, e.horario_inicio
";
$stmt_meus_eventos = $conexao->prepare($sql_meus_eventos);
$stmt_meus_eventos->bind_param('is', $idUsuarioLogado, $agora_sql);
$stmt_meus_eventos->execute();
$resultado_meus_eventos = $stmt_meus_eventos->get_result();

$sql_historico = "
    SELECT e.idEvento, e.nome AS nome_evento, e.descricao, e.dia, e.horario_inicio, e.imagem_path,
           p.nome AS nome_parque, u.nome AS nome_usuario, u.username, u.avatar_path
    FROM Evento AS e
    JOIN Parque AS p ON e.idParque = p.idParque
    JOIN Usuario AS u ON e.idUsuario = u.idUsuario
    JOIN Participantes AS pa ON e.idEvento = pa.idEvento
    WHERE pa.idUsuario = ?
      AND (pa.status = 'participou' OR STR_TO_DATE(CONCAT(e.dia, ' ', e.horario_termino), '%Y-%m-%d %H:%i:%s') < ?)
    ORDER BY e.dia DESC, e.horario_inicio DESC
";
$stmt_historico = $conexao->prepare($sql_historico);
$stmt_historico->bind_param('is', $idUsuarioLogado, $agora_sql);
$stmt_historico->execute();
$resultado_historico = $stmt_historico->get_result();

function spark_renderizar_card_atividade(array $evento, $url_base, $mostrar_ano = false, $is_owner = false)
{
    $avatar_padrao = $url_base . 'uploads/avatars/default_avatar.jpg';
    $evento_padrao = $url_base . 'uploads/eventos/default_event.jpg';
    $raiz_publica = $_SERVER['DOCUMENT_ROOT'] . $url_base;

    $avatar = !empty($evento['avatar_path']) && is_file($raiz_publica . ltrim((string) $evento['avatar_path'], '/'))
        ? $url_base . ltrim((string) $evento['avatar_path'], '/')
        : $avatar_padrao;
    $imagem = !empty($evento['imagem_path']) && is_file($raiz_publica . ltrim((string) $evento['imagem_path'], '/'))
        ? $url_base . ltrim((string) $evento['imagem_path'], '/')
        : $evento_padrao;

    $data_formatada = date($mostrar_ano ? 'd/m/Y' : 'd/m', strtotime($evento['dia']));
    $hora_formatada = date('H:i', strtotime($evento['horario_inicio']));
    $texto_busca = strtolower($evento['nome_evento'] . ' ' . $evento['nome_parque'] . ' ' . $evento['descricao']);
    $nome_usuario = htmlspecialchars((string) $evento['nome_usuario'], ENT_QUOTES, 'UTF-8');
    $username = htmlspecialchars((string) $evento['username'], ENT_QUOTES, 'UTF-8');
    $nome_evento = htmlspecialchars((string) $evento['nome_evento'], ENT_QUOTES, 'UTF-8');
    $nome_parque = htmlspecialchars((string) $evento['nome_parque'], ENT_QUOTES, 'UTF-8');
    $descricao = nl2br(htmlspecialchars((string) $evento['descricao'], ENT_QUOTES, 'UTF-8'));
    $id_evento = (int) $evento['idEvento'];
    ?>
    <div class="card-container">
        <a href="<?php echo htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8'); ?>telas/evento/tela-evento.php?id=<?php echo $id_evento; ?>"
           class="post-link"
           data-search="<?php echo htmlspecialchars($texto_busca, ENT_QUOTES, 'UTF-8'); ?>">
            <section class="post">
                <div class="post-header">
                    <img src="<?php echo htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8'); ?>"
                         class="avatar" alt="Avatar de <?php echo $nome_usuario; ?>">
                    <div class="user-info">
                        <h3><?php echo $nome_usuario; ?></h3>
                        <p>@<?php echo $username; ?></p>
                    </div>
                </div>
                <img src="<?php echo htmlspecialchars($imagem, ENT_QUOTES, 'UTF-8'); ?>"
                     class="post-img" alt="Imagem do evento <?php echo $nome_evento; ?>">
                <div class="post-body">
                    <div class="post-row-title">
                        <h4 class="event-title"><?php echo $nome_evento; ?></h4>
                        <div class="activity-date">
                            <i class="far fa-calendar-alt"></i> <?php echo $data_formatada; ?>, <?php echo $hora_formatada; ?>
                        </div>
                    </div>
                    <p class="local"><?php echo $nome_parque; ?></p>
                    <p class="description"><?php echo $descricao; ?></p>
                </div>
            </section>
        </a>

        <?php if ($is_owner): ?>
            <button type="button" class="card-menu-btn" aria-label="Opções do evento" data-card-menu>
                <i class="fas fa-ellipsis-v"></i>
            </button>
            <div class="card-menu-dropdown">
                <a href="#" class="card-menu-item delete" data-delete-event="<?php echo $id_evento; ?>">
                    <i class="fas fa-trash"></i> Excluir
                </a>
            </div>
        <?php endif; ?>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atividades - Spark</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body class="spark-app page-atividades" data-base-url="<?php echo $url_base_esc; ?>">

    <?php
    $mensagem_sucesso = $_SESSION['mensagem_sucesso'] ?? null;
    $mensagem_erro = $_SESSION['mensagem_erro'] ?? null;

    if ($mensagem_sucesso) {
        echo '<div class="alert-message success">' . htmlspecialchars($mensagem_sucesso, ENT_QUOTES, 'UTF-8') . '</div>';
        unset($_SESSION['mensagem_sucesso']);
    }
    if ($mensagem_erro) {
        echo '<div class="alert-message error">' . htmlspecialchars($mensagem_erro, ENT_QUOTES, 'UTF-8') . '</div>';
        unset($_SESSION['mensagem_erro']);
    }
    ?>

    <header class="activity-header">
        <div class="header-content-wrapper">
            <div class="header-top-row">
                <div class="search-pill">
                    <input type="text" id="eventSearch" class="search-input-pill" placeholder="Atividades" autocomplete="off" aria-label="Buscar atividades">
                    <i class="fas fa-search search-icon-pill"></i>
                </div>
            </div>
            <div class="tabs-container" id="tabs-nav">
                <button type="button" class="tab-button active" data-tab="proximos" data-label="Próximos Eventos">Próximos<br>Eventos</button>
                <button type="button" class="tab-button" data-tab="meus-eventos" data-label="Meus Eventos">Meus<br>Eventos</button>
                <button type="button" class="tab-button" data-tab="historico" data-label="Histórico">Histórico</button>
                <div class="active-tab-indicator"></div>
            </div>
        </div>
    </header>

    <main class="app-content">
        <div id="global-no-results" class="no-results-box">
            <h4>Ops! Nada encontrado.</h4>
            <p id="no-results-text"></p>
        </div>

        <div id="proximos" class="tab-content active">
            <?php if ($resultado_proximos && $resultado_proximos->num_rows > 0): ?>
                <?php while ($e = $resultado_proximos->fetch_assoc()): ?>
                    <?php spark_renderizar_card_atividade($e, $url_base); ?>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="empty-message">Nenhuma inscrição futura.</p>
            <?php endif; ?>
        </div>

        <div id="meus-eventos" class="tab-content">
            <?php if ($resultado_meus_eventos && $resultado_meus_eventos->num_rows > 0): ?>
                <?php while ($e = $resultado_meus_eventos->fetch_assoc()): ?>
                    <?php spark_renderizar_card_atividade($e, $url_base, false, true); ?>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="empty-message">Nenhum evento criado.</p>
            <?php endif; ?>

            <a href="<?php echo $url_base_esc; ?>telas/criar-evento/criar_evento.html" class="fab" aria-label="Criar evento">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" aria-hidden="true">
                    <path fill="rgb(255,255,255)" d="M352 128C352 110.3 337.7 96 320 96C302.3 96 288 110.3 288 128L288 288L128 288C110.3 288 96 302.3 96 320C96 337.7 110.3 352 128 352L288 352L288 512C288 529.7 302.3 544 320 544C337.7 544 352 529.7 352 512L352 352L512 352C529.7 352 544 337.7 544 320C544 302.3 529.7 288 512 288L352 288L352 128z"/>
                </svg>
            </a>
        </div>

        <div id="historico" class="tab-content">
            <?php if ($resultado_historico && $resultado_historico->num_rows > 0): ?>
                <?php while ($e = $resultado_historico->fetch_assoc()): ?>
                    <?php spark_renderizar_card_atividade($e, $url_base, true); ?>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="empty-message">Histórico vazio.</p>
            <?php endif; ?>
        </div>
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
        <a href="<?php echo $url_base_esc; ?>telas/mapa/index.php" class="nav-btn" aria-label="Mapa">
            <svg version="1.0" xmlns="http://www.w3.org/2000/svg" width="28px" height="28px" viewBox="0 0 512.000000 512.000000" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
                <g transform="translate(0.000000,512.000000) scale(0.100000,-0.100000)" fill="#333" stroke="none">
                    <path d="M3880 5114 c-253 -46 -368 -91 -527 -203 -320 -226 -515 -647 -464 -1002 50 -348 378 -896 903 -1510 135 -159 185 -185 274 -143 54 26 304 324 523 624 372 510 549 910 528 1190 -40 510 -395 920 -892 1025 -77 17 -294 28 -345 19z m221 -648 c94 -20 164 -59 236 -132 188 -187 187 -481 -1 -670 -189 -189 -483 -189 -672 0 -188 189 -189 483 -1 670 121 122 271 167 438 132z"/>
                    <path d="M836 3535 c-543 -218 -767 -312 -788 -332 -15 -15 -33 -44 -38 -64 -7 -24 -9 -566 -8 -1535 l3 -1499 24 -34 c26 -36 90 -70 133 -71 15 0 345 127 733 282 l705 282 0 1638 c0 901 -1 1638 -2 1638 -2 -1 -345 -138 -762 -305z"/>
                    <path d="M1920 2202 l0 -1638 640 -256 640 -256 0 1285 0 1284 -69 98 c-185 261 -346 534 -431 731 l-41 95 -337 134 c-185 74 -352 141 -369 148 l-33 13 0 -1638z"/>
                    <path d="M5076 3029 c-192 -313 -602 -845 -766 -993 -95 -86 -248 -129 -382 -108 -122 18 -201 65 -312 185 l-96 102 0 -1107 0 -1108 48 19 c26 10 370 148 764 306 791 316 770 305 783 397 3 24 4 567 3 1207 l-3 1164 -39 -64z"/>
                </g>
            </svg>
        </a>
        <a href="<?php echo $url_base_esc; ?>telas/usuario/teladeusuario.php" class="nav-btn" aria-label="Minha conta">
            <i class="fa-solid fa-user"></i>
        </a>
    </nav>

    <script src="<?php echo $url_base_esc; ?>assets/js/csrf.js"></script>
    <script src="atividades.js"></script>
</body>
</html>
<?php
$stmt_historico->close();
$stmt_meus_eventos->close();
$stmt_proximos->close();
$conexao->close();
?>
