<?php
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/csrf.php';

spark_iniciar_sessao();

$token = trim((string) ($_POST['token'] ?? $_GET['token'] ?? ''));
$tokenValido = preg_match('/^[a-f0-9]{64}$/', $token) === 1;

function spark_buscar_recuperacao($conn, $tokenHash)
{
    $stmt = $conn->prepare(
        "SELECT r.idRecuperacao, r.idUsuario, r.expira_em, r.usado_em, u.email
         FROM Recuperacao_senha r
         JOIN Usuario u ON u.idUsuario = r.idUsuario
         WHERE r.token_hash = ?
         LIMIT 1"
    );
    $stmt->bind_param('s', $tokenHash);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

$registro = null;
if ($tokenValido) {
    $registro = spark_buscar_recuperacao($conn, hash('sha256', $token));
}

$linkExpirado = !$registro
    || !empty($registro['usado_em'])
    || strtotime($registro['expira_em']) < time();

if ($linkExpirado) {
    $conn->close();
    header('Location: esqueciSenha.html?erro=token');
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
        $tokenHash = hash('sha256', $token);
        $idUsuario = (int) $registro['idUsuario'];
        $hashSenha = password_hash($senha, PASSWORD_DEFAULT);

        try {
            $conn->begin_transaction();

            // Revalidação com bloqueio evita reutilização concorrente do token.
            $stmtLock = $conn->prepare(
                "SELECT idRecuperacao, idUsuario FROM Recuperacao_senha
                 WHERE token_hash = ? AND usado_em IS NULL AND expira_em >= NOW()
                 LIMIT 1 FOR UPDATE"
            );
            $stmtLock->bind_param('s', $tokenHash);
            $stmtLock->execute();
            $bloqueado = $stmtLock->get_result()->fetch_assoc();
            $stmtLock->close();

            if (!$bloqueado || (int) $bloqueado['idUsuario'] !== $idUsuario) {
                $conn->rollback();
                $conn->close();
                header('Location: esqueciSenha.html?erro=token');
                exit();
            }

            $stmtSenha = $conn->prepare("UPDATE Usuario SET senha = ? WHERE idUsuario = ?");
            $stmtSenha->bind_param('si', $hashSenha, $idUsuario);
            $stmtSenha->execute();
            $stmtSenha->close();

            $stmtUsa = $conn->prepare("UPDATE Recuperacao_senha SET usado_em = NOW() WHERE idUsuario = ? AND usado_em IS NULL");
            $stmtUsa->bind_param('i', $idUsuario);
            $stmtUsa->execute();
            $stmtUsa->close();

            $conn->commit();
            spark_log('info', 'password_reset.concluido', ['idUsuario' => $idUsuario]);
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('Erro ao redefinir senha: ' . $e->getMessage());
            spark_log('error', 'password_reset.erro_redefinir', ['idUsuario' => $idUsuario, 'erro' => $e->getMessage()]);
            $erro = 'Não foi possível redefinir a senha agora. Tente novamente.';
        }

        if ($erro === '') {
            $conn->close();
            header('Location: ../login/login.php?senha=alterada');
            exit();
        }
    }
}

$email_recuperacao = isset($registro['email']) ? (string) $registro['email'] : '';
$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <link rel="stylesheet" href="../../assets/css/tokens.css">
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
            <button type="button" class="btn-default" aria-label="Voltar para o login" onclick="window.location.href='../login/login.php'">
                <i class="fa-solid fa-right-to-bracket"></i>
            </button>
        </div>

        <form action="redefinir-senha.php" id="form" method="POST">
            <?php echo spark_csrf_field(); ?>
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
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
