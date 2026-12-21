<?php
require_once __DIR__ . '/../../auth/verificacao.php';
header('Content-Type: application/json');

$idUsuarioLogado = $_SESSION['id_usuario'];
require_once __DIR__ . '/../../includes/csrf.php';
spark_csrf_exigir(true);

$input = json_decode(file_get_contents('php://input'));
$idAmigoParaAdd = isset($input->idAmigo) ? (int) $input->idAmigo : 0;

if ($idAmigoParaAdd <= 0 || $idAmigoParaAdd === (int) $idUsuarioLogado) {
    echo json_encode(['success' => false, 'message' => 'Usuário inválido para solicitação.']);
    exit;
}

require_once __DIR__ . '/../../includes/conexao.php';

try {
    // Se já existir solicitação/amizade entre os dois, reabre como pendente.
    $stmt = $conexao->prepare(
        "INSERT INTO Amizades (idUsuarioSolicitante, idUsuarioRecebedor, status)
         VALUES (?, ?, 'pendente')
         ON DUPLICATE KEY UPDATE status = 'pendente'"
    );
    $stmt->bind_param("ii", $idUsuarioLogado, $idAmigoParaAdd);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Solicitação enviada!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao enviar solicitação.']);
    }
    $stmt->close();
} catch (mysqli_sql_exception $exception) {
    error_log("Erro ao enviar solicitação de amizade: " . $exception->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erro ao enviar solicitação.']);
}
$conexao->close();
?>