<?php
require_once __DIR__ . '/../../auth/verificacao.php';

$idUsuarioLogado = (int) $_SESSION['id_usuario'];

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/conexao.php';

$url_base = BASE_URL;

$stmt = $conexao->prepare("SELECT idFavorito, place_id, nome, endereco, created_at FROM Favoritos WHERE idUsuario = ? ORDER BY created_at DESC, idFavorito DESC");
$stmt->bind_param("i", $idUsuarioLogado);
$stmt->execute();
$resultado = $stmt->get_result();
$favoritos = [];
while ($row = $resultado->fetch_assoc()) {
    $favoritos[] = $row;
}
$stmt->close();
$conexao->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <link rel="stylesheet" href="../../assets/css/tokens.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Favoritos - Spark</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="main-content">
        <header class="favorites-header">
            <h1>Meus Favoritos</h1>
            <p id="favorites-count" class="favorites-count">
                <?php echo count($favoritos); ?> parque<?php echo count($favoritos) === 1 ? '' : 's'; ?> salvo<?php echo count($favoritos) === 1 ? '' : 's'; ?>
            </p>
        </header>

        <div class="search-container">
            <input
                type="text"
                id="favorites-search"
                class="search-input"
                placeholder="Buscar parque favorito..."
                aria-label="Buscar parque favorito"
            >
            <button type="button" id="favorites-search-button" class="search-button" aria-label="Buscar">
                <i class="fas fa-search"></i>
            </button>
        </div>

        <a href="<?php echo htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8'); ?>telas/mapa/index.php" class="favorite-container">
            <span class="plus-icon">
                <i class="fas fa-plus"></i>
            </span>
            <span class="favorite-text">
                Adicionar Parque Favorito
            </span>
        </a>

        <p id="favorites-status" class="favorites-status" role="status" aria-live="polite"></p>

        <main
            id="favorites-list"
            class="favorites-list"
            data-api-url="<?php echo htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8'); ?>telas/favoritos/api.php"
        >
            <div id="favorites-empty" class="favorites-empty"<?php echo empty($favoritos) ? '' : ' hidden'; ?>>
                <i class="fa-regular fa-star"></i>
                <h2>Nenhum parque favorito ainda</h2>
                <p>Explore o mapa e toque na estrela de um parque para salvá-lo aqui.</p>
                <a href="<?php echo htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8'); ?>telas/mapa/index.php" class="favorites-cta">
                    Abrir o mapa
                </a>
            </div>
            <?php foreach ($favoritos as $favorito): ?>
                <article class="favorite-card" data-place-id="<?php echo htmlspecialchars($favorito['place_id'], ENT_QUOTES, 'UTF-8'); ?>">
                    <a
                        class="favorite-card-link"
                        href="<?php echo htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8'); ?>telas/mapa/index.php?place_id=<?php echo urlencode($favorito['place_id']); ?>"
                    >
                        <span class="favorite-card-icon" aria-hidden="true">
                            <i class="fa-solid fa-tree"></i>
                        </span>
                        <span class="favorite-card-info">
                            <span class="favorite-card-name"><?php echo htmlspecialchars($favorito['nome'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="favorite-card-address">
                                <?php echo htmlspecialchars($favorito['endereco'] ?: 'Endereço não informado', ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </span>
                    </a>
                    <button
                        type="button"
                        class="favorite-remove-button"
                        data-place-id="<?php echo htmlspecialchars($favorito['place_id'], ENT_QUOTES, 'UTF-8'); ?>"
                        aria-label="Remover <?php echo htmlspecialchars($favorito['nome'], ENT_QUOTES, 'UTF-8'); ?> dos favoritos"
                    >
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </article>
            <?php endforeach; ?>
        </main>

        <div id="favorites-no-results" class="favorites-empty" hidden>
            <i class="fa-solid fa-magnifying-glass"></i>
            <h2>Nenhum parque encontrado</h2>
            <p>Tente outro termo de busca.</p>
        </div>

        <nav class="bottombar">
            <button class="nav-btn" aria-label="Perfil e amigos" onclick="window.location.href='<?php echo htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8'); ?>telas/perfil/perfil.php'"><i class="fa-solid fa-users"></i></button>
            <button class="nav-btn" aria-label="Atividades" onclick="window.location.href='<?php echo htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8'); ?>telas/atividades/atividades.php'"><i class="fa-solid fa-person-walking"></i></button>
            <button class="nav-btn" aria-label="Início" onclick="window.location.href='<?php echo htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8'); ?>telas/principal/telaprincipal.php'"><i class="fa-solid fa-house"></i></button>
            <button class="nav-btn active" aria-label="Favoritos" aria-current="page"><i class="fa-solid fa-star"></i></button>
            <button class="nav-btn" aria-label="Minha conta" onclick="window.location.href='<?php echo htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8'); ?>telas/usuario/teladeusuario.php'"><i class="fa-solid fa-user"></i></button>
        </nav>
    </div>

    <script src="<?php echo htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8'); ?>assets/js/csrf.js"></script>
    <script src="favoritos.js"></script>
</body>
</html>
