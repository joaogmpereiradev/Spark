<?php
/**
 * HTTP helpers, logs estruturados e tratamento central de erros do Spark.
 *
 * - Gera um X-Request-Id por requisição (aceita um ID válido vindo do proxy).
 * - Registra eventos em JSON Lines em storage/logs/app-AAAA-MM-DD.log
 *   (diretório bloqueado na web por storage/.htaccess e ignorado no Git).
 * - Captura exceções não tratadas e erros fatais: responde JSON genérico
 *   quando o endpoint já definiu Content-Type application/json e uma página
 *   HTML genérica nos demais casos, sem vazar stack trace em produção.
 *
 * Variável opcional: SPARK_LOG_DIR (diretório dos logs).
 */

if (!function_exists('spark_request_id')) {
    function spark_request_id()
    {
        static $id = null;
        if ($id !== null) {
            return $id;
        }

        $recebido = $_SERVER['HTTP_X_REQUEST_ID'] ?? '';
        if (is_string($recebido) && preg_match('/^[A-Za-z0-9._-]{8,64}$/', $recebido)) {
            $id = $recebido;
        } else {
            $id = bin2hex(random_bytes(8));
        }

        return $id;
    }
}

if (!function_exists('spark_log_dir')) {
    function spark_log_dir()
    {
        $dir = getenv('SPARK_LOG_DIR');
        if ($dir !== false && trim($dir) !== '') {
            return rtrim(trim($dir), "/\\");
        }
        return dirname(__DIR__) . '/storage/logs';
    }
}

if (!function_exists('spark_log_redigir')) {
    function spark_log_redigir($valor)
    {
        if (!is_array($valor)) {
            return $valor;
        }
        $limpo = [];
        foreach ($valor as $chave => $item) {
            if (is_string($chave) && preg_match('/senha|password|token|authorization|secret/i', $chave)) {
                $limpo[$chave] = '[REDIGIDO]';
            } else {
                $limpo[$chave] = spark_log_redigir($item);
            }
        }
        return $limpo;
    }
}

if (!function_exists('spark_log')) {
    /**
     * Registra um evento estruturado em JSON Lines. Falhas de log nunca
     * interrompem a requisição.
     *
     * @param string $level   debug|info|warning|error|critical
     * @param string $event   nome curto do evento (ex.: login.sucesso)
     * @param array  $context dados adicionais sem segredos
     */
    function spark_log($level, $event, array $context = [])
    {
        try {
            $dir = spark_log_dir();
            if (!is_dir($dir) && !@mkdir($dir, 0770, true) && !is_dir($dir)) {
                return;
            }

            $registro = [
                'ts' => gmdate('c'),
                'level' => strtolower((string) $level),
                'event' => (string) $event,
                'request_id' => spark_request_id(),
                'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                'path' => parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '',
                'user_id' => isset($_SESSION['id_usuario']) ? (int) $_SESSION['id_usuario'] : null,
                'context' => spark_log_redigir($context),
            ];

            $linha = json_encode($registro, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($linha === false) {
                return;
            }

            $arquivo = $dir . DIRECTORY_SEPARATOR . 'app-' . gmdate('Y-m-d') . '.log';
            @file_put_contents($arquivo, $linha . "\n", FILE_APPEND | LOCK_EX);
            @chmod($arquivo, 0640);
        } catch (Throwable $e) {
            // Logging é best-effort e nunca deve quebrar a aplicação.
        }
    }
}

if (!function_exists('spark_http_quer_json')) {
    function spark_http_quer_json()
    {
        if (PHP_SAPI === 'cli') {
            return false;
        }

        foreach (headers_list() as $cabecalho) {
            if (stripos($cabecalho, 'Content-Type:') === 0 && stripos($cabecalho, 'application/json') !== false) {
                return true;
            }
        }

        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (is_string($accept) && stripos($accept, 'application/json') !== false) {
            return true;
        }

        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        return strpos($script, '/api.php') !== false;
    }
}

if (!function_exists('spark_http_resposta_erro_interno')) {
    function spark_http_resposta_erro_interno($requestId)
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        if (!headers_sent()) {
            http_response_code(500);
        }

        if (spark_http_quer_json()) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'success' => false,
                'message' => 'Erro interno do servidor. Tente novamente mais tarde.',
                'request_id' => $requestId,
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>Erro interno - Spark</title>'
            . '<style>body{font-family:system-ui,sans-serif;background:#F8F9FA;color:#212529;'
            . 'display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px}'
            . '.box{background:#fff;padding:28px;border-radius:12px;max-width:460px;text-align:center;'
            . 'box-shadow:0 10px 25px rgba(0,0,0,.12)}h1{font-size:1.25rem;color:#B42318;margin:0 0 10px}'
            . 'p{line-height:1.5;margin:0 0 16px}code{font-size:.85rem;color:#6c757d}</style></head>'
            . '<body><main class="box"><h1>Algo deu errado</h1>'
            . '<p>Não foi possível concluir esta ação agora. Tente novamente em instantes.</p>'
            . '<code>ID: ' . htmlspecialchars($requestId, ENT_QUOTES, 'UTF-8') . '</code>'
            . '</main></body></html>';
    }
}

if (!function_exists('spark_http_registrar')) {
    /**
     * Registra cabeçalho de correlação, handler de exceções e shutdown para
     * erros fatais. Idempotente.
     */
    function spark_http_registrar()
    {
        static $registrado = false;
        if ($registrado) {
            return;
        }
        $registrado = true;

        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            header('X-Request-Id: ' . spark_request_id());
        }

        set_exception_handler(static function ($excecao) {
            spark_log('error', 'uncaught_exception', [
                'class' => get_class($excecao),
                'message' => $excecao->getMessage(),
                'file' => basename($excecao->getFile()),
                'line' => $excecao->getLine(),
            ]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, '[spark] Erro não tratado: ' . $excecao->getMessage() . "\n");
                exit(1);
            }
            spark_http_resposta_erro_interno(spark_request_id());
        });

        register_shutdown_function(static function () {
            $erro = error_get_last();
            if (!$erro || !in_array($erro['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
                return;
            }
            spark_log('critical', 'fatal_error', [
                'type' => $erro['type'],
                'message' => $erro['message'],
                'file' => basename($erro['file'] ?? ''),
                'line' => $erro['line'] ?? 0,
            ]);
            if (!headers_sent() || stripos((string) ob_get_contents(), 'Fatal error') === false) {
                spark_http_resposta_erro_interno(spark_request_id());
            }
        });
    }
}
