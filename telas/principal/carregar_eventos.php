<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/config.php';

$url_base = BASE_URL;
$pagina = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
$limite = 5;
$offset = ($pagina - 1) * $limite;

$filtros_ativos = [];
if (isset($_GET['categoria']) && is_array($_GET['categoria'])) {
    $filtros_ativos = array_filter(array_unique(array_map('intval', $_GET['categoria'])));
}

$termo_busca = isset($_GET['busca']) ? trim((string) $_GET['busca']) : '';

$sql = "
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

$tipos = '';
$parametros = [];

if (!empty($filtros_ativos)) {
    $placeholders = implode(',', array_fill(0, count($filtros_ativos), '?'));
    $sql .= " AND e.idCategoria IN ($placeholders)";
    $tipos .= str_repeat('i', count($filtros_ativos));
    foreach ($filtros_ativos as $idCategoria) {
        $parametros[] = $idCategoria;
    }
}

if ($termo_busca !== '') {
    $sql .= ' AND (LOWER(e.nome) LIKE LOWER(?) OR LOWER(p.nome) LIKE LOWER(?))';
    $tipos .= 'ss';
    $like = '%' . $termo_busca . '%';
    $parametros[] = $like;
    $parametros[] = $like;
}

$sql .= ' ORDER BY e.dia ASC, e.horario_inicio ASC LIMIT ? OFFSET ?';
$tipos .= 'ii';
$parametros[] = $limite;
$parametros[] = $offset;

$stmt = $conexao->prepare($sql);
$stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$result = $stmt->get_result();
$eventos = [];

$raiz_publica = $_SERVER['DOCUMENT_ROOT'] . $url_base;
$imagem_padrao_evento = $url_base . 'uploads/eventos/default_event.jpg';
$avatar_padrao_host = $url_base . 'uploads/avatars/default_avatar.jpg';

while ($evento = $result->fetch_assoc()) {
    $imagem_fundo = $imagem_padrao_evento;
    if (
        !empty($evento['evento_imagem'])
        && is_file($raiz_publica . ltrim((string) $evento['evento_imagem'], '/'))
    ) {
        $imagem_fundo = $url_base . ltrim((string) $evento['evento_imagem'], '/');
    }

    $avatar_host = $avatar_padrao_host;
    if (
        !empty($evento['host_avatar'])
        && is_file($raiz_publica . ltrim((string) $evento['host_avatar'], '/'))
    ) {
        $avatar_host = $url_base . ltrim((string) $evento['host_avatar'], '/');
    }

    $eventos[] = [
        'id' => (int) $evento['idEvento'],
        'nome' => $evento['evento_nome'],
        'parque' => $evento['parque_nome'],
        'host_nome' => $evento['host_nome'],
        'imagem' => $imagem_fundo,
        'avatar' => $avatar_host,
    ];
}

$stmt->close();
$conexao->close();

echo json_encode($eventos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
