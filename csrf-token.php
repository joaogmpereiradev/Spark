<?php
/**
 * Entrega o token CSRF da sessão para o JavaScript.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/csrf.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

echo json_encode(['token' => spark_csrf_token()]);
