<?php
require_once __DIR__ . '/../../auth/verificacao.php';

$idUsuarioLogado = $_SESSION['id_usuario'];

require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/csrf.php';
// Buscar dados do usuário para pré-preencher o formulário
$stmt = $conexao->prepare("SELECT nome, username, email, avatar_path FROM Usuario WHERE idUsuario = ?");
$stmt->bind_param("i", $idUsuarioLogado);
$stmt->execute();
$resultado = $stmt->get_result();
$usuario = $resultado->fetch_assoc();

$stmt->close();
$conexao->close();

$nomeAtual = htmlspecialchars($usuario['nome'] ?? '');
$usernameAtual = htmlspecialchars($usuario['username'] ?? '');
$emailAtual = htmlspecialchars($usuario['email'] ?? '');
$avatarAtual = !empty($usuario['avatar_path']) ? $usuario['avatar_path'] : 'uploads/avatars/default_avatar.jpg';

// ====================================================================================
// DEFINA A SUA URL BASE CORRETA AQUI
require_once __DIR__ . '/../../includes/config.php';
$url_base = BASE_URL;
// ====================================================================================

$processar_edicao_url = $url_base . 'telas/usuario/processar_edicao_perfil.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <link rel="stylesheet" href="../../assets/css/tokens.css">
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Spark — Editar Perfil</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $url_base; ?>assets/css/style.css" />
    <link rel="stylesheet" href="<?php echo $url_base; ?>telas/usuario/editar_perfil.css" />
</head>
<body>
    <header class="appbar edit-appbar">
        <button class="icon-btn" onclick="window.history.back()" aria-label="Voltar"><i class="fa-solid fa-arrow-left"></i></button>
        <h1>Editar Perfil</h1>

        <div class="profile-edit-section">
            <div class="avatar-container"> 
                <!-- CORREÇÃO AQUI: Adicionado onerror para garantir que a imagem padrão apareça se a do usuário falhar -->
                <img class="avatar-large" 
                     id="avatarPreview" 
                     src="<?php echo $url_base . $avatarAtual; ?>" 
                     alt="Foto do perfil" 
                     onerror="this.onerror=null; this.src='<?php echo $url_base; ?>uploads/avatars/default_avatar.jpg';" />
                
                <label for="avatarUpload" class="btn-upload-avatar">
                    <i class="fa-solid fa-camera"></i>
                </label>
            </div>
        </div>
    </header>

    <main class="app-content">
        <form id="editProfileForm" action="<?php echo $processar_edicao_url; ?>" method="POST" enctype="multipart/form-data">
            <?php echo spark_csrf_field(); ?>

            <input type="file" id="avatarUpload" name="avatar" accept="image/*" aria-label="Escolher nova foto de perfil" style="display: none;">
            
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
    
    <script>
        // Pré-visualização da imagem
        document.getElementById('avatarUpload').addEventListener('change', function(event) {
            const [file] = event.target.files;
            if (file) {
                document.getElementById('avatarPreview').src = URL.createObjectURL(file);
            }
        });
    </script>

    <nav class="bottombar">
        <!-- Ajustado para .php para manter consistência -->
        <button class="nav-btn" aria-label="Perfil e amigos" onclick="window.location.href='<?php echo $url_base; ?>telas/perfil/perfil.php'">
            <i class="fa-solid fa-users"></i>
        </button>
        <button class="nav-btn" aria-label="Atividades" onclick="window.location.href='<?php echo $url_base; ?>telas/atividades/atividades.php'">
            <i class="fa-solid fa-person-walking"></i>
        </button>
        <button class="nav-btn" aria-label="Início" onclick="window.location.href='<?php echo $url_base; ?>telas/principal/telaprincipal.php'">
            <i class="fa-solid fa-house"></i>
        </button>
        <button class="nav-btn" aria-label="Favoritos" onclick="window.location.href='<?php echo $url_base; ?>telas/favoritos/index.php'">
            <i class="fa-solid fa-star"></i>
        </button>
        <button class="nav-btn active" aria-label="Minha conta" aria-current="page">
            <i class="fa-solid fa-user"></i>
        </button>
    </nav>
</body>
</html>
