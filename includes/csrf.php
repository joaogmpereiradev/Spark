<?php
/**
 * Proteção CSRF compartilhada do SPARK.
 *
 * Uso em formulários PHP:
 *   require_once 'csrf.php';   // ajuste o caminho relativo
 *   echo spark_csrf_field();
 *
 * Uso em endpoints:
 *   require_once 'csrf.php';   // ajuste o caminho relativo
 *   spark_csrf_exigir();       // formulários / páginas
 *   spark_csrf_exigir(true);   // endpoints que respondem JSON
 */

if (!function_exists('spark_iniciar_sessao')) {
    function spark_iniciar_sessao()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Retorna (e cria, se necessário) o token CSRF da sessão atual.
     */
    function spark_csrf_token()
    {
        spark_iniciar_sessao();

        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Gera o campo oculto para formulários HTML.
     */
    function spark_csrf_field()
    {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(spark_csrf_token(), ENT_QUOTES, 'UTF-8')
            . '">';
    }

    /**
     * Lê o token enviado no corpo do formulário ou no cabeçalho X-CSRF-Token.
     */
    function spark_csrf_token_recebido()
    {
        if (isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])) {
            return $_POST['csrf_token'];
        }

        if (isset($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            return $_SERVER['HTTP_X_CSRF_TOKEN'];
        }

        return '';
    }

    /**
     * Verifica se o token recebido confere com o da sessão.
     */
    function spark_csrf_validar()
    {
        spark_iniciar_sessao();

        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            return false;
        }

        $recebido = spark_csrf_token_recebido();

        return $recebido !== '' && hash_equals($_SESSION['csrf_token'], $recebido);
    }

    /**
     * Encerra a requisição quando o token é inválido/ausente.
     *
     * @param bool $json true para endpoints que respondem JSON.
     */
    function spark_csrf_exigir($json = false)
    {
        if (spark_csrf_validar()) {
            return;
        }

        http_response_code(403);

        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Sessão expirada. Recarregue a página e tente novamente.',
            ]);
            exit;
        }

        header('Content-Type: text/html; charset=utf-8');

        $base = defined('BASE_URL') ? BASE_URL : '/';
        $voltar = isset($_SERVER['HTTP_REFERER']) && $_SERVER['HTTP_REFERER'] !== ''
            ? $_SERVER['HTTP_REFERER']
            : $base;
        $cssUrl = rtrim($base, '/') . '/assets/css/style.css';

        echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>Sessão expirada - Spark</title>'
            . '<link rel="stylesheet" href="' . htmlspecialchars($cssUrl, ENT_QUOTES, 'UTF-8') . '">'
            . '</head><body class="page-sessao-expirada"><div class="box">'
            . '<h1>Sessão expirada</h1>'
            . '<p>Por segurança, esta ação precisa ser confirmada novamente. Volte, recarregue a página e tente outra vez.</p>'
            . '<a href="' . htmlspecialchars($voltar, ENT_QUOTES, 'UTF-8') . '">Voltar</a>'
            . '</div></body></html>';
        exit;
    }
}
