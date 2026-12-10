<?php
require_once __DIR__ . '/../formulario-cadastro-login/verificacao.php';
header('Content-Type: application/json');

$idUsuarioLogado = $_SESSION['id_usuario'];
require_once __DIR__ . '/../csrf.php';
spark_csrf_exigir(true);

$idAmigoParaAdd = json_decode(file_get_contents('php://input'))->idAmigo;

require_once __DIR__ . '/../conexao.php';
$stmt = $conexao->prepare("INSERT INTO Amizades (idUsuarioSolicitante, idUsuarioRecebedor, status) VALUES (?, ?, 'pendente')");
$stmt->bind_param("ii", $idUsuarioLogado, $idAmigoParaAdd);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Solicitação enviada!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao enviar solicitação.']);
}
$stmt->close();
$conexao->close();
?>