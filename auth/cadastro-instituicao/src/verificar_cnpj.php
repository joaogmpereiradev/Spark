<?php
require_once __DIR__ . '/../../../includes/conexao.php';

header('Content-Type: application/json; charset=utf-8');

$response = ['disponivel' => false, 'mensagem' => 'CNPJ não fornecido.'];

if (isset($_GET['cnpj'])) {
    $cnpj = preg_replace('/[^0-9]/', '', (string) $_GET['cnpj']);

    if (strlen($cnpj) === 14) {
        $stmt = $conexao->prepare(
            "SELECT COUNT(*) AS total FROM Instituicao
             WHERE REPLACE(REPLACE(REPLACE(cnpj, '.', ''), '/', ''), '-', '') = ?"
        );
        $stmt->bind_param('s', $cnpj);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();

        $response = ((int) $data['total']) > 0
            ? ['disponivel' => false, 'mensagem' => 'Este CNPJ já está em uso.']
            : ['disponivel' => true, 'mensagem' => ''];

        $stmt->close();
    }
}

$conexao->close();
echo json_encode($response, JSON_UNESCAPED_UNICODE);
