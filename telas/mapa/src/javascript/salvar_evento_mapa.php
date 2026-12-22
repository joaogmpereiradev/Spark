<?php
while (ob_get_level()) {
    ob_end_clean();
}
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/../../../../includes/csrf.php';
spark_csrf_exigir(true);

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
    ob_start();
    require_once __DIR__ . '/../../../../auth/verificacao.php';
    ob_end_clean();

    if (!isset($_SESSION['id_usuario'])) {
        throw new RuntimeException('Sessão expirada.');
    }

    $idUsuario = (int) $_SESSION['id_usuario'];

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Método de requisição inválido.');
    }

    require_once __DIR__ . '/../../../../includes/conexao.php';

    $titulo = trim($_POST['event_title'] ?? '');
    $descricao = trim($_POST['event_description'] ?? '');
    $datetime = trim($_POST['event_date'] ?? '');
    $endereco = trim($_POST['event_location'] ?? '');
    $nomeParque = trim($_POST['park_name'] ?? '');
    $cep = trim($_POST['park_cep'] ?? '');
    $placeId = trim($_POST['park_place_id'] ?? '');

    if (!$titulo || !$descricao || !$datetime || !$nomeParque) {
        throw new InvalidArgumentException('Preencha todos os campos obrigatórios: Título, Descrição, Data/Hora e Nome do Parque.');
    }

    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        throw new InvalidArgumentException('Data do evento inválida.');
    }

    $data = date('Y-m-d', $timestamp);
    $horaInicio = date('H:i:s', $timestamp);
    $horaTermino = date('H:i:s', strtotime('+2 hours', $timestamp));

    $idParque = null;

    if ($placeId !== '') {
        $stmt = $conexao->prepare('SELECT idParque FROM Parque WHERE place_id = ?');
        $stmt->bind_param('s', $placeId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $idParque = (int) $res->fetch_assoc()['idParque'];
        }
        $stmt->close();
    }

    if (!$idParque) {
        $stmt = $conexao->prepare('SELECT idParque FROM Parque WHERE nome = ?');
        $stmt->bind_param('s', $nomeParque);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $idParque = (int) $res->fetch_assoc()['idParque'];
        }
        $stmt->close();
    }

    if (!$idParque) {
        $stmt = $conexao->prepare('INSERT INTO Parque (nome, endereco, cep, place_id) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $nomeParque, $endereco, $cep, $placeId);
        $stmt->execute();
        $idParque = (int) $conexao->insert_id;
        $stmt->close();
    } elseif ($placeId !== '') {
        $stmt = $conexao->prepare('SELECT place_id FROM Parque WHERE idParque = ?');
        $stmt->bind_param('i', $idParque);
        $stmt->execute();
        $res = $stmt->get_result();
        $placeIdAtual = $res->fetch_assoc()['place_id'] ?? null;
        $stmt->close();

        if (empty($placeIdAtual)) {
            $stmt = $conexao->prepare('UPDATE Parque SET place_id = ? WHERE idParque = ?');
            $stmt->bind_param('si', $placeId, $idParque);
            $stmt->execute();
            $stmt->close();
        }
    }

    $stmt = $conexao->prepare(
        'INSERT INTO Evento (idUsuario, idParque, nome, descricao, dia, horario_inicio, horario_termino) VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('iisssss', $idUsuario, $idParque, $titulo, $descricao, $data, $horaInicio, $horaTermino);
    $stmt->execute();
    $idEvento = (int) $conexao->insert_id;
    $stmt->close();

    $stmt = $conexao->prepare(
        "INSERT INTO Participantes (idEvento, idUsuario, status, dataInscricao) VALUES (?, ?, 'inscrito', NOW()) ON DUPLICATE KEY UPDATE status='inscrito'"
    );
    $stmt->bind_param('ii', $idEvento, $idUsuario);
    $stmt->execute();
    $stmt->close();

    $conexao->close();

    sendJson(true, 'Evento criado com sucesso!', ['idEvento' => $idEvento]);
} catch (InvalidArgumentException $e) {
    sendJson(false, $e->getMessage());
} catch (Throwable $e) {
    error_log('Erro ao salvar evento (Usuário ID: ' . ($idUsuario ?? 'N/A') . '): ' . $e->getMessage());
    sendJson(false, 'Falha ao criar o evento.');
}
