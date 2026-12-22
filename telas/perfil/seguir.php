<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/conexao.php';

spark_iniciar_sessao();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['id_usuario']) || !isset($_POST['id'])) {
    echo json_encode(['success' => false, 'msg' => 'Dados inválidos'], JSON_UNESCAPED_UNICODE);
    exit;
}

spark_csrf_exigir(true);

$eu = (int) $_SESSION['id_usuario'];
$ele = (int) $_POST['id'];

if ($ele <= 0) {
    echo json_encode(['success' => false, 'msg' => 'Dados inválidos'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($eu === $ele) {
    echo json_encode(['success' => false, 'msg' => 'Não pode seguir a si mesmo'], JSON_UNESCAPED_UNICODE);
    exit;
}

$check = $conexao->prepare('SELECT id FROM Seguidores WHERE idSeguidor = ? AND idSeguido = ?');
$check->bind_param('ii', $eu, $ele);
$check->execute();
$result = $check->get_result();
$jaSegue = $result->num_rows > 0;
$check->close();

if ($jaSegue) {
    $stmt = $conexao->prepare('DELETE FROM Seguidores WHERE idSeguidor = ? AND idSeguido = ?');
    $stmt->bind_param('ii', $eu, $ele);
    $stmt->execute();
    $acao = 'deixou_de_seguir';
} else {
    $stmt = $conexao->prepare('INSERT INTO Seguidores (idSeguidor, idSeguido) VALUES (?, ?)');
    $stmt->bind_param('ii', $eu, $ele);
    $stmt->execute();
    $acao = 'seguiu';
}
$stmt->close();
$conexao->close();

echo json_encode(['success' => true, 'acao' => $acao], JSON_UNESCAPED_UNICODE);
