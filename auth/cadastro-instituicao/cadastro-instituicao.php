<?php
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/csrf.php';

function spark_falha_cadastro_instituicao($mensagem)
{
    $url = htmlspecialchars(BASE_URL . 'auth/cadastro-instituicao/cadastro-instituicao.html', ENT_QUOTES, 'UTF-8');
    $texto = htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8');
    die("Erro: {$texto} <a href='{$url}'>Voltar</a>");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cadastro-instituicao.html');
    exit;
}

spark_csrf_exigir();

$nome_instituicao = trim((string) ($_POST['nome_instituicao'] ?? ''));
$username = trim((string) ($_POST['username'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$senha = (string) ($_POST['password'] ?? '');
$confirm_senha = (string) ($_POST['confirm_password'] ?? '');

$cnpj_raw = trim((string) ($_POST['cnpj'] ?? ''));
$cnpj_digits = preg_replace('/[^0-9]/', '', $cnpj_raw);
$cnpj = $cnpj_digits !== '' ? $cnpj_digits : null;

if ($nome_instituicao === '' || $username === '' || $email === '') {
    spark_falha_cadastro_instituicao('Preencha todos os campos obrigatórios.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    spark_falha_cadastro_instituicao('Informe um e-mail válido.');
}

if (preg_match('/\s/', $username)) {
    spark_falha_cadastro_instituicao('O nome de usuário não pode conter espaços.');
}

if (strlen($senha) < 6) {
    spark_falha_cadastro_instituicao('A senha deve ter pelo menos 6 caracteres.');
}

if ($senha !== $confirm_senha) {
    spark_falha_cadastro_instituicao('As senhas não coincidem.');
}

if ($cnpj !== null && strlen($cnpj) !== 14) {
    spark_falha_cadastro_instituicao('CNPJ inválido.');
}

$senha_hashed = password_hash($senha, PASSWORD_DEFAULT);
$conn->begin_transaction();

try {
    $stmt_usuario = $conn->prepare(
        "INSERT INTO Usuario (nome, username, tipo, email, senha, data_nasc) VALUES (?, ?, 'instituicao', ?, ?, '1900-01-01')"
    );
    $stmt_usuario->bind_param('ssss', $nome_instituicao, $username, $email, $senha_hashed);
    $stmt_usuario->execute();

    $idUsuarioNovo = $conn->insert_id;
    if ($idUsuarioNovo === 0) {
        throw new RuntimeException('Não foi possível criar a conta base da instituição.');
    }
    $stmt_usuario->close();

    $stmt_inst = $conn->prepare(
        "INSERT INTO Instituicao (idUsuario, nome, senha, email, cnpj, tipo) VALUES (?, ?, ?, ?, ?, 'institucional')"
    );
    $stmt_inst->bind_param('issss', $idUsuarioNovo, $nome_instituicao, $senha_hashed, $email, $cnpj);
    $stmt_inst->execute();
    $stmt_inst->close();

    $conn->commit();
    $conn->close();

    header('Location: ../login/login.php?cadastro=sucesso');
    exit;
} catch (mysqli_sql_exception $exception) {
    $conn->rollback();
    spark_log('error', 'cadastro.instituicao.falha', ['codigo' => $exception->getCode()]);

    if ((int) $exception->getCode() === 1062) {
        spark_falha_cadastro_instituicao('E-mail, CNPJ ou nome de usuário já cadastrado.');
    }

    spark_falha_cadastro_instituicao('Não foi possível concluir o cadastro. Tente novamente.');
}
