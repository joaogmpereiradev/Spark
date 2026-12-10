<?php
// Configuração global (BASE_URL) e detalhes de conexão com o banco de dados
require_once __DIR__ . '/config.php';
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "Spark";

// Cria a conexão
$conn = new mysqli($servername, $username, $password, $dbname);

// Verifica a conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// Garante acentuação correta em todas as páginas
$conn->set_charset("utf8mb4");

// Alias usado por páginas que já utilizavam a variável $conexao
$conexao = $conn;

?>
