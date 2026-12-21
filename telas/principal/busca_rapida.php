<?php
// Desativa a exibição de erros na tela para não quebrar o JSON
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/conexao.php';

$termo = "";
if (isset($_GET['termo'])) {
    $termo = trim($_GET['termo']);
}

$resultados = [];

if ($termo !== '') {
    // Consulta preparada: o termo não é interpolado na SQL.
    $sql = "
        SELECT idEvento, nome
        FROM Evento
        WHERE (LOWER(nome) LIKE LOWER(?))
        AND TIMESTAMP(dia, horario_termino) >= NOW()
        LIMIT 5
    ";

    $stmt = $conexao->prepare($sql);
    $like = '%' . $termo . '%';
    $stmt->bind_param('s', $like);
    $stmt->execute();
    $query = $stmt->get_result();

    if ($query && $query->num_rows > 0) {
        while ($row = $query->fetch_assoc()) {
            $resultados[] = $row;
        }
    }

    $stmt->close();
}

echo json_encode($resultados);

$conexao->close();
?>