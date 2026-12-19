<?php
require_once __DIR__ . '/../../conexao.php';
require_once __DIR__ . '/../../csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Só aceita o envio do formulário.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: esqueciSenha.html');
    exit();
}

spark_csrf_exigir();

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$confirm_email = isset($_POST['confirm_email']) ? trim($_POST['confirm_email']) : '';

// Validação básica: e-mail válido e confirmação igual.
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $email !== $confirm_email) {
    header('Location: esqueciSenha.html?erro=email');
    exit();
}

$sql = "SELECT idUsuario FROM Usuario WHERE email = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $usuario = $result->fetch_assoc();

    $_SESSION['recuperacao_id'] = (int) $usuario['idUsuario'];
    $_SESSION['recuperacao_email'] = $email;

    header('Location: redefinir-senha.php');
    exit();
}

header('Location: esqueciSenha.html?erro=email');
exit();
