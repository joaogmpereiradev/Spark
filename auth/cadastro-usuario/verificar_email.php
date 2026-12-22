<?php
require_once __DIR__ . '/../../includes/conexao.php';

header('Content-Type: application/json; charset=utf-8');

$response = ['disponivel' => false, 'mensagem' => 'E-mail não fornecido.'];

if (isset($_GET['email'])) {
    $email = trim((string) $_GET['email']);
    $stmt = $conexao->prepare('SELECT idUsuario FROM Usuario WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();

    $response = $stmt->num_rows > 0
        ? ['disponivel' => false, 'mensagem' => 'Este e-mail já está em uso.']
        : ['disponivel' => true, 'mensagem' => ''];

    $stmt->close();
}

$conexao->close();
echo json_encode($response, JSON_UNESCAPED_UNICODE);
