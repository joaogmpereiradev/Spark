<?php
require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/csrf.php';

spark_csrf_exigir();

$idUsuario = (int) $_SESSION['id_usuario'];
$idEvento = filter_input(INPUT_POST, 'idEvento', FILTER_VALIDATE_INT);

if (!$idEvento || $idEvento <= 0) {
    header('Location: ' . BASE_URL . 'telas/atividades/atividades.php');
    exit;
}

$stmt_evento = $conexao->prepare('SELECT idEvento FROM Evento WHERE idEvento = ? LIMIT 1');
$stmt_evento->bind_param('i', $idEvento);
$stmt_evento->execute();
$evento_existe = $stmt_evento->get_result()->num_rows > 0;
$stmt_evento->close();

if (!$evento_existe) {
    $conexao->close();
    header('Location: ' . BASE_URL . 'telas/atividades/atividades.php');
    exit;
}

$stmt_check = $conexao->prepare('SELECT idUsuario FROM Participantes WHERE idUsuario = ? AND idEvento = ?');
$stmt_check->bind_param('ii', $idUsuario, $idEvento);
$stmt_check->execute();
$stmt_check->store_result();
$ja_inscrito = $stmt_check->num_rows > 0;
$stmt_check->close();

if ($ja_inscrito) {
    $conexao->close();
    header('Location: tela-evento.php?id=' . $idEvento . '&status=ja_inscrito');
    exit;
}

$stmt_insert = $conexao->prepare('INSERT INTO Participantes (idUsuario, idEvento, dataInscricao, dataParticipacao) VALUES (?, ?, CURDATE(), CURDATE())');
$stmt_insert->bind_param('ii', $idUsuario, $idEvento);
$inseriu = $stmt_insert->execute();
$stmt_insert->close();
$conexao->close();

$status = $inseriu ? 'confirmado' : 'erro';
header('Location: tela-evento.php?id=' . $idEvento . '&status=' . $status);
exit;
