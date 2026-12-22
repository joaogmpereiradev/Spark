<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/conexao.php';

spark_iniciar_sessao();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['id_usuario'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não logado.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idEvento = (int) ($_POST['idEvento'] ?? 0);

if ($idEvento <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID do evento não fornecido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

spark_csrf_exigir(true);

$idUsuario = (int) $_SESSION['id_usuario'];

$stmt = $conexao->prepare(
    "UPDATE Participantes SET status = 'ativo'
     WHERE idUsuario = ? AND idEvento = ? AND status = 'inscrito'"
);
$stmt->bind_param('ii', $idUsuario, $idEvento);
$iniciou = $stmt->execute() && $stmt->affected_rows > 0;
$stmt->close();
$conexao->close();

echo json_encode(
    $iniciou
        ? ['success' => true, 'message' => 'Evento iniciado com sucesso!']
        : ['success' => false, 'message' => 'Não foi possível iniciar o evento.'],
    JSON_UNESCAPED_UNICODE
);
