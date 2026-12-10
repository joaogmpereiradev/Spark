<?php
require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Sem e-mail confirmado não há o que redefinir.
if (empty($_SESSION['recuperacao_id'])) {
    header('Location: esqueciSenha.html');
    exit();
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    spark_csrf_exigir();

    $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
    $confirmar_senha = isset($_POST['confirmar_senha']) ? $_POST['confirmar_senha'] : '';

    if (strlen($senha) < 6) {
        $erro = 'A senha deve ter pelo menos 6 caracteres.';
    } elseif ($senha !== $confirmar_senha) {
        $erro = 'As senhas não coincidem.';
    } else {
        $hash = password_hash($senha, PASSWORD_DEFAULT);
        $idUsuario = (int) $_SESSION['recuperacao_id'];

        $stmt = $conn->prepare("UPDATE Usuario SET senha = ? WHERE idUsuario = ?");
        $stmt->bind_param('si', $hash, $idUsuario);
        $stmt->execute();

        unset($_SESSION['recuperacao_id'], $_SESSION['recuperacao_email']);

        header('Location: ../formulario-cadastro-login/formulario-login/login.php?senha=alterada');
        exit();
    }
}

$email_recuperacao = isset($_SESSION['recuperacao_email']) ? $_SESSION['recuperacao_email'] : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="styles/styles.css">
    <title>Redefinir Senha</title>
    <style>
        .feedback-erro {
            color: #D32F2F;
            background-color: #FFCDD2;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            font-size: 14px;
            font-weight: 500;
        }
        .texto-ajuda {
            font-size: 13px;
            color: #555;
            text-align: center;
        }
    </style>
</head>
<body>
    <main id="form_container">
        <div id="form_header">
            <h1 id="form_title" style="font-size: 20pt;">Redefinir Senha</h1>
            <button class="btn-default" onclick="window.location.href='../formulario-cadastro-login/formulario-login/login.php'">
                <i class="fa-solid fa-right-to-bracket"></i>
            </button>
        </div>

        <form action="redefinir-senha.php" id="form" method="POST">
            <?php echo spark_csrf_field(); ?>
            <div id="input_container">
                <?php if ($email_recuperacao !== ''): ?>
                    <p class="texto-ajuda">
                        Definindo nova senha para <strong><?php echo htmlspecialchars($email_recuperacao); ?></strong>
                    </p>
                <?php endif; ?>

                <div class="input-box">
                    <label for="senha" class="form-label">Nova senha</label>
                    <div class="input-field">
                        <input
                            type="password"
                            name="senha"
                            id="senha"
                            class="form-control"
                            placeholder="Mínimo de 6 caracteres"
                            minlength="6"
                            required
                        >
                        <i class="fa-solid fa-lock"></i>
                    </div>
                </div>

                <div class="input-box">
                    <label for="confirmar_senha" class="form-label">Confirmar nova senha</label>
                    <div class="input-field">
                        <input
                            type="password"
                            name="confirmar_senha"
                            id="confirmar_senha"
                            class="form-control"
                            placeholder="Repita a nova senha"
                            minlength="6"
                            required
                        >
                        <i class="fa-solid fa-lock"></i>
                    </div>
                </div>

                <?php if ($erro !== ''): ?>
                    <p class="feedback-erro"><?php echo htmlspecialchars($erro); ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn-default">
                <i class="fa-solid fa-check"></i>
                Salvar nova senha
            </button>
        </form>
    </main>
</body>
</html>
