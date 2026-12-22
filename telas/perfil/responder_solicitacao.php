<?php
require_once __DIR__ . '/../../auth/verificacao.php';
header('Content-Type: application/json');

$idUsuarioLogado = $_SESSION['id_usuario'];
require_once __DIR__ . '/../../includes/csrf.php';
spark_csrf_exigir(true);

$input = json_decode(file_get_contents('php://input'));
$idSolicitante = isset($input->idSolicitante) ? (int) $input->idSolicitante : 0;
$acao = isset($input->acao) ? (string) $input->acao : '';

if ($idSolicitante <= 0 || !in_array($acao, ['aceitar', 'recusar'], true)) {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos.']);
    exit;
}

require_once __DIR__ . '/../../includes/conexao.php';
try {
    if ($acao === 'aceitar') {
        $stmt = $conexao->prepare("UPDATE Amizades SET status = 'aceita' WHERE idUsuarioSolicitante = ? AND idUsuarioRecebedor = ?");
    } else {
        $stmt = $conexao->prepare("DELETE FROM Amizades WHERE idUsuarioSolicitante = ? AND idUsuarioRecebedor = ?");
    }
    $stmt->bind_param('ii', $idSolicitante, $idUsuarioLogado);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Solicitação não encontrada.']);
    }
    $stmt->close();
} catch (mysqli_sql_exception $exception) {
    error_log("Erro ao responder solicitação de amizade: " . $exception->getMessage());
    echo json_encode(['success' => false]);
}
$conexao->close();
?>