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
    require_once __DIR__ . '/../../../../includes/conexao.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $placeId = trim($_GET['place_id'] ?? '');
        if ($placeId === '') {
            throw new InvalidArgumentException('Place ID do parque não fornecido.');
        }

        $likeAddress = '%' . $placeId . '%';
        $stmt = $conexao->prepare('SELECT idParque FROM Parque WHERE place_id = ? OR endereco LIKE ? LIMIT 1');
        $stmt->bind_param('ss', $placeId, $likeAddress);
        $stmt->execute();
        $resultParque = $stmt->get_result();

        if ($resultParque->num_rows === 0) {
            $stmt->close();
            sendJson(true, 'Nenhuma avaliação encontrada para este parque.', [
                'place_id' => $placeId,
                'reviews' => [],
                'count' => 0,
            ]);
        }

        $idParque = (int) $resultParque->fetch_assoc()['idParque'];
        $stmt->close();

        $stmt = $conexao->prepare("
            SELECT ap.idAvaliacao, ap.nota AS rating, ap.comentario AS review_text, ap.created_at,
                   u.idUsuario, u.nome AS user_name, u.avatar_path AS user_photo
            FROM Avaliacao_parque AS ap
            INNER JOIN Usuario AS u ON ap.idUsuario = u.idUsuario
            WHERE ap.idParque = ?
            ORDER BY ap.idAvaliacao DESC
        ");
        $stmt->bind_param('i', $idParque);
        $stmt->execute();
        $result = $stmt->get_result();

        $reviews = [];
        while ($row = $result->fetch_assoc()) {
            if (
                !empty($row['user_photo'])
                && strpos($row['user_photo'], 'http') === false
                && strpos($row['user_photo'], '/') !== 0
            ) {
                $row['user_photo'] = BASE_URL . $row['user_photo'];
            }
            $row['rating'] = (int) $row['rating'];
            $row['idUsuario'] = (int) $row['idUsuario'];
            $row['idAvaliacao'] = (int) $row['idAvaliacao'];
            $reviews[] = $row;
        }
        $stmt->close();

        sendJson(true, 'Avaliações carregadas com sucesso.', [
            'place_id' => $placeId,
            'id_parque' => $idParque,
            'reviews' => $reviews,
            'count' => count($reviews),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Método de requisição não suportado.');
    }

    if (empty($_SESSION['id_usuario'])) {
        throw new RuntimeException('Você deve estar logado para avaliar um parque.');
    }

    $idUsuario = (int) $_SESSION['id_usuario'];
    $placeId = trim($_POST['place_id'] ?? '');
    $rating = (int) ($_POST['rating'] ?? 0);
    $reviewText = trim($_POST['review_text'] ?? '');
    $parkName = trim($_POST['park_name'] ?? '');
    $parkAddress = trim($_POST['park_address'] ?? '');
    $parkCep = trim($_POST['park_cep'] ?? '');

    if ($placeId === '') {
        throw new InvalidArgumentException('Place ID do parque não fornecido.');
    }
    if ($rating < 1 || $rating > 5) {
        throw new InvalidArgumentException('Classificação deve estar entre 1 e 5 estrelas.');
    }
    if (strlen($reviewText) < 10) {
        throw new InvalidArgumentException('A avaliação deve ter pelo menos 10 caracteres.');
    }

    $idParque = null;

    $stmt = $conexao->prepare('SELECT idParque FROM Parque WHERE place_id = ? LIMIT 1');
    $stmt->bind_param('s', $placeId);
    $stmt->execute();
    $resultBusca = $stmt->get_result();
    if ($resultBusca->num_rows > 0) {
        $idParque = (int) $resultBusca->fetch_assoc()['idParque'];
    }
    $stmt->close();

    if (!$idParque) {
        $likeAddress = '%' . $placeId . '%';
        $stmt = $conexao->prepare('SELECT idParque FROM Parque WHERE cep = ? OR endereco LIKE ? LIMIT 1');
        $stmt->bind_param('ss', $parkCep, $likeAddress);
        $stmt->execute();
        $resultBusca = $stmt->get_result();

        if ($resultBusca->num_rows > 0) {
            $idParque = (int) $resultBusca->fetch_assoc()['idParque'];
            $stmt->close();

            $stmt = $conexao->prepare('UPDATE Parque SET place_id = ? WHERE idParque = ?');
            $stmt->bind_param('si', $placeId, $idParque);
            $stmt->execute();
            $stmt->close();
        } else {
            $stmt->close();

            $stmt = $conexao->prepare('INSERT INTO Parque (nome, endereco, cep, place_id) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $parkName, $parkAddress, $parkCep, $placeId);
            $stmt->execute();
            $idParque = (int) $conexao->insert_id;
            $stmt->close();
        }
    }

    $stmt = $conexao->prepare('SELECT idAvaliacao FROM Avaliacao_parque WHERE idParque = ? AND idUsuario = ?');
    $stmt->bind_param('ii', $idParque, $idUsuario);
    $stmt->execute();
    $result = $stmt->get_result();
    $avaliacaoExistente = $result->num_rows > 0;
    $stmt->close();

    if ($avaliacaoExistente) {
        $stmt = $conexao->prepare('UPDATE Avaliacao_parque SET nota = ?, comentario = ? WHERE idParque = ? AND idUsuario = ?');
        $stmt->bind_param('isii', $rating, $reviewText, $idParque, $idUsuario);
        $stmt->execute();
        $stmt->close();
        $message = 'Sua avaliação foi atualizada com sucesso!';
    } else {
        $stmt = $conexao->prepare('INSERT INTO Avaliacao_parque (idUsuario, idParque, nota, comentario) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('iiis', $idUsuario, $idParque, $rating, $reviewText);
        $stmt->execute();
        $stmt->close();
        $message = 'Avaliação enviada com sucesso!';
    }

    sendJson(true, $message, [
        'place_id' => $placeId,
        'id_parque' => $idParque,
        'rating' => $rating,
    ]);
} catch (InvalidArgumentException $e) {
    sendJson(false, $e->getMessage());
} catch (Throwable $e) {
    error_log('Erro em park_reviews.php: ' . $e->getMessage());
    if (isset($conexao)) {
        $conexao->close();
    }
    sendJson(false, 'Falha na operação de avaliações.');
}
