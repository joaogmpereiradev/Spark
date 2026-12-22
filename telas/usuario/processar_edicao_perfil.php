<?php
require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/upload.php';
require_once __DIR__ . '/../../includes/csrf.php';

$url_base = BASE_URL;
$idUsuarioLogado = (int) $_SESSION['id_usuario'];
$editarUrl = $url_base . 'telas/usuario/editar_perfil.php';
$contaUrl = $url_base . 'telas/usuario/teladeusuario.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $editarUrl);
    exit;
}

spark_csrf_exigir();

$nome = trim((string) ($_POST['nome'] ?? ''));
$username = trim((string) ($_POST['username'] ?? ''));

if ($nome === '' || $username === '') {
    $_SESSION['message'] = 'Preencha o nome e o nome de usuário.';
    header('Location: ' . $editarUrl);
    exit;
}

if (preg_match('/\s/', $username) || strlen($username) > 30) {
    $_SESSION['message'] = 'O nome de usuário não pode conter espaços nem ultrapassar 30 caracteres.';
    header('Location: ' . $editarUrl);
    exit;
}

$avatar_path = null;
$novoAvatarFisico = null;

if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $target_dir = dirname(__DIR__, 2) . '/uploads/avatars/';

    if (!is_dir($target_dir) && !mkdir($target_dir, 0755, true) && !is_dir($target_dir)) {
        $_SESSION['message'] = 'Não foi possível preparar o diretório de avatares.';
        header('Location: ' . $editarUrl);
        exit;
    }

    $validacao = spark_validar_upload_imagem($_FILES['avatar']);
    if (!$validacao['ok']) {
        $_SESSION['message'] = $validacao['erro'];
        header('Location: ' . $editarUrl);
        exit;
    }

    $new_file_name = 'avatar_' . bin2hex(random_bytes(8)) . '.' . $validacao['extensao'];
    $target_file = $target_dir . $new_file_name;

    if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $target_file)) {
        $_SESSION['message'] = 'Erro ao salvar a imagem enviada.';
        header('Location: ' . $editarUrl);
        exit;
    }

    $avatar_path = 'uploads/avatars/' . $new_file_name;
    $novoAvatarFisico = $target_file;

    $stmt_old = $conn->prepare('SELECT avatar_path FROM Usuario WHERE idUsuario = ? LIMIT 1');
    $stmt_old->bind_param('i', $idUsuarioLogado);
    $stmt_old->execute();
    $old_avatar_data = $stmt_old->get_result()->fetch_assoc();
    $stmt_old->close();

    if ($old_avatar_data && !empty($old_avatar_data['avatar_path'])) {
        $old_relative = ltrim((string) $old_avatar_data['avatar_path'], '/\\');
        $old_basename = basename($old_relative);
        $old_avatar_full_path = $target_dir . $old_basename;

        if (
            strpos($old_relative, 'uploads/avatars/') === 0
            && strpos($old_basename, 'default_avatar') === false
            && is_file($old_avatar_full_path)
        ) {
            @unlink($old_avatar_full_path);
        }
    }
}

if ($avatar_path !== null) {
    $stmt = $conn->prepare('UPDATE Usuario SET nome = ?, username = ?, avatar_path = ? WHERE idUsuario = ?');
    $stmt->bind_param('sssi', $nome, $username, $avatar_path, $idUsuarioLogado);
} else {
    $stmt = $conn->prepare('UPDATE Usuario SET nome = ?, username = ? WHERE idUsuario = ?');
    $stmt->bind_param('ssi', $nome, $username, $idUsuarioLogado);
}

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    $_SESSION['message'] = 'Perfil atualizado com sucesso!';
    header('Location: ' . $contaUrl);
    exit;
}

spark_log('error', 'perfil.edicao.falha', ['erro' => $stmt->error]);
$stmt->close();
$conn->close();

if ($novoAvatarFisico && is_file($novoAvatarFisico)) {
    @unlink($novoAvatarFisico);
}

$_SESSION['message'] = 'Não foi possível atualizar o perfil. Tente novamente.';
header('Location: ' . $editarUrl);
exit;
