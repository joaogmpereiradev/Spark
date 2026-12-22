<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/csrf.php';

spark_iniciar_sessao();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

spark_csrf_exigir();

$email = trim((string) ($_POST['email'] ?? ''));
$senha_digitada = (string) ($_POST['password'] ?? '');

if ($email === '' || $senha_digitada === '') {
    header('Location: login.php?error=1');
    exit;
}

require_once __DIR__ . '/../../includes/conexao.php';

$stmt = $conn->prepare('SELECT idUsuario, nome, senha FROM Usuario WHERE email = ? LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->num_rows === 1 ? $result->fetch_assoc() : null;
$stmt->close();

if ($usuario && password_verify($senha_digitada, $usuario['senha'])) {
    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['loggedin'] = true;
    $_SESSION['id_usuario'] = (int) $usuario['idUsuario'];
    $_SESSION['nome_usuario'] = $usuario['nome'];

    spark_log('info', 'login.sucesso', ['idUsuario' => (int) $usuario['idUsuario']]);

    $stmt_update = $conn->prepare('UPDATE Usuario SET ultimo_login = NOW() WHERE idUsuario = ?');
    $stmt_update->bind_param('i', $usuario['idUsuario']);
    $stmt_update->execute();
    $stmt_update->close();
    $conn->close();

    header('Location: ' . BASE_URL . 'telas/principal/telaprincipal.php');
    exit;
}

spark_log('warning', 'login.falha', ['email' => $email]);
$conn->close();

header('Location: login.php?error=1');
exit;
