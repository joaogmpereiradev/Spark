<?php require_once __DIR__ . '/../../includes/csrf.php'; ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="stylesheet" href="../../assets/css/tokens.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Estilo para a mensagem de erro */
        .error-message {
            color: #D32F2F; /* Vermelho escuro */
            background-color: #FFCDD2; /* Fundo vermelho claro */
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 20px; /* Espaço antes do botão */
        }
        .success-message {
            color: #1B5E20;
            background-color: #C8E6C9;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div id="form_container">
        <div id="form_header">
            <h1 id="form_title">Login</h1>
        </div>
        <form id="form" action="processa_login.php" method="POST">
            <?php echo spark_csrf_field(); ?>
            <div id="input_container">
                <div class="input-box">
                    <label class="form-label" for="email">E-mail:</label>
                    <div class="input-field">
                        <input class="form-control" type="email" id="email" name="email" required>
                    </div>
                </div>

                <div class="input-box">
                    <label class="form-label" for="password">Senha:</label>
                    <div class="input-field">
                        <input class="form-control" type="password" id="password" name="password" required>
                    </div>
                </div>
            </div>

            <?php
                // --- NOVO BLOCO PHP PARA EXIBIR O ERRO ---
                // Verifica se a URL contém o parâmetro 'erro=1'
                if (isset($_GET['error']) && $_GET['error'] == 1) {
                    // Se sim, exibe o span com a mensagem de erro
                    echo '<span class="error-message">Usuário ou senha incorretos</span>';
                }

                if (isset($_GET['senha']) && $_GET['senha'] === 'alterada') {
                    echo '<span class="success-message">Senha alterada com sucesso. Faça login com a nova senha.</span>';
                }
            ?>

            <button type="submit" class="btn-default">Entrar</button>

            <p class="mt-3 text-center">
                <a href="../recuperar-senha/esqueciSenha.html">Esqueci minha senha</a>
            </p>

            <p class="mt-3 text-center">
                Ainda não tem conta? <a href="../cadastro-usuario/cadastro-usuario.html">Cadastrar-se</a>
            </p>
        </form>
    </div>
</body>
</html>
