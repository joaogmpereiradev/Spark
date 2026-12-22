<?php require_once __DIR__ . '/../../includes/csrf.php'; ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Spark</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body class="page-login">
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

            <?php if (isset($_GET['error']) && $_GET['error'] === '1'): ?>
                <span class="error-message">Usuário ou senha incorretos.</span>
            <?php endif; ?>

            <?php if (isset($_GET['erro']) && $_GET['erro'] === 'restrito'): ?>
                <span class="error-message">Faça login para continuar.</span>
            <?php endif; ?>

            <?php if (isset($_GET['senha']) && $_GET['senha'] === 'alterada'): ?>
                <span class="success-message">Senha alterada com sucesso. Faça login com a nova senha.</span>
            <?php endif; ?>

            <?php if (isset($_GET['cadastro']) && $_GET['cadastro'] === 'sucesso'): ?>
                <span class="success-message">Cadastro realizado com sucesso. Faça login para continuar.</span>
            <?php endif; ?>

            <button type="submit" class="btn-default">Entrar</button>

            <p class="mt-3 text-center">
                <a href="../recuperar-senha/esqueciSenha.html">Esqueci minha senha</a>
            </p>

            <p class="mt-3 text-center">
                Ainda não tem conta? <a href="../cadastro-usuario/cadastro-usuario.html">Cadastrar-se</a>
            </p>
            <p class="mt-3 text-center">
                É uma instituição? <a href="../cadastro-instituicao/cadastro-instituicao.html">Cadastre-se aqui</a>
            </p>
        </form>
    </div>
</body>
</html>
