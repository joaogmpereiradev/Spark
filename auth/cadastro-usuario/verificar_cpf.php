<?php
require_once __DIR__ . '/../../includes/conexao.php';

header('Content-Type: application/json; charset=utf-8');

$response = ['disponivel' => false, 'mensagem' => 'CPF não fornecido.'];

if (isset($_GET['cpf'])) {
    $cpf = preg_replace('/[^0-9]/', '', (string) $_GET['cpf']);

    if (strlen($cpf) === 11) {
        $stmt = $conexao->prepare('SELECT COUNT(*) AS total FROM Usuario WHERE cpf = ?');
        $stmt->bind_param('s', $cpf);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();

        $response = ((int) $data['total']) > 0
            ? ['disponivel' => false, 'mensagem' => 'Este CPF já está em uso.']
            : ['disponivel' => true, 'mensagem' => 'CPF disponível!'];

        $stmt->close();
    }
}

$conexao->close();
echo json_encode($response, JSON_UNESCAPED_UNICODE);
