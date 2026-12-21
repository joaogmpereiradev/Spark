<?php
// carregar_eventos.php
// Este arquivo retorna eventos em formato JSON para o Infinite Scroll

// Desativa erros na tela para não quebrar o JSON
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/config.php';
$url_base = BASE_URL;
// --- 1. RECEBE OS PARÂMETROS ---
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$limite = 5; // Quantos eventos carregar por vez
$offset = ($pagina - 1) * $limite;

// Filtros (Cópia da lógica do telaprincipal.php)
$filtros_ativos = [];
if (isset($_GET['categoria']) && is_array($_GET['categoria'])) {
    $filtros_ativos = array_map('intval', $_GET['categoria']);
    $filtros_ativos = array_filter(array_unique($filtros_ativos));
}

$termo_busca = "";
if (isset($_GET['busca'])) {
    $termo_busca = trim($_GET['busca']);
}

// --- 2. CONSTRÓI A CONSULTA (com parâmetros preparados) ---
$sql = "
    SELECT
        e.idEvento, 
        e.nome AS evento_nome,
        e.imagem_path AS evento_imagem,
        p.nome AS parque_nome,
        COALESCE(u_criador.nome, i.nome) AS host_nome,
        COALESCE(u_criador.avatar_path, u_inst.avatar_path) AS host_avatar
    FROM
        Evento AS e
    JOIN
        Parque AS p ON e.idParque = p.idParque
    LEFT JOIN
        Usuario AS u_criador ON e.idUsuario = u_criador.idUsuario
    LEFT JOIN
        Instituicao AS i ON e.idInstituicao = i.idInstituicao
    LEFT JOIN
        Usuario AS u_inst ON i.idUsuario = u_inst.idUsuario
    WHERE
        TIMESTAMP(e.dia, e.horario_termino) >= NOW()
";

$tipos = '';
$parametros = [];

// Aplica Filtros de Categoria
if (!empty($filtros_ativos)) {
    $placeholders = implode(',', array_fill(0, count($filtros_ativos), '?'));
    $sql .= " AND e.idCategoria IN ($placeholders)";
    $tipos .= str_repeat('i', count($filtros_ativos));
    foreach ($filtros_ativos as $idCategoria) {
        $parametros[] = $idCategoria;
    }
}

// Aplica Busca (Texto)
if ($termo_busca !== '') {
    $sql .= " AND (LOWER(e.nome) LIKE LOWER(?) OR LOWER(p.nome) LIKE LOWER(?))";
    $tipos .= 'ss';
    $like = '%' . $termo_busca . '%';
    $parametros[] = $like;
    $parametros[] = $like;
}

// Ordenação e Paginação
$sql .= " ORDER BY e.dia ASC, e.horario_inicio ASC LIMIT ? OFFSET ?";
$tipos .= 'ii';
$parametros[] = $limite;
$parametros[] = $offset;

$stmt = $conexao->prepare($sql);
$stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$result = $stmt->get_result();
$eventos = [];

if ($result && $result->num_rows > 0) {
    while($evento = $result->fetch_assoc()) {
        
        // --- RESOLVE AS IMAGENS (Lógica centralizada aqui) ---
        
        // Imagem do Evento
        $imagem_padrao_evento = $url_base . "uploads/eventos/default_event.jpg";
        $caminho_relativo_evento = $evento['evento_imagem'];
        $imagem_fundo = $imagem_padrao_evento;
        
        if (!empty($caminho_relativo_evento) && file_exists($_SERVER['DOCUMENT_ROOT'] . $url_base . $caminho_relativo_evento)) {
            $imagem_fundo = $url_base . $caminho_relativo_evento;
        }

        // Avatar do Host
        $avatar_padrao_host = $url_base . "uploads/avatars/default_avatar.jpg";
        $caminho_relativo_avatar = $evento['host_avatar'];
        $avatar_host = $avatar_padrao_host;

        if (!empty($caminho_relativo_avatar) && file_exists($_SERVER['DOCUMENT_ROOT'] . $url_base . $caminho_relativo_avatar)) {
            $avatar_host = $url_base . $caminho_relativo_avatar;
        }

        // Adiciona ao array de resposta
        $eventos[] = [
            'id' => $evento['idEvento'],
            'nome' => $evento['evento_nome'],
            'parque' => $evento['parque_nome'],
            'host_nome' => $evento['host_nome'],
            'imagem' => $imagem_fundo,
            'avatar' => $avatar_host
        ];
    }
}

$stmt->close();

echo json_encode($eventos);
$conexao->close();
?>
