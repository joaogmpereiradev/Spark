<?php
require_once __DIR__ . '/../../includes/conexao.php';

header('Content-Type: application/json; charset=utf-8');

$response = ['disponivel' => false, 'mensagem' => 'Username não fornecido.'];

if (isset($_GET['username'])) {
    $username = trim((string) $_GET['username']);
    $stmt = $conexao->prepare('SELECT idUsuario FROM Usuario WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $stmt->store_result();

    $response = $stmt->num_rows > 0
        ? ['disponivel' => false, 'mensagem' => 'Este nome de usuário já está em uso.']
        : ['disponivel' => true, 'mensagem' => ''];

    $stmt->close();
}

$conexao->close();
echo json_encode($response, JSON_UNESCAPED_UNICODE);
