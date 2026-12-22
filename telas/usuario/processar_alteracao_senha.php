<?php
require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/csrf.php';

$url_base = BASE_URL;
$alterarUrl = $url_base . 'telas/usuario/alterar_senha.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $alterarUrl);
    exit;
}

spark_csrf_exigir();

$idUsuarioLogado = (int) $_SESSION['id_usuario'];
$senha_atual = (string) ($_POST['senha_atual'] ?? '');
$nova_senha = (string) ($_POST['nova_senha'] ?? '');
$confirmar_senha = (string) ($_POST['confirmar_senha'] ?? '');

if ($nova_senha !== $confirmar_senha) {
    $_SESSION['error_message'] = 'A nova senha e a confirmação não correspondem.';
    header('Location: ' . $alterarUrl);
    exit;
}

if (strlen($nova_senha) < 6) {
    $_SESSION['error_message'] = 'A nova senha deve ter pelo menos 6 caracteres.';
    header('Location: ' . $alterarUrl);
    exit;
}

$stmt = $conn->prepare('SELECT senha FROM Usuario WHERE idUsuario = ? LIMIT 1');
$stmt->bind_param('i', $idUsuarioLogado);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$usuario) {
    $_SESSION['error_message'] = 'Usuário não encontrado.';
    $conn->close();
    header('Location: ' . $alterarUrl);
    exit;
}

if (!password_verify($senha_atual, $usuario['senha'])) {
    $_SESSION['error_message'] = 'A senha atual está incorreta.';
    $conn->close();
    header('Location: ' . $alterarUrl);
    exit;
}

$hash_nova_senha = password_hash($nova_senha, PASSWORD_DEFAULT);

$stmt = $conn->prepare('UPDATE Usuario SET senha = ? WHERE idUsuario = ?');
$stmt->bind_param('si', $hash_nova_senha, $idUsuarioLogado);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    $_SESSION['message'] = 'Senha alterada com sucesso!';
    header('Location: ' . $url_base . 'telas/usuario/teladeusuario.php');
    exit;
}

spark_log('error', 'senha.alteracao.falha', ['erro' => $stmt->error]);
$stmt->close();
$conn->close();
$_SESSION['error_message'] = 'Não foi possível atualizar a senha. Tente novamente.';
header('Location: ' . $alterarUrl);
exit;
