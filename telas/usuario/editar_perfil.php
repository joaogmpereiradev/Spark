<?php
require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/csrf.php';

$idUsuarioLogado = (int) $_SESSION['id_usuario'];
$url_base = BASE_URL;

$stmt = $conn->prepare('SELECT nome, username, email, avatar_path FROM Usuario WHERE idUsuario = ? LIMIT 1');
$stmt->bind_param('i', $idUsuarioLogado);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

$nomeAtual = htmlspecialchars($usuario['nome'] ?? '', ENT_QUOTES, 'UTF-8');
$usernameAtual = htmlspecialchars($usuario['username'] ?? '', ENT_QUOTES, 'UTF-8');
$emailAtual = htmlspecialchars($usuario['email'] ?? '', ENT_QUOTES, 'UTF-8');
$avatarPadrao = $url_base . 'uploads/avatars/default_avatar.jpg';
$avatarAtual = !empty($usuario['avatar_path']) ? $usuario['avatar_path'] : 'uploads/avatars/default_avatar.jpg';
$avatarUrl = htmlspecialchars($url_base . ltrim($avatarAtual, '/'), ENT_QUOTES, 'UTF-8');

$processar_edicao_url = $url_base . 'telas/usuario/processar_edicao_perfil.php';
$mensagem = $_SESSION['message'] ?? null;
unset($_SESSION['message']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Spark — Editar Perfil</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body class="spark-app page-editar-perfil">
    <header class="appbar edit-appbar">
        <a class="icon-btn" href="teladeusuario.php" aria-label="Voltar"><i class="fa-solid fa-arrow-left"></i></a>
        <h1>Editar Perfil</h1>

        <div class="profile-edit-section">
            <div class="avatar-container">
                <img class="avatar-large"
                     id="avatarPreview"
                     src="<?php echo $avatarUrl; ?>"
                     alt="Foto do perfil"
                     data-fallback-src="<?php echo htmlspecialchars($avatarPadrao, ENT_QUOTES, 'UTF-8'); ?>" />

                <label for="avatarUpload" class="btn-upload-avatar" title="Alterar foto">
                    <i class="fa-solid fa-camera"></i>
                </label>
            </div>
        </div>
    </header>

    <main class="app-content">
        <?php if ($mensagem): ?>
            <div class="message error" role="alert"><?php echo htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <form id="editProfileForm" action="<?php echo $processar_edicao_url; ?>" method="POST" enctype="multipart/form-data">
            <?php echo spark_csrf_field(); ?>

            <input type="file" id="avatarUpload" name="avatar" accept="image/*" aria-label="Escolher nova foto de perfil">

            <div class="form-field-group">
                <label for="nome">Nome</label>
                <input type="text" id="nome" name="nome" value="<?php echo $nomeAtual; ?>" required>
            </div>

            <div class="form-field-group">
                <label for="username">Nome de Usuário</label>
                <input type="text" id="username" name="username" value="<?php echo $usernameAtual; ?>" required>
            </div>

            <div class="form-field-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" value="<?php echo $emailAtual; ?>" readonly>
            </div>

            <button type="submit" class="btn-primary-large">Salvar Alterações</button>
        </form>
    </main>

    <script src="editar_perfil.js"></script>

    <nav class="bottombar">
        <a class="nav-btn" href="<?php echo $url_base; ?>telas/perfil/perfil.php" aria-label="Perfil e amigos">
            <i class="fa-solid fa-users"></i>
        </a>
        <a class="nav-btn" href="<?php echo $url_base; ?>telas/atividades/atividades.php" aria-label="Atividades">
            <i class="fa-solid fa-person-walking"></i>
        </a>
        <a class="nav-btn" href="<?php echo $url_base; ?>telas/principal/telaprincipal.php" aria-label="Início">
            <i class="fa-solid fa-house"></i>
        </a>
        <a class="nav-btn" href="<?php echo $url_base; ?>telas/favoritos/index.php" aria-label="Favoritos">
            <i class="fa-solid fa-star"></i>
        </a>
        <span class="nav-btn active" aria-label="Minha conta" aria-current="page">
            <i class="fa-solid fa-user"></i>
        </span>
    </nav>
</body>
</html>
