<?php
require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/conexao.php';

$url_base = BASE_URL;
$meuId = (int) $_SESSION['id_usuario'];
$perfilId = isset($_GET['id']) ? (int) $_GET['id'] : $meuId;

if ($perfilId <= 0) {
    die('Usuário não encontrado.');
}

$stmt = $conn->prepare('SELECT * FROM Usuario WHERE idUsuario = ? LIMIT 1');
$stmt->bind_param('i', $perfilId);
$stmt->execute();
$userResult = $stmt->get_result();

if ($userResult->num_rows === 0) {
    $stmt->close();
    $conn->close();
    die('Usuário não encontrado.');
}

$perfil = $userResult->fetch_assoc();
$stmt->close();

$avatarPadrao = $url_base . 'uploads/avatars/default_avatar.jpg';
$perfil['avatar'] = !empty($perfil['avatar_path'])
    ? $url_base . $perfil['avatar_path']
    : $avatarPadrao;
$anoCadastro = date('Y', strtotime($perfil['data_cadastro']));

$stmt = $conn->prepare('SELECT COUNT(*) AS total FROM Seguidores WHERE idSeguidor = ?');
$stmt->bind_param('i', $perfilId);
$stmt->execute();
$totalSeguindo = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare('SELECT COUNT(*) AS total FROM Seguidores WHERE idSeguido = ?');
$stmt->bind_param('i', $perfilId);
$stmt->execute();
$totalSeguidores = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$sigoEle = false;
if ($meuId !== $perfilId) {
    $stmt = $conn->prepare('SELECT 1 FROM Seguidores WHERE idSeguidor = ? AND idSeguido = ? LIMIT 1');
    $stmt->bind_param('ii', $meuId, $perfilId);
    $stmt->execute();
    $sigoEle = $stmt->get_result()->num_rows > 0;
    $stmt->close();
}

$eventosCriados = [];
$stmt = $conn->prepare('SELECT * FROM Evento WHERE idUsuario = ? ORDER BY dia ASC');
$stmt->bind_param('i', $perfilId);
$stmt->execute();
$resCriados = $stmt->get_result();
while ($e = $resCriados->fetch_assoc()) {
    $eventosCriados[] = $e;
}
$stmt->close();

$eventosParticipa = [];
$stmt = $conn->prepare(
    'SELECT e.* FROM Evento e JOIN Participantes p ON e.idEvento = p.idEvento WHERE p.idUsuario = ? ORDER BY e.dia ASC'
);
$stmt->bind_param('i', $perfilId);
$stmt->execute();
$resParticipa = $stmt->get_result();
while ($e = $resParticipa->fetch_assoc()) {
    $eventosParticipa[] = $e;
}
$stmt->close();

$conn->close();

function formatarDataEvento($data)
{
    return date('d/m', strtotime($data));
}

function escapar($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no"/>
  <title><?php echo escapar($perfil['nome']); ?> - Spark</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" referrerpolicy="no-referrer"/>
  <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body class="spark-app page-usuario">
  <header class="profile-header">
    <div class="header-top">
        <a class="back-btn" href="../perfil/perfil.php" aria-label="Voltar"><i class="fa-solid fa-arrow-left"></i></a>
    </div>
    <div class="avatar-container">
        <img src="<?php echo escapar($perfil['avatar']); ?>" alt="Avatar de <?php echo escapar($perfil['nome']); ?>" class="profile-avatar" data-fallback-src="<?php echo escapar($avatarPadrao); ?>">
    </div>
  </header>

  <main class="profile-content">
    <h2 class="profile-name"><?php echo escapar($perfil['nome']); ?></h2>
    <p class="profile-username">@<?php echo escapar($perfil['username']); ?></p>
    <p class="member-since"><i class="fa-regular fa-calendar"></i> Membro desde <?php echo escapar($anoCadastro); ?></p>

    <div class="stats-row">
        <div class="stat-item">
            <span class="stat-number" id="count-seguidores"><?php echo $totalSeguidores; ?></span>
            <span class="stat-label">Seguidores</span>
        </div>
        <div class="stat-item">
            <span class="stat-number"><?php echo $totalSeguindo; ?></span>
            <span class="stat-label">Seguindo</span>
        </div>
    </div>

    <div class="action-area">
        <?php if ($meuId === $perfilId): ?>
            <a class="btn-action btn-edit" href="../usuario/editar_perfil.php">Editar Perfil</a>
        <?php else: ?>
            <button id="btn-follow-profile"
                    type="button"
                    class="btn-action <?php echo $sigoEle ? 'btn-seguindo' : 'btn-seguir'; ?>"
                    data-perfil-id="<?php echo $perfilId; ?>">
                <?php echo $sigoEle ? 'Seguindo' : 'Seguir'; ?>
            </button>
        <?php endif; ?>
    </div>
    <hr class="divider">
    <div class="events-container">
        <div class="event-section">
            <h3 class="section-title title-created"><i class="fa-solid fa-crown"></i> Eventos que Organizo</h3>
            <?php if (count($eventosCriados) > 0): ?>
                <div class="cards-grid">
                    <?php foreach ($eventosCriados as $evt): ?>
                        <a class="event-card card-created" href="../evento/tela-evento.php?id=<?php echo (int) $evt['idEvento']; ?>">
                            <div class="card-date"><span class="day"><?php echo escapar(formatarDataEvento($evt['dia'])); ?></span></div>
                            <div class="card-info">
                                <h4><?php echo escapar($evt['nome']); ?></h4>
                                <span class="time"><i class="fa-regular fa-clock"></i> <?php echo escapar(substr($evt['horario_inicio'], 0, 5)); ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-msg">Nenhum evento criado.</p>
            <?php endif; ?>
        </div>
        <div class="event-section">
            <h3 class="section-title title-participating"><i class="fa-solid fa-ticket"></i> Eventos que Vou</h3>
            <?php if (count($eventosParticipa) > 0): ?>
                <div class="cards-grid">
                    <?php foreach ($eventosParticipa as $evt): ?>
                        <a class="event-card card-participating" href="../evento/tela-evento.php?id=<?php echo (int) $evt['idEvento']; ?>">
                            <div class="card-date"><span class="day"><?php echo escapar(formatarDataEvento($evt['dia'])); ?></span></div>
                            <div class="card-info">
                                <h4><?php echo escapar($evt['nome']); ?></h4>
                                <span class="time"><i class="fa-regular fa-clock"></i> <?php echo escapar(substr($evt['horario_inicio'], 0, 5)); ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-msg">Não está participando de eventos.</p>
            <?php endif; ?>
        </div>
    </div>
  </main>

  <nav class="bottombar">
        <a href="<?php echo $url_base; ?>telas/perfil/perfil.php" class="nav-btn" aria-label="Perfil e amigos">
            <i class="fa-solid fa-users"></i>
        </a>
        <a href="<?php echo $url_base; ?>telas/atividades/atividades.php" class="nav-btn" aria-label="Atividades">
            <i class="fa-solid fa-person-walking"></i>
        </a>
        <a href="<?php echo $url_base; ?>telas/principal/telaprincipal.php" class="nav-btn" aria-label="Início">
            <i class="fa-solid fa-house"></i>
        </a>
        <a href="<?php echo $url_base; ?>telas/mapa/index.php" class="nav-btn" aria-label="Mapa">
            <svg version="1.0" xmlns="http://www.w3.org/2000/svg" width="28px" height="28px" viewBox="0 0 512.000000 512.000000" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
                <g transform="translate(0.000000,512.000000) scale(0.100000,-0.100000)" fill="#333" stroke="none">
                    <path d="M3880 5114 c-253 -46 -368 -91 -527 -203 -320 -226 -515 -647 -464 -1002 50 -348 378 -896 903 -1510 135 -159 185 -185 274 -143 54 26 304 324 523 624 372 510 549 910 528 1190 -40 510 -395 920 -892 1025 -77 17 -294 28 -345 19z m221 -648 c94 -20 164 -59 236 -132 188 -187 187 -481 -1 -670 -189 -189 -483 -189 -672 0 -188 189 -189 483 -1 670 121 122 271 167 438 132z"/>
                    <path d="M836 3535 c-543 -218 -767 -312 -788 -332 -15 -15 -33 -44 -38 -64 -7 -24 -9 -566 -8 -1535 l3 -1499 24 -34 c26 -36 90 -70 133 -71 15 0 345 127 733 282 l705 282 0 1638 c0 901 -1 1638 -2 1638 -2 -1 -345 -138 -762 -305z"/>
                    <path d="M1920 2202 l0 -1638 640 -256 640 -256 0 1285 0 1284 -69 98 c-185 261 -346 534 -431 731 l-41 95 -337 134 c-185 74 -352 141 -369 148 l-33 13 0 -1638z"/>
                    <path d="M5076 3029 c-192 -313 -602 -845 -766 -993 -95 -86 -248 -129 -382 -108 -122 18 -201 65 -312 185 l-96 102 0 -1107 0 -1108 48 19 c26 10 370 148 764 306 791 316 770 305 783 397 3 24 4 567 3 1207 l-3 1164 -39 -64z"/>
                </g>
            </svg>
        </a>
        <a href="<?php echo $url_base; ?>telas/usuario/teladeusuario.php" class="nav-btn" aria-label="Minha conta">
            <i class="fa-solid fa-user"></i>
        </a>
    </nav>

  <script src="<?php echo $url_base; ?>assets/js/csrf.js"></script>
  <script src="usuario.js"></script>
</body>
</html>
