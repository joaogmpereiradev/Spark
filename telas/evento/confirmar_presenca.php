<?php
require_once __DIR__ . '/../../includes/config.php';
session_start();
if (!isset($_SESSION['id_usuario'])) {
    // Se o usuário não estiver logado, não pode confirmar presença
    header("Location: " . BASE_URL . "auth/login/login.php?erro=restrito");
    exit();
}

if (!isset($_POST['idEvento']) || !is_numeric($_POST['idEvento']) || (int) $_POST['idEvento'] <= 0) {
    // Se o ID do evento não for enviado, volta para a página de atividades
    header("Location: " . BASE_URL . "telas/atividades/atividades.php");
    exit();
}

$idUsuario = $_SESSION['id_usuario'];
$idEvento = (int) $_POST['idEvento'];

require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/csrf.php';

spark_csrf_exigir();

// 0. Garante que o evento existe antes de inscrever o usuário
$stmt_evento = $conexao->prepare("SELECT idEvento FROM Evento WHERE idEvento = ? LIMIT 1");
$stmt_evento->bind_param("i", $idEvento);
$stmt_evento->execute();
if ($stmt_evento->get_result()->num_rows === 0) {
    $stmt_evento->close();
    $conexao->close();
    header("Location: " . BASE_URL . "telas/atividades/atividades.php");
    exit();
}
$stmt_evento->close();

// 1. Verifica se o usuário JÁ ESTÁ inscrito no evento para não duplicar
$stmt_check = $conexao->prepare("SELECT idUsuario FROM Participantes WHERE idUsuario = ? AND idEvento = ?");
$stmt_check->bind_param("ii", $idUsuario, $idEvento);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows > 0) {
    // Se já está inscrito, apenas redireciona de volta com um aviso
    header("Location: tela-evento.php?id=" . $idEvento . "&status=ja_inscrito");
    exit();
}
$stmt_check->close();

// 2. Se não está inscrito, insere o novo registro na tabela Participantes
$stmt_insert = $conexao->prepare("
    INSERT INTO Participantes (idUsuario, idEvento, dataInscricao, dataParticipacao) 
    VALUES (?, ?, CURDATE(), CURDATE())
");
// Nota: dataParticipacao talvez devesse ser a data do evento, mas usamos a data de hoje para simplificar a lógica.
$stmt_insert->bind_param("ii", $idUsuario, $idEvento);

if ($stmt_insert->execute()) {
    // Redireciona de volta com mensagem de sucesso
    header("Location: tela-evento.php?id=" . $idEvento . "&status=confirmado");
    exit();
} else {
    // Redireciona de volta com mensagem de erro
    header("Location: tela-evento.php?id=" . $idEvento . "&status=erro");
    exit();
}

$stmt_insert->close();
$conexao->close();

?>
