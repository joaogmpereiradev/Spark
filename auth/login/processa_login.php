<?php
// Inicia a sessão no topo de tudo!
session_start();

// Detalhes de conexão centralizados em /conexao.php
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/csrf.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    spark_csrf_exigir();

    $email = trim($_POST['email']);
    $senha_digitada = $_POST['password'];

    // Busca o usuário pelo e-mail
    $sql = "SELECT idUsuario, nome, senha FROM Usuario WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Verifica se encontrou algum usuário
    if ($result->num_rows === 1) {
        $usuario = $result->fetch_assoc();
        
        // Verifica se a senha digitada corresponde à senha com hash no banco
        if (password_verify($senha_digitada, $usuario['senha'])) {
            // Login bem-sucedido! Renova a sessão e o token CSRF.
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            $_SESSION['loggedin'] = true;
            $_SESSION['id_usuario'] = $usuario['idUsuario'];
            $_SESSION['nome_usuario'] = $usuario['nome'];

            spark_log('info', 'login.sucesso', ['idUsuario' => (int) $usuario['idUsuario']]);

            // Atualiza o último login (opcional)
            $stmt_update = $conn->prepare("UPDATE Usuario SET ultimo_login = NOW() WHERE idUsuario = ?");
            $stmt_update->bind_param("i", $usuario['idUsuario']);
            $stmt_update->execute();

            // ====================================================================
            // CORREÇÃO APLICADA AQUI: Redireciona para o caminho absoluto correto
            // ====================================================================
            header("Location: " . BASE_URL . "telas/principal/telaprincipal.php");
            exit();

        }
    }
    
    // Se chegou até aqui, o login falhou.
    spark_log('warning', 'login.falha', ['email' => $email]);
    // Redireciona de volta para a página de login com o parâmetro de erro.
    header("Location: login.php?error=1");
    exit();
}

$conn->close();
?>
