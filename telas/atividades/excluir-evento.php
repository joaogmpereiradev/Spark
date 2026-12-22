<?php
date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/csrf.php';

$url_base = BASE_URL;
$idUsuarioLogado = (int) $_SESSION['id_usuario'];

spark_csrf_exigir();

$idEvento = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$idEvento) {
    $_SESSION['mensagem_erro'] = 'ID do evento inválido.';
    header('Location: ' . $url_base . 'telas/atividades/atividades.php?aba=meus-eventos');
    exit;
}

try {
    $stmt_check = $conexao->prepare('SELECT idUsuario FROM Evento WHERE idEvento = ?');
    $stmt_check->bind_param('i', $idEvento);
    $stmt_check->execute();
    $resultado_check = $stmt_check->get_result();

    if ($resultado_check->num_rows === 0) {
        $stmt_check->close();
        throw new RuntimeException('Evento não encontrado.');
    }

    $evento = $resultado_check->fetch_assoc();
    $stmt_check->close();

    if ((int) $evento['idUsuario'] !== $idUsuarioLogado) {
        throw new RuntimeException('Sem permissão para excluir este evento.');
    }

    $conexao->begin_transaction();

    $stmt_participantes = $conexao->prepare('DELETE FROM Participantes WHERE idEvento = ?');
    $stmt_participantes->bind_param('i', $idEvento);
    $stmt_participantes->execute();
    $stmt_participantes->close();

    $stmt_avaliacoes = $conexao->prepare('DELETE FROM Avaliacao_evento WHERE idEvento = ?');
    $stmt_avaliacoes->bind_param('i', $idEvento);
    $stmt_avaliacoes->execute();
    $stmt_avaliacoes->close();

    $stmt_delete = $conexao->prepare('DELETE FROM Evento WHERE idEvento = ?');
    $stmt_delete->bind_param('i', $idEvento);
    $stmt_delete->execute();
    $stmt_delete->close();

    $conexao->commit();
    $_SESSION['mensagem_sucesso'] = 'Evento excluído com sucesso!';
} catch (Throwable $e) {
    if ($conexao->in_transaction) {
        $conexao->rollback();
    }
    error_log('Erro ao excluir evento ID ' . $idEvento . ': ' . $e->getMessage());
    $_SESSION['mensagem_erro'] = 'Não foi possível excluir o evento.';
} finally {
    $conexao->close();
}

header('Location: ' . $url_base . 'telas/atividades/atividades.php?aba=meus-eventos');
exit;
