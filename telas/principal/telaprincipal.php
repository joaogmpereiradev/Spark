<?php
require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/conexao.php';

$url_base = BASE_URL;

$filtros_ativos = [];
if (isset($_GET['categoria']) && is_array($_GET['categoria'])) {
    $filtros_ativos = array_filter(array_unique(array_map('intval', $_GET['categoria'])));
}

$termo_busca = isset($_GET['busca']) ? trim((string) $_GET['busca']) : '';
$tem_busca_ativa = $termo_busca !== '' || !empty($filtros_ativos);

$sql_eventos = "
    SELECT
        e.idEvento,
        e.nome AS evento_nome,
        e.imagem_path AS evento_imagem,
        p.nome AS parque_nome,
        COALESCE(u_criador.nome, i.nome) AS host_nome,
        COALESCE(u_criador.avatar_path, u_inst.avatar_path) AS host_avatar
    FROM Evento AS e
    JOIN Parque AS p ON e.idParque = p.idParque
    LEFT JOIN Usuario AS u_criador ON e.idUsuario = u_criador.idUsuario
    LEFT JOIN Instituicao AS i ON e.idInstituicao = i.idInstituicao
    LEFT JOIN Usuario AS u_inst ON i.idUsuario = u_inst.idUsuario
    WHERE TIMESTAMP(e.dia, e.horario_termino) >= NOW()
";

$tipos_eventos = '';
$parametros_eventos = [];

if (!empty($filtros_ativos)) {
    $placeholders = implode(',', array_fill(0, count($filtros_ativos), '?'));
    $sql_eventos .= " AND e.idCategoria IN ($placeholders)";
    $tipos_eventos .= str_repeat('i', count($filtros_ativos));
    foreach ($filtros_ativos as $idCategoria) {
        $parametros_eventos[] = $idCategoria;
    }
}

if ($termo_busca !== '') {
    $sql_eventos .= " AND (LOWER(e.nome) LIKE LOWER(?) OR LOWER(p.nome) LIKE LOWER(?))";
    $tipos_eventos .= 'ss';
    $like = '%' . $termo_busca . '%';
    $parametros_eventos[] = $like;
    $parametros_eventos[] = $like;
}

$sql_eventos .= " ORDER BY e.dia ASC, e.horario_inicio ASC LIMIT 5";

$stmt_eventos = $conexao->prepare($sql_eventos);
if ($tipos_eventos !== '') {
    $stmt_eventos->bind_param($tipos_eventos, ...$parametros_eventos);
}
$stmt_eventos->execute();
$result_eventos = $stmt_eventos->get_result();

$result_categorias = $conexao->query('SELECT * FROM Categorias LIMIT 8');

$url_base_escapada = htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8');

function spark_resolver_imagem_publica($caminho_relativo, $caminho_padrao, $url_base)
{
    if (
        !empty($caminho_relativo)
        && is_file($_SERVER['DOCUMENT_ROOT'] . $url_base . ltrim($caminho_relativo, '/'))
    ) {
        return $url_base . ltrim($caminho_relativo, '/');
    }
    return $caminho_padrao;
}

function spark_render_evento_card(array $evento, $url_base)
{
    $imagem_fundo = spark_resolver_imagem_publica(
        $evento['evento_imagem'],
        $url_base . 'uploads/eventos/default_event.jpg',
        $url_base
    );
    $avatar_host = spark_resolver_imagem_publica(
        $evento['host_avatar'],
        $url_base . 'uploads/avatars/default_avatar.jpg',
        $url_base
    );
    ?>
    <a href="<?php echo htmlspecialchars($url_base, ENT_QUOTES, 'UTF-8'); ?>telas/evento/tela-evento.php?id=<?php echo (int) $evento['idEvento']; ?>" class="event-card-link">
        <div class="event-card featured" style="--event-cover: url('<?php echo htmlspecialchars($imagem_fundo, ENT_QUOTES, 'UTF-8'); ?>');">
            <div class="card-content">
                <div class="event-info">
                    <h3><?php echo htmlspecialchars($evento['evento_nome'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p><?php echo htmlspecialchars($evento['parque_nome'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
                <div class="event-host">
                    <img src="<?php echo htmlspecialchars($avatar_host, ENT_QUOTES, 'UTF-8'); ?>" alt="Avatar do Host">
                    <span><?php echo htmlspecialchars($evento['host_nome'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>
        </div>
    </a>
    <?php
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spark - Início</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body class="spark-app page-principal" data-base-url="<?php echo $url_base_escapada; ?>">

    <main class="app-content home">

        <header class="search-header">
            <div class="search-bar">
                <?php if ($tem_busca_ativa): ?>
                    <a href="telaprincipal.php" class="back-icon-link" title="Limpar busca" aria-label="Limpar busca">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                <?php endif; ?>

                <form action="telaprincipal.php" method="GET" class="search-form-container">
                    <?php foreach ($filtros_ativos as $cat_id): ?>
                        <input type="hidden" name="categoria[]" value="<?php echo (int) $cat_id; ?>">
                    <?php endforeach; ?>
                    <input type="text" id="input-busca" name="busca" placeholder="Buscar evento ou parque..." aria-label="Buscar evento ou parque" value="<?php echo htmlspecialchars($termo_busca, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                    <div id="sugestoes-lista" class="suggestions-dropdown"></div>
                </form>

                <a href="<?php echo $url_base_escapada; ?>telas/mapa/index.php" class="search-icon-link" aria-label="Abrir mapa">
                    <i class="fas fa-search"></i>
                </a>
            </div>
        </header>

        <section class="categories-section">
            <h2>Categorias</h2>
            <div class="category-list">
                <?php if ($result_categorias && $result_categorias->num_rows > 0): ?>
                    <?php while ($categoria = $result_categorias->fetch_assoc()): ?>
                        <?php
                        $current_cat_id = (int) $categoria['idCategoria'];
                        $img_path = spark_resolver_imagem_publica(
                            $categoria['imagem_url'],
                            $url_base . 'uploads/categorias/outros.png',
                            $url_base
                        );

                        $is_active = in_array($current_cat_id, $filtros_ativos, true);
                        $classe_ativa = $is_active ? 'active' : '';
                        $temp_filtros = $filtros_ativos;
                        if ($is_active) {
                            $temp_filtros = array_values(array_diff($temp_filtros, [$current_cat_id]));
                        } else {
                            $temp_filtros[] = $current_cat_id;
                        }
                        $params = ['categoria' => $temp_filtros];
                        if ($termo_busca !== '') {
                            $params['busca'] = $termo_busca;
                        }
                        $link_url = empty($temp_filtros) && $termo_busca === ''
                            ? 'telaprincipal.php'
                            : 'telaprincipal.php?' . http_build_query($params);
                        ?>
                        <a href="<?php echo htmlspecialchars($link_url, ENT_QUOTES, 'UTF-8'); ?>" class="category-item-link <?php echo $classe_ativa; ?>">
                            <div class="category-item">
                                <img src="<?php echo htmlspecialchars($img_path, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($categoria['nome'], ENT_QUOTES, 'UTF-8'); ?>">
                                <span class="category-label" style="--category-color: <?php echo htmlspecialchars($categoria['cor_fundo'], ENT_QUOTES, 'UTF-8'); ?>;">
                                    <?php echo htmlspecialchars($categoria['nome'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </div>
                        </a>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </section>

        <section class="events-feed" id="feed-container">
            <?php if ($result_eventos && $result_eventos->num_rows > 0): ?>
                <?php while ($evento = $result_eventos->fetch_assoc()): ?>
                    <?php spark_render_evento_card($evento, $url_base); ?>
                <?php endwhile; ?>
            <?php elseif ($termo_busca !== ''): ?>
                <?php
                $sql_sugestoes = "
                    SELECT
                        e.idEvento,
                        e.nome AS evento_nome,
                        e.imagem_path AS evento_imagem,
                        p.nome AS parque_nome,
                        COALESCE(u_criador.nome, i.nome) AS host_nome,
                        COALESCE(u_criador.avatar_path, u_inst.avatar_path) AS host_avatar
                    FROM Evento AS e
                    JOIN Parque AS p ON e.idParque = p.idParque
                    LEFT JOIN Usuario AS u_criador ON e.idUsuario = u_criador.idUsuario
                    LEFT JOIN Instituicao AS i ON e.idInstituicao = i.idInstituicao
                    LEFT JOIN Usuario AS u_inst ON i.idUsuario = u_inst.idUsuario
                    WHERE TIMESTAMP(e.dia, e.horario_termino) >= NOW()
                      AND (LOWER(e.nome) LIKE LOWER(?) OR LOWER(p.nome) LIKE LOWER(?))
                    ORDER BY e.dia ASC
                    LIMIT 3
                ";
                $stmt_sugestoes = $conexao->prepare($sql_sugestoes);
                $stmt_sugestoes->bind_param('ss', $like, $like);
                $stmt_sugestoes->execute();
                $result_sugestoes = $stmt_sugestoes->get_result();
                $termo_escapado = htmlspecialchars($termo_busca, ENT_QUOTES, 'UTF-8');
                ?>
                <div class="results-message">
                    <?php if ($result_sugestoes && $result_sugestoes->num_rows > 0 && !empty($filtros_ativos)): ?>
                        <h3>Não encontramos "<?php echo $termo_escapado; ?>" nas categorias selecionadas.</h3>
                        <p class="results-message-subtitle">Mas encontramos estes eventos em outras categorias:</p>
                    <?php else: ?>
                        <h3>Nenhum evento encontrado para "<?php echo $termo_escapado; ?>".</h3>
                    <?php endif; ?>
                </div>
                <?php if ($result_sugestoes && $result_sugestoes->num_rows > 0): ?>
                    <?php while ($evento = $result_sugestoes->fetch_assoc()): ?>
                        <?php spark_render_evento_card($evento, $url_base); ?>
                    <?php endwhile; ?>
                <?php endif; ?>
                <?php $stmt_sugestoes->close(); ?>
            <?php elseif (!empty($filtros_ativos)): ?>
                <h3 class="results-empty-title">Nenhum evento encontrado para esta combinação de filtros.</h3>
            <?php else: ?>
                <h3 class="results-empty-title">Nenhum evento futuro encontrado no momento.</h3>
            <?php endif; ?>

            <div id="sentinela">
                <i class="fas fa-spinner fa-spin" id="loading-icon"></i>
            </div>
        </section>

    </main>

    <nav class="bottombar">
        <a href="<?php echo $url_base_escapada; ?>telas/perfil/perfil.php" class="nav-btn" aria-label="Perfil e amigos">
            <i class="fa-solid fa-users"></i>
        </a>
        <a href="<?php echo $url_base_escapada; ?>telas/atividades/atividades.php" class="nav-btn" aria-label="Atividades">
            <i class="fa-solid fa-person-walking"></i>
        </a>
        <a href="<?php echo $url_base_escapada; ?>telas/principal/telaprincipal.php" class="nav-btn active" aria-label="Início" aria-current="page">
            <i class="fa-solid fa-house"></i>
        </a>
        <a href="<?php echo $url_base_escapada; ?>telas/mapa/index.php" class="nav-btn" aria-label="Mapa">
            <svg version="1.0" xmlns="http://www.w3.org/2000/svg"
                width="28px" height="28px" viewBox="0 0 512.000000 512.000000"
                preserveAspectRatio="xMidYMid meet" aria-hidden="true">
                <g transform="translate(0.000000,512.000000) scale(0.100000,-0.100000)" fill="#333" stroke="none">
                    <path d="M3880 5114 c-253 -46 -368 -91 -527 -203 -320 -226 -515 -647 -464
                    -1002 50 -348 378 -896 903 -1510 135 -159 185 -185 274 -143 54 26 304 324
                    523 624 372 510 549 910 528 1190 -40 510 -395 920 -892 1025 -77 17 -294 28
                    -345 19z m221 -648 c94 -20 164 -59 236 -132 188 -187 187 -481 -1 -670 -189
                    -189 -483 -189 -672 0 -188 189 -189 483 -1 670 121 122 271 167 438 132z"/>
                    <path d="M836 3535 c-543 -218 -767 -312 -788 -332 -15 -15 -33 -44 -38 -64
                    -7 -24 -9 -566 -8 -1535 l3 -1499 24 -34 c26 -36 90 -70 133 -71 15 0 345 127
                    733 282 l705 282 0 1638 c0 901 -1 1638 -2 1638 -2 -1 -345 -138 -762 -305z"/>
                    <path d="M1920 2202 l0 -1638 640 -256 640 -256 0 1285 0 1284 -69 98 c-185
                    261 -346 534 -431 731 l-41 95 -337 134 c-185 74 -352 141 -369 148 l-33 13 0
                    -1638z"/>
                    <path d="M5076 3029 c-192 -313 -602 -845 -766 -993 -95 -86 -248 -129 -382
                    -108 -122 18 -201 65 -312 185 l-96 102 0 -1107 0 -1108 48 19 c26 10 370 148
                    764 306 791 316 770 305 783 397 3 24 4 567 3 1207 l-3 1164 -39 -64z"/>
                </g>
            </svg>
        </a>
        <a href="<?php echo $url_base_escapada; ?>telas/usuario/teladeusuario.php" class="nav-btn" aria-label="Minha conta">
            <i class="fa-solid fa-user"></i>
        </a>
    </nav>

    <script src="telaprincipal.js"></script>
</body>
</html>
<?php
$stmt_eventos->close();
$conexao->close();
?>
