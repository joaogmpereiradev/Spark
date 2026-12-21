<?php
// =========================================================================
// api.php - API JSON de parques favoritos do usuário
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

function sendJson($success, $message, $data = []) {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $data), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    require_once __DIR__ . '/../../includes/conexao.php';

    $idUsuario = isset($_SESSION['id_usuario']) ? (int) $_SESSION['id_usuario'] : 0;
    $method = $_SERVER['REQUEST_METHOD'];

    // GET: status (permite anônimo) ou listagem (exige login)
    if ($method === 'GET') {
        $action = trim($_GET['action'] ?? 'list');

        if ($action === 'status') {
            $placeId = trim($_GET['place_id'] ?? '');
            if ($placeId === '') {
                throw new Exception("Place ID do parque não fornecido.");
            }
            if (strlen($placeId) > 255) {
                throw new Exception("Place ID do parque inválido.");
            }

            if ($idUsuario <= 0) {
                sendJson(true, "Usuário não autenticado.", [
                    "logged_in" => false,
                    "place_id" => $placeId,
                    "is_favorite" => false
                ]);
            }

            $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM Favoritos WHERE idUsuario = ? AND place_id = ?");
            $stmt->bind_param("is", $idUsuario, $placeId);
            $stmt->execute();
            $isFavorite = ((int) $stmt->get_result()->fetch_assoc()['total']) > 0;
            $stmt->close();

            sendJson(true, "Status do favorito carregado.", [
                "logged_in" => true,
                "place_id" => $placeId,
                "is_favorite" => $isFavorite
            ]);
        }

        if ($action !== 'list') {
            throw new Exception("Ação inválida.");
        }

        if ($idUsuario <= 0) {
            throw new Exception("Você precisa estar logado para ver seus favoritos.");
        }

        $stmt = $conn->prepare("
            SELECT idFavorito, place_id, nome, endereco, created_at
            FROM Favoritos
            WHERE idUsuario = ?
            ORDER BY created_at DESC, idFavorito DESC
        ");
        $stmt->bind_param("i", $idUsuario);
        $stmt->execute();
        $result = $stmt->get_result();

        $favoritos = [];
        while ($row = $result->fetch_assoc()) {
            $row['idFavorito'] = (int) $row['idFavorito'];
            $favoritos[] = $row;
        }
        $stmt->close();

        sendJson(true, "Favoritos carregados com sucesso.", [
            "favoritos" => $favoritos,
            "total" => count($favoritos)
        ]);
    }

    if ($method === 'POST') {
        if ($idUsuario <= 0) {
            throw new Exception("Você precisa estar logado para gerenciar favoritos.");
        }

        $action = trim($_POST['action'] ?? 'toggle');
        $placeId = trim($_POST['place_id'] ?? '');
        $nome = trim($_POST['nome'] ?? 'Parque');
        $endereco = trim($_POST['endereco'] ?? '');

        if ($placeId === '') {
            throw new Exception("Place ID do parque não fornecido.");
        }
        if (strlen($placeId) > 255) {
            throw new Exception("Place ID do parque inválido.");
        }
        if (!in_array($action, ['toggle', 'add', 'remove'], true)) {
            throw new Exception("Ação inválida.");
        }

        $stmtExiste = $conn->prepare("SELECT idFavorito FROM Favoritos WHERE idUsuario = ? AND place_id = ? LIMIT 1");
        $stmtExiste->bind_param("is", $idUsuario, $placeId);
        $stmtExiste->execute();
        $existe = $stmtExiste->get_result()->fetch_assoc();
        $stmtExiste->close();

        if ($action === 'remove' || ($action === 'toggle' && $existe)) {
            if ($existe) {
                $stmtDel = $conn->prepare("DELETE FROM Favoritos WHERE idUsuario = ? AND place_id = ?");
                $stmtDel->bind_param("is", $idUsuario, $placeId);
                $stmtDel->execute();
                $stmtDel->close();
            }
            sendJson(true, "Parque removido dos favoritos.", [
                "place_id" => $placeId,
                "favorito" => false
            ]);
        }

        if ($nome === '') {
            $nome = 'Parque';
        }
        $nome = function_exists('mb_substr') ? mb_substr($nome, 0, 255, 'UTF-8') : substr($nome, 0, 255);
        $endereco = $endereco === '' ? null : (function_exists('mb_substr') ? mb_substr($endereco, 0, 500, 'UTF-8') : substr($endereco, 0, 500));

        if ($action === 'add' && $existe) {
            $stmtUpd = $conn->prepare("UPDATE Favoritos SET nome = ?, endereco = ? WHERE idUsuario = ? AND place_id = ?");
            $stmtUpd->bind_param("ssis", $nome, $endereco, $idUsuario, $placeId);
            $stmtUpd->execute();
            $stmtUpd->close();
        } else {
            $stmtIns = $conn->prepare("INSERT INTO Favoritos (idUsuario, place_id, nome, endereco) VALUES (?, ?, ?, ?)");
            $stmtIns->bind_param("isss", $idUsuario, $placeId, $nome, $endereco);
            if (!$stmtIns->execute()) {
                throw new Exception("Erro ao salvar favorito: " . $stmtIns->error);
            }
            $stmtIns->close();
        }

        sendJson(true, "Parque salvo nos favoritos.", [
            "place_id" => $placeId,
            "favorito" => true
        ]);
    }

    throw new Exception("Método de requisição não suportado.");
} catch (Exception $e) {
    error_log("ERRO em favoritos/api.php: " . $e->getMessage());
    spark_log('error', 'favoritos.erro', ['erro' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    sendJson(false, $e->getMessage());
}
?>
