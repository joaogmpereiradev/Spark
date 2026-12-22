<?php
require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/upload.php';
require_once __DIR__ . '/../../includes/csrf.php';

spark_csrf_exigir();

$idUsuario = (int) $_SESSION['id_usuario'];
$idEvento = (int) ($_POST['idEvento'] ?? 0);
$nota = (int) ($_POST['nota'] ?? 0);
$comentario = trim((string) ($_POST['comentario'] ?? ''));
$urlEvento = BASE_URL . 'telas/evento/tela-evento.php?id=' . $idEvento;
$imagem_path = null;

if ($idEvento <= 0) {
    header('Location: ' . BASE_URL . 'telas/atividades/atividades.php');
    exit;
}

if ($nota < 1 || $nota > 5) {
    header('Location: ' . $urlEvento . '&status=erro_avaliacao');
    exit;
}

if (isset($_FILES['imagemAvaliacao']) && $_FILES['imagemAvaliacao']['error'] !== UPLOAD_ERR_NO_FILE) {
    $diretorio_uploads = __DIR__ . '/../../uploads/avaliacoes/';
    if (!is_dir($diretorio_uploads) && !mkdir($diretorio_uploads, 0775, true) && !is_dir($diretorio_uploads)) {
        header('Location: ' . $urlEvento . '&status=erro_upload');
        exit;
    }

    $validacao = spark_validar_upload_imagem($_FILES['imagemAvaliacao']);
    if (!$validacao['ok']) {
        header('Location: ' . $urlEvento . '&status=erro_upload');
        exit;
    }

    $nome_unico = uniqid('avaliacao_', true) . '.' . $validacao['extensao'];
    if (!move_uploaded_file($_FILES['imagemAvaliacao']['tmp_name'], $diretorio_uploads . $nome_unico)) {
        header('Location: ' . $urlEvento . '&status=erro_upload');
        exit;
    }

    $imagem_path = 'uploads/avaliacoes/' . $nome_unico;
}

$conexao->begin_transaction();

try {
    $stmt_av = $conexao->prepare(
        'INSERT INTO Avaliacao_evento (idEvento, idUsuario, nota, comentario, imagem_path) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt_av->bind_param('iiiss', $idEvento, $idUsuario, $nota, $comentario, $imagem_path);
    $stmt_av->execute();
    $stmt_av->close();

    $stmt_up = $conexao->prepare(
        "UPDATE Participantes SET status = 'participou', dataParticipacao = CURDATE()
         WHERE idUsuario = ? AND idEvento = ?"
    );
    $stmt_up->bind_param('ii', $idUsuario, $idEvento);
    $stmt_up->execute();
    $stmt_up->close();

    $conexao->commit();
    $conexao->close();
    header('Location: ' . $urlEvento . '&status=avaliado');
    exit;
} catch (mysqli_sql_exception $exception) {
    $conexao->rollback();
    error_log('Erro ao registrar avaliação: ' . $exception->getMessage());
    if ($imagem_path !== null) {
        @unlink(__DIR__ . '/../../' . $imagem_path);
    }
    $conexao->close();
    header('Location: ' . $urlEvento . '&status=erro_avaliacao');
    exit;
}
