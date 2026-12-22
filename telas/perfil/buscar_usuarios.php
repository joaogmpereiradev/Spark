<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/conexao.php';

spark_iniciar_sessao();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['id_usuario'])) {
    echo json_encode([], JSON_UNESCAPED_UNICODE);
    exit;
}

$meuId = (int) $_SESSION['id_usuario'];
$urlBase = BASE_URL;
$raizPublica = $_SERVER['DOCUMENT_ROOT'] . $urlBase;
$avatarPadrao = $urlBase . 'uploads/avatars/default_avatar.jpg';

$termo = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
if ($termo === '') {
    echo json_encode([], JSON_UNESCAPED_UNICODE);
    exit;
}

$sql = "
    SELECT u.idUsuario, u.nome, u.username, u.avatar_path,
           (SELECT COUNT(*) FROM Seguidores AS s
            WHERE s.idSeguidor = ? AND s.idSeguido = u.idUsuario) AS seguindo
    FROM Usuario AS u
    WHERE (u.nome LIKE ? OR u.username LIKE ?)
      AND u.idUsuario <> ?
    ORDER BY u.nome ASC
    LIMIT 20
";

$stmt = $conexao->prepare($sql);
$termoLike = '%' . $termo . '%';
$stmt->bind_param('issi', $meuId, $termoLike, $termoLike, $meuId);
$stmt->execute();
$result = $stmt->get_result();

$usuarios = [];
while ($row = $result->fetch_assoc()) {
    $row['idUsuario'] = (int) $row['idUsuario'];
    $row['id'] = $row['idUsuario'];
    $row['seguindo'] = (int) $row['seguindo'];
    $row['status_seguir'] = $row['seguindo'] > 0 ? 'seguindo' : 'nao_seguindo';

    $avatarRelativo = ltrim((string) ($row['avatar_path'] ?? ''), '/');
    $row['avatar'] = ($avatarRelativo !== '' && is_file($raizPublica . $avatarRelativo))
        ? $urlBase . $avatarRelativo
        : $avatarPadrao;

    $usuarios[] = $row;
}
$stmt->close();
$conexao->close();

echo json_encode($usuarios, JSON_UNESCAPED_UNICODE);
