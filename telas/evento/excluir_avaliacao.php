<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/conexao.php';

spark_iniciar_sessao();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['id_usuario'])) {
    echo json_encode(['success' => false, 'msg' => 'Usuário não logado.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idAvaliacao = (int) ($_POST['id_avaliacao'] ?? 0);

if ($idAvaliacao <= 0) {
    echo json_encode(['success' => false, 'msg' => 'ID da avaliação não fornecido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

spark_csrf_exigir(true);

$idUsuario = (int) $_SESSION['id_usuario'];

$stmtCheck = $conexao->prepare('SELECT idAvaliacao FROM Avaliacao_evento WHERE idAvaliacao = ? AND idUsuario = ?');
$stmtCheck->bind_param('ii', $idAvaliacao, $idUsuario);
$stmtCheck->execute();
$stmtCheck->store_result();

if ($stmtCheck->num_rows === 0) {
    $stmtCheck->close();
    $conexao->close();
    echo json_encode(
        ['success' => false, 'msg' => 'Avaliação não encontrada ou você não tem permissão para excluí-la.'],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}
$stmtCheck->close();

$stmtDelete = $conexao->prepare('DELETE FROM Avaliacao_evento WHERE idAvaliacao = ? AND idUsuario = ?');
$stmtDelete->bind_param('ii', $idAvaliacao, $idUsuario);
$excluiu = $stmtDelete->execute() && $stmtDelete->affected_rows > 0;
$stmtDelete->close();
$conexao->close();

echo json_encode(
    $excluiu
        ? ['success' => true]
        : ['success' => false, 'msg' => 'Não foi possível excluir a avaliação.'],
    JSON_UNESCAPED_UNICODE
);
