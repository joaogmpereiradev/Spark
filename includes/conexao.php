<?php
// Configuração global (BASE_URL) e detalhes de conexão com o banco de dados
require_once __DIR__ . '/config.php';

// Credenciais do banco. Variáveis de ambiente têm prioridade; os valores
// padrão mantêm o funcionamento local no XAMPP (root sem senha).
$servername = getenv('SPARK_DB_HOST');
$username = getenv('SPARK_DB_USER');
$password = getenv('SPARK_DB_PASS');
$dbname = getenv('SPARK_DB_NAME');
$port_env = getenv('SPARK_DB_PORT');

$servername = ($servername !== false && $servername !== '') ? $servername : 'localhost';
$username = ($username !== false && $username !== '') ? $username : 'root';
$password = ($password !== false) ? $password : '';
$dbname = ($dbname !== false && $dbname !== '') ? $dbname : 'Spark';
$port = ($port_env !== false && $port_env !== '') ? (int) $port_env : 3306;

// Cria a conexão
try {
    $conn = new mysqli($servername, $username, $password, $dbname, $port);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $excecao) {
    error_log('Falha ao conectar ao banco de dados: ' . $excecao->getMessage());
    if (PHP_SAPI !== 'cli') {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    exit('Não foi possível conectar ao banco de dados.');
}

// Alias usado por páginas que já utilizavam a variável $conexao
$conexao = $conn;
