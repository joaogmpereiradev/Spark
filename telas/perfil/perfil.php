<?php
require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/conexao.php';

$meuId = (int) $_SESSION['id_usuario'];
$url_base = BASE_URL;
$url_base_esc = htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8');
$raiz_publica = $_SERVER['DOCUMENT_ROOT'] . $url_base;

function spark_resolver_avatar_perfil($caminho, $url_base, $raiz_publica)
{
    $padrao = $url_base . 'uploads/avatars/default_avatar.jpg';
    if (empty($caminho)) {
        return $padrao;
    }
    $relativo = ltrim((string) $caminho, '/');
    return is_file($raiz_publica . $relativo) ? $url_base . $relativo : $padrao;
}

$listaSeguindo = [];
$stmt = $conexao->prepare("
    SELECT u.idUsuario, u.nome, u.username, u.avatar_path
    FROM Usuario AS u
    JOIN Seguidores AS s ON u.idUsuario = s.idSeguido
    WHERE s.idSeguidor = ?
    ORDER BY u.nome ASC
");
$stmt->bind_param('i', $meuId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $row['idUsuario'] = (int) $row['idUsuario'];
    $row['avatar'] = spark_resolver_avatar_perfil($row['avatar_path'], $url_base, $raiz_publica);
    $row['status_seguir'] = 'seguindo';
    $listaSeguindo[] = $row;
}
$stmt->close();

$listaSeguidores = [];
$stmt = $conexao->prepare("
    SELECT u.idUsuario, u.nome, u.username, u.avatar_path,
           (SELECT COUNT(*) FROM Seguidores AS s2
            WHERE s2.idSeguidor = ? AND s2.idSeguido = u.idUsuario) AS sigo_de_volta
    FROM Usuario AS u
    JOIN Seguidores AS s ON u.idUsuario = s.idSeguidor
    WHERE s.idSeguido = ?
    ORDER BY u.nome ASC
");
$stmt->bind_param('ii', $meuId, $meuId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $row['idUsuario'] = (int) $row['idUsuario'];
    $row['avatar'] = spark_resolver_avatar_perfil($row['avatar_path'], $url_base, $raiz_publica);
    $row['status_seguir'] = ((int) $row['sigo_de_volta'] > 0) ? 'seguindo' : 'nao_seguindo';
    unset($row['sigo_de_volta']);
    $listaSeguidores[] = $row;
}
$stmt->close();

$listaEventosAmigos = [];
$stmt = $conexao->prepare("
    SELECT e.idEvento, e.nome, e.descricao, e.dia, e.horario_inicio, e.imagem_path,
           u.nome AS nome_criador, u.username AS username_criador, u.avatar_path AS avatar_criador,
           p.nome AS nome_parque
    FROM Evento AS e
    JOIN Usuario AS u ON e.idUsuario = u.idUsuario
    JOIN Seguidores AS s ON u.idUsuario = s.idSeguido
    LEFT JOIN Parque AS p ON e.idParque = p.idParque
    WHERE s.idSeguidor = ?
    ORDER BY e.dia ASC
");
$stmt->bind_param('i', $meuId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $row['idEvento'] = (int) $row['idEvento'];
    $row['avatar_criador_url'] = spark_resolver_avatar_perfil($row['avatar_criador'], $url_base, $raiz_publica);
    $evento_padrao = $url_base . 'uploads/eventos/default_event.jpg';
    if (!empty($row['imagem_path'])) {
        $relativo = ltrim((string) $row['imagem_path'], '/');
        $row['imagem_evento_url'] = is_file($raiz_publica . $relativo) ? $url_base . $relativo : $evento_padrao;
    } else {
        $row['imagem_evento_url'] = $evento_padrao;
    }
    $row['avatar_padrao_url'] = $url_base . 'uploads/avatars/default_avatar.jpg';
    $row['evento_padrao_url'] = $evento_padrao;
    $listaEventosAmigos[] = $row;
}
$stmt->close();
$conexao->close();

function spark_atributo_json($valores)
{
    return htmlspecialchars(
        json_encode($valores, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Spark - Rede</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body class="spark-app page-perfil"
      data-base-url="<?php echo $url_base_esc; ?>"
      data-user-id="<?php echo $meuId; ?>">

    <header class="app-header">
        <a href="<?php echo $url_base_esc; ?>telas/principal/telaprincipal.php" class="back-btn" aria-label="Voltar">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <h1><?php echo htmlspecialchars((string) ($_SESSION['username'] ?? 'Amigos'), ENT_QUOTES, 'UTF-8'); ?></h1>
        <div class="header-spacer"></div>
    </header>

    <div class="tabs-container">
        <button type="button" id="tab-seguindo" class="tab-btn active" data-tab="seguindo">
            Seguindo <br><span class="tab-count">(<?php echo count($listaSeguindo); ?>)</span>
        </button>
        <button type="button" id="tab-seguidores" class="tab-btn" data-tab="seguidores">
            Seguidores <br><span class="tab-count">(<?php echo count($listaSeguidores); ?>)</span>
        </button>
        <button type="button" id="tab-eventos" class="tab-btn" data-tab="eventos">
            Eventos de Amigos <br><span class="tab-count">(<?php echo count($listaEventosAmigos); ?>)</span>
        </button>
    </div>

    <section class="search-section" id="search-section">
        <div class="search-container">
            <input type="text" id="searchInput" class="search-input" placeholder="Pesquisar pessoas..." aria-label="Pesquisar pessoas">
            <i class="fa-solid fa-magnifying-glass search-icon"></i>
        </div>
    </section>

    <main class="friend-list-container" id="friends-list"
          data-seguindo="<?php echo spark_atributo_json($listaSeguindo); ?>"
          data-seguidores="<?php echo spark_atributo_json($listaSeguidores); ?>"
          data-eventos="<?php echo spark_atributo_json($listaEventosAmigos); ?>"
          data-avatar-padrao="<?php echo $url_base_esc; ?>uploads/avatars/default_avatar.jpg">
    </main>

    <nav class="bottombar">
        <a href="<?php echo $url_base_esc; ?>telas/perfil/perfil.php" class="nav-btn active" aria-label="Perfil e amigos" aria-current="page">
            <i class="fa-solid fa-users"></i>
        </a>
        <a href="<?php echo $url_base_esc; ?>telas/atividades/atividades.php" class="nav-btn" aria-label="Atividades">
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
    <script src="perfil.js"></script>
</body>
</html>
