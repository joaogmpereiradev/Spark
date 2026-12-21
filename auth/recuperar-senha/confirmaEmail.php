<?php
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/email.php';

spark_iniciar_sessao();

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

$sql = "SELECT idUsuario, nome FROM Usuario WHERE email = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

// Resposta genérica evita revelar quais e-mails estão cadastrados.
if ($result->num_rows !== 1) {
    $stmt->close();
    $conn->close();
    header('Location: esqueciSenha.html?enviado=1');
    exit();
}

$usuario = $result->fetch_assoc();
$stmt->close();
$idUsuario = (int) $usuario['idUsuario'];

// Limite: no máximo 3 solicitações por usuário a cada 15 minutos.
$stmtLimite = $conn->prepare(
    "SELECT COUNT(*) AS total FROM Recuperacao_senha
     WHERE idUsuario = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
);
$stmtLimite->bind_param('i', $idUsuario);
$stmtLimite->execute();
$totalRecentes = (int) $stmtLimite->get_result()->fetch_assoc()['total'];
$stmtLimite->close();

if ($totalRecentes >= 3) {
    spark_log('warning', 'password_reset.limitado', ['idUsuario' => $idUsuario]);
    $conn->close();
    header('Location: esqueciSenha.html?erro=limite');
    exit();
}

$token = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $token);
$ip = isset($_SERVER['REMOTE_ADDR']) ? substr((string) $_SERVER['REMOTE_ADDR'], 0, 45) : null;

try {
    $conn->begin_transaction();

    // Invalida tokens anteriores ainda não usados (apenas o mais recente vale).
    $stmtInvalida = $conn->prepare("UPDATE Recuperacao_senha SET usado_em = NOW() WHERE idUsuario = ? AND usado_em IS NULL");
    $stmtInvalida->bind_param('i', $idUsuario);
    $stmtInvalida->execute();
    $stmtInvalida->close();

    $stmtInsert = $conn->prepare(
        "INSERT INTO Recuperacao_senha (idUsuario, token_hash, expira_em, ip_solicitante)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE), ?)"
    );
    $stmtInsert->bind_param('iss', $idUsuario, $tokenHash, $ip);
    $stmtInsert->execute();
    $stmtInsert->close();

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Erro ao criar token de recuperação: ' . $e->getMessage());
    spark_log('error', 'password_reset.erro_token', ['idUsuario' => $idUsuario, 'erro' => $e->getMessage()]);
    $conn->close();
    header('Location: esqueciSenha.html?erro=limite');
    exit();
}

$link = spark_url_absoluta('auth/recuperar-senha/redefinir-senha.php?token=' . $token);
$nome = trim((string) $usuario['nome']) !== '' ? trim((string) $usuario['nome']) : 'olá';
$corpo = "Olá, {$nome}!\n\n"
    . "Recebemos uma solicitação para redefinir a senha da sua conta no Spark.\n\n"
    . "Acesse o link abaixo para criar uma nova senha:\n{$link}\n\n"
    . "O link expira em 30 minutos e só pode ser usado uma vez.\n"
    . "Se você não fez esta solicitação, ignore este e-mail.\n\n"
    . "Equipe Spark";

$envio = spark_email_enviar($email, 'Redefinição de senha - Spark', $corpo);
if (empty($envio['ok'])) {
    error_log('Falha ao enviar e-mail de recuperação: ' . ($envio['erro'] ?? 'erro desconhecido'));
    spark_log('error', 'password_reset.erro_email', ['idUsuario' => $idUsuario, 'erro' => $envio['erro'] ?? 'desconhecido']);
} else {
    spark_log('info', 'password_reset.solicitado', ['idUsuario' => $idUsuario]);
}

$conn->close();

// Mensagem genérica também quando o envio falha, para não expor dados da conta.
header('Location: esqueciSenha.html?enviado=1');
exit();
