<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/conexao.php';

$termo = isset($_GET['termo']) ? trim((string) $_GET['termo']) : '';
$resultados = [];

if ($termo !== '') {
    $sql = "
        SELECT idEvento, nome
        FROM Evento
        WHERE LOWER(nome) LIKE LOWER(?)
          AND TIMESTAMP(dia, horario_termino) >= NOW()
        LIMIT 5
    ";

    $stmt = $conexao->prepare($sql);
    $like = '%' . $termo . '%';
    $stmt->bind_param('s', $like);
    $stmt->execute();
    $query = $stmt->get_result();

    while ($row = $query->fetch_assoc()) {
        $resultados[] = [
            'idEvento' => (int) $row['idEvento'],
            'nome' => $row['nome'],
        ];
    }

    $stmt->close();
}

$conexao->close();

echo json_encode($resultados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
