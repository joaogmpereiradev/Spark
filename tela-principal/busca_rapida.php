<?php
// Desativa a exibição de erros na tela para não quebrar o JSON
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../conexao.php';

$termo = "";
if (isset($_GET['termo'])) {
    $termo = $conexao->real_escape_string($_GET['termo']);
}

$resultados = [];

if (!empty($termo)) {
    // MUDANÇA AQUI: Usamos LOWER() para ignorar maiúsculas/minúsculas
    $sql = "
        SELECT idEvento, nome 
        FROM Evento 
        WHERE (LOWER(nome) LIKE LOWER('%$termo%')) 
        AND TIMESTAMP(dia, horario_termino) >= NOW()
        LIMIT 5
    ";

    $query = $conexao->query($sql);

    if ($query && $query->num_rows > 0) {
        while ($row = $query->fetch_assoc()) {
            $resultados[] = $row;
        }
    }
}

echo json_encode($resultados);

$conexao->close();
?>