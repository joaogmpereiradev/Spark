<?php
require_once __DIR__ . '/../../auth/verificacao.php';

$url_base = BASE_URL;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Spark — Suporte</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body class="spark-app page-contato">
    <header class="appbar">
        <a class="icon-btn" href="<?php echo $url_base; ?>telas/usuario/teladeusuario.php" aria-label="Voltar">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <h1>Posso Ajudar?</h1>

        <div class="profile-edit-section">
            <div class="avatar-container">
                <div class="avatar-contact avatar-contact-icon" aria-hidden="true">
                    <i class="fa-solid fa-headset"></i>
                </div>
            </div>
        </div>
    </header>

    <main class="app-content">
        <section class="contact-info">
            <h2>Informações de Contato</h2>

            <div class="contact-item">
                <p class="label">E-mail</p>
                <p class="value">
                    <i class="fas fa-envelope icon"></i>
                    <a href="mailto:contato@spark.com.br">contato@spark.com.br</a>
                </p>
            </div>

            <div class="contact-item">
                <p class="label">Atendimento</p>
                <p class="value">
                    <i class="fas fa-circle-info icon"></i>
                    <span>Dúvidas, sugestões e relatos de problemas</span>
                </p>
            </div>
        </section>
    </main>

    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Spark. Todos os direitos reservados.</p>
    </footer>
</body>
</html>
