<?php
require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/csrf.php';

$url_base = BASE_URL;
$processar_alteracao_url = $url_base . 'telas/usuario/processar_alteracao_senha.php';

$erro = $_SESSION['error_message'] ?? null;
$mensagem = $_SESSION['message'] ?? null;
unset($_SESSION['error_message'], $_SESSION['message']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Spark — Alterar Senha</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body class="spark-app page-alterar-senha">
    <header class="appbar">
        <a class="icon-btn" href="<?php echo $url_base; ?>telas/usuario/teladeusuario.php" aria-label="Voltar">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <h1>Alterar Senha</h1>
        <div class="header-spacer"></div>
    </header>

    <main class="app-content">
        <form action="<?php echo $processar_alteracao_url; ?>" method="POST">
            <?php echo spark_csrf_field(); ?>

            <?php if ($erro): ?>
                <div class="message error" role="alert"><?php echo htmlspecialchars($erro, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <?php if ($mensagem): ?>
                <div class="message success" role="status"><?php echo htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <div class="form-field-group">
                <label for="senha_atual">Senha Atual</label>
                <input type="password" id="senha_atual" name="senha_atual" autocomplete="current-password" required>
            </div>

            <div class="form-field-group">
                <label for="nova_senha">Nova Senha</label>
                <input type="password" id="nova_senha" name="nova_senha" minlength="6" autocomplete="new-password" required>
            </div>

            <div class="form-field-group">
                <label for="confirmar_senha">Confirmar Nova Senha</label>
                <input type="password" id="confirmar_senha" name="confirmar_senha" minlength="6" autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn-primary-large">Alterar Senha</button>
        </form>
    </main>
</body>
</html>
