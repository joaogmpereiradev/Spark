<?php
while (ob_get_level()) {
    ob_end_clean();
}
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('America/Sao_Paulo');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../../includes/csrf.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    spark_csrf_exigir(true);
}

function sendJson($success, $message, $data = [])
{
    while (ob_get_level()) {
        ob_end_clean();
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message,
    ], $data), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_SESSION['id_usuario'])) {
        throw new RuntimeException('É necessário estar logado para votar em amenidades.');
    }

    $idUsuario = isset($_SESSION['id_usuario']) ? (int) $_SESSION['id_usuario'] : null;
    require_once __DIR__ . '/../../../../includes/conexao.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $placeId = trim($_GET['place_id'] ?? '');
        if ($placeId === '') {
            throw new InvalidArgumentException('Place ID do parque não fornecido para consulta.');
        }

        $stmt = $conexao->prepare("
            SELECT a.amenity_name, SUM(pa.votes) AS total_votes
            FROM park_amenities AS pa
            JOIN amenities AS a ON pa.id_amenity = a.id_amenity
            WHERE pa.place_id = ?
            GROUP BY a.amenity_name
            ORDER BY total_votes DESC
        ");
        $stmt->bind_param('s', $placeId);
        $stmt->execute();
        $result = $stmt->get_result();

        $counts = [];
        while ($row = $result->fetch_assoc()) {
            $counts[$row['amenity_name']] = (int) $row['total_votes'];
        }
        $stmt->close();

        sendJson(true, 'Contagem de amenidades carregada com sucesso.', [
            'place_id' => $placeId,
            'counts' => $counts,
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Método de requisição não suportado.');
    }

    $placeId = trim($_POST['park_place_id'] ?? '');
    $amenityName = trim($_POST['amenity_name'] ?? '');
    $action = trim($_POST['action'] ?? '');

    if ($placeId === '' || $amenityName === '' || !in_array($action, ['upvote', 'downvote'], true)) {
        throw new InvalidArgumentException('Dados insuficientes para registrar o voto.');
    }

    $stmt = $conexao->prepare('SELECT id_amenity FROM amenities WHERE amenity_name = ?');
    $stmt->bind_param('s', $amenityName);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 0) {
        $stmt->close();
        throw new InvalidArgumentException("Amenidade '{$amenityName}' não reconhecida.");
    }

    $idAmenity = (int) $res->fetch_assoc()['id_amenity'];
    $stmt->close();

    $voteValue = ($action === 'upvote') ? 1 : -1;

    $stmt = $conexao->prepare("
        INSERT INTO park_amenities (place_id, id_amenity, votes)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE votes = votes + ?
    ");
    $stmt->bind_param('siii', $placeId, $idAmenity, $voteValue, $voteValue);
    $stmt->execute();
    $stmt->close();

    $stmt = $conexao->prepare('SELECT votes FROM park_amenities WHERE place_id = ? AND id_amenity = ?');
    $stmt->bind_param('si', $placeId, $idAmenity);
    $stmt->execute();
    $res = $stmt->get_result();
    $newCount = $res->num_rows > 0 ? (int) $res->fetch_assoc()['votes'] : 0;
    $stmt->close();

    sendJson(true, "Voto registrado com sucesso para '{$amenityName}'.", [
        'amenity_name' => $amenityName,
        'new_count' => $newCount,
    ]);
} catch (InvalidArgumentException $e) {
    sendJson(false, $e->getMessage());
} catch (Throwable $e) {
    error_log('Erro em park_amenities.php (Usuário ID: ' . ($idUsuario ?? 'N/A') . '): ' . $e->getMessage());
    if (isset($conexao)) {
        $conexao->close();
    }
    sendJson(false, 'Falha na operação de amenidades.');
}
