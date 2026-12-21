<?php
session_start();
if (!isset($_SESSION['id_usuario'])) { die("Acesso negado."); }

require_once __DIR__ . '/../../includes/upload.php';
require_once __DIR__ . '/../../includes/csrf.php';

spark_csrf_exigir();

$idUsuario = $_SESSION['id_usuario'];
$idEvento = $_POST['idEvento'];
$nota = $_POST['nota'];
$comentario = $_POST['comentario'];
$imagem_path = null;

// Lógica de Upload da Imagem
if (isset($_FILES['imagemAvaliacao']) && $_FILES['imagemAvaliacao']['error'] === UPLOAD_ERR_OK) {
    $diretorio_uploads = __DIR__ . '/../../uploads/avaliacoes/';
    if (!is_dir($diretorio_uploads)) { @mkdir($diretorio_uploads, 0777, true); }
    
    $validacao = spark_validar_upload_imagem($_FILES['imagemAvaliacao']);
    if (!$validacao['ok']) {
        header("Location: tela-evento.php?id=" . $idEvento . "&status=erro_upload");
        exit();
    }

    $extensao = $validacao['extensao'];
    $nome_unico = uniqid('avaliacao_', true) . '.' . $extensao;
    $caminho_completo = $diretorio_uploads . $nome_unico;

    if (move_uploaded_file($_FILES['imagemAvaliacao']['tmp_name'], $caminho_completo)) {
        $imagem_path = "uploads/avaliacoes/" . $nome_unico;
    }
}

// Conexão e Transação no Banco
require_once __DIR__ . '/../../includes/conexao.php';
$conexao->begin_transaction();
try {
    // 1. Insere a avaliação na nova tabela
    $stmt_av = $conexao->prepare("INSERT INTO Avaliacao_evento (idEvento, idUsuario, nota, comentario, imagem_path) VALUES (?, ?, ?, ?, ?)");
    $stmt_av->bind_param("iiiss", $idEvento, $idUsuario, $nota, $comentario, $imagem_path);
    $stmt_av->execute();
    $stmt_av->close();

    // 2. Atualiza o status na tabela Participantes para 'participou'
    $stmt_up = $conexao->prepare("UPDATE Participantes SET status = 'participou', dataParticipacao = CURDATE() WHERE idUsuario = ? AND idEvento = ?");
    $stmt_up->bind_param("ii", $idUsuario, $idEvento);
    $stmt_up->execute();
    $stmt_up->close();

    $conexao->commit();
    header("Location: tela-evento.php?id=" . $idEvento . "&status=avaliado");

} catch (mysqli_sql_exception $exception) {
    $conexao->rollback();
    header("Location: tela-evento.php?id=" . $idEvento . "&status=erro_avaliacao");
}

$conexao->close();
exit();

?>
