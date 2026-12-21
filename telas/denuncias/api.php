<?php
// =========================================================================
// api.php - Canal de denúncias de avaliações (eventos e parques)
// =========================================================================

while (ob_get_level()) ob_end_clean();
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
date_default_timezone_set('America/Sao_Paulo');

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../../includes/csrf.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    spark_csrf_exigir(true);
}

function sendJson($success, $message, $data = [], $httpStatus = 200) {
    while (ob_get_level()) ob_end_clean();
    http_response_code($httpStatus);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $data), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    require_once __DIR__ . '/../../includes/conexao.php';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJson(false, 'Método não permitido.', [], 405);
    }

    $idUsuario = isset($_SESSION['id_usuario']) ? (int) $_SESSION['id_usuario'] : 0;
    if ($idUsuario <= 0) {
        sendJson(false, 'Faça login para registrar uma denúncia.');
    }

    $action = trim((string) ($_POST['action'] ?? 'create'));
    if ($action !== 'create') {
        sendJson(false, 'Ação inválida.');
    }

    $tipo = trim((string) ($_POST['tipo'] ?? ''));
    $idAvaliacao = (int) ($_POST['id_avaliacao'] ?? 0);
    $motivo = trim((string) ($_POST['motivo'] ?? ''));
    $detalhes = trim((string) ($_POST['detalhes'] ?? ''));

    $tiposPermitidos = ['evento', 'parque'];
    $motivosPermitidos = ['spam', 'ofensa', 'informacao_falsa', 'assedio', 'outro'];

    if (!in_array($tipo, $tiposPermitidos, true)) {
        sendJson(false, 'Tipo de avaliação inválido.');
    }
    if ($idAvaliacao <= 0) {
        sendJson(false, 'Avaliação inválida.');
    }
    if (!in_array($motivo, $motivosPermitidos, true)) {
        sendJson(false, 'Selecione um motivo válido para a denúncia.');
    }
    if (function_exists('mb_strlen') ? mb_strlen($detalhes, 'UTF-8') > 500 : strlen($detalhes) > 500) {
        sendJson(false, 'Os detalhes devem ter no máximo 500 caracteres.');
    }

    // Confirma que a avaliação existe e descobre o autor.
    if ($tipo === 'evento') {
        $stmt = $conn->prepare("SELECT idUsuario FROM Avaliacao_evento WHERE idAvaliacao = ? LIMIT 1");
    } else {
        $stmt = $conn->prepare("SELECT idUsuario FROM Avaliacao_parque WHERE idAvaliacao = ? LIMIT 1");
    }
    $stmt->bind_param('i', $idAvaliacao);
    $stmt->execute();
    $avaliacao = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$avaliacao) {
        sendJson(false, 'Avaliação não encontrada.');
    }
    if ((int) $avaliacao['idUsuario'] === $idUsuario) {
        sendJson(false, 'Você não pode denunciar sua própria avaliação.');
    }

    $stmtDup = $conn->prepare(
        "SELECT idDenuncia FROM Denuncias
         WHERE tipoAvaliacao = ? AND idAvaliacao = ? AND idUsuarioDenunciante = ?
         LIMIT 1"
    );
    $stmtDup->bind_param('sii', $tipo, $idAvaliacao, $idUsuario);
    $stmtDup->execute();
    if ($stmtDup->get_result()->num_rows > 0) {
        $stmtDup->close();
        sendJson(false, 'Você já denunciou esta avaliação.');
    }
    $stmtDup->close();

    $detalhesDb = $detalhes !== '' ? $detalhes : null;
    $stmtInsert = $conn->prepare(
        "INSERT INTO Denuncias (tipoAvaliacao, idAvaliacao, idUsuarioDenunciante, motivo, detalhes)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmtInsert->bind_param('siiss', $tipo, $idAvaliacao, $idUsuario, $motivo, $detalhesDb);

    try {
        $stmtInsert->execute();
    } catch (mysqli_sql_exception $e) {
        if ((int) $e->getCode() === 1062) {
            $stmtInsert->close();
            sendJson(false, 'Você já denunciou esta avaliação.');
        }
        throw $e;
    }

    $idDenuncia = (int) $conn->insert_id;
    $stmtInsert->close();
    $conn->close();

    spark_log('info', 'denuncia.criada', [
        'idDenuncia' => $idDenuncia,
        'tipoAvaliacao' => $tipo,
        'idAvaliacao' => $idAvaliacao,
        'motivo' => $motivo,
    ]);

    sendJson(true, 'Denúncia registrada para análise da moderação.', [
        'idDenuncia' => $idDenuncia,
        'status' => 'pendente'
    ]);
} catch (Throwable $e) {
    error_log('ERRO em denuncias/api.php: ' . $e->getMessage());
    spark_log('error', 'denuncia.erro', ['erro' => $e->getMessage()]);
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
    sendJson(false, 'Não foi possível registrar a denúncia agora.');
}
