<?php
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/csrf.php';

function spark_falha_cadastro($mensagem)
{
    $url = htmlspecialchars(BASE_URL . 'auth/cadastro-usuario/cadastro-usuario.html', ENT_QUOTES, 'UTF-8');
    $texto = htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8');
    die("Erro: {$texto} <a href='{$url}'>Voltar</a>");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cadastro-usuario.html');
    exit;
}

spark_csrf_exigir();

$nome = trim((string) ($_POST['name'] ?? ''));
$username = trim((string) ($_POST['username'] ?? ''));
$data_nasc = (string) ($_POST['birthdate'] ?? '');
$email = trim((string) ($_POST['email'] ?? ''));
$senha = (string) ($_POST['password'] ?? '');
$confirm_senha = (string) ($_POST['confirm_password'] ?? '');
$genero = (string) ($_POST['gender'] ?? 'Não informado');
$tipo = 'comum';

$cpf_com_mascara = (string) ($_POST['cpf'] ?? '');
$cpf = $cpf_com_mascara !== '' ? preg_replace('/[^0-9]/', '', $cpf_com_mascara) : null;

if ($nome === '' || $username === '' || $email === '' || $data_nasc === '') {
    spark_falha_cadastro('Preencha todos os campos obrigatórios.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    spark_falha_cadastro('Informe um e-mail válido.');
}

if (preg_match('/\s/', $username)) {
    spark_falha_cadastro('O nome de usuário não pode conter espaços.');
}

if (strlen($username) > 30) {
    spark_falha_cadastro('O nome de usuário não pode ter mais de 30 caracteres.');
}

if (strlen($username) < 3) {
    spark_falha_cadastro('O nome de usuário deve ter pelo menos 3 caracteres.');
}

if ($senha !== $confirm_senha) {
    spark_falha_cadastro('As senhas não coincidem.');
}

if (strlen($senha) < 6) {
    spark_falha_cadastro('A senha deve ter pelo menos 6 caracteres.');
}

$stmt_check = $conn->prepare(
    'SELECT username, email, cpf FROM Usuario WHERE username = ? OR email = ? OR (cpf IS NOT NULL AND cpf = ?)'
);
$stmt_check->bind_param('sss', $username, $email, $cpf);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows > 0) {
    $existente = $result_check->fetch_assoc();
    $stmt_check->close();

    if ($existente['username'] === $username) {
        spark_falha_cadastro('Este nome de usuário já está em uso.');
    }
    if ($existente['email'] === $email) {
        spark_falha_cadastro('Este e-mail já está cadastrado.');
    }
    if ($cpf && $existente['cpf'] === $cpf) {
        spark_falha_cadastro('Este CPF já está cadastrado.');
    }
}
$stmt_check->close();

$senha_hashed = password_hash($senha, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    'INSERT INTO Usuario (nome, username, tipo, email, senha, cpf, genero, data_nasc) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->bind_param('ssssssss', $nome, $username, $tipo, $email, $senha_hashed, $cpf, $genero, $data_nasc);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    header('Location: ../login/login.php?cadastro=sucesso');
    exit;
}

spark_log('error', 'cadastro.usuario.falha', ['erro' => $stmt->error]);
$stmt->close();
$conn->close();
spark_falha_cadastro('Não foi possível concluir o cadastro. Tente novamente.');
