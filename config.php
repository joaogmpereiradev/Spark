<?php
/**
 * Configuração central do SPARK.
 *
 * Detecta automaticamente a URL base do projeto, então o sistema funciona
 * tanto servido em uma subpasta (ex.: dentro de htdocs) quanto na raiz de um domínio.
 *
 * Use sempre BASE_URL em links e redirecionamentos:
 *   header('Location: ' . BASE_URL . 'tela-principal/telaprincipal.php');
 *   <a href="<?php echo BASE_URL; ?>tela-atividades/atividades.php">
 */

if (!defined('BASE_URL')) {
    $spark_root = str_replace('\\', '/', (string) realpath(__DIR__));
    $spark_docroot = isset($_SERVER['DOCUMENT_ROOT'])
        ? str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT']))
        : '';

    if ($spark_docroot !== '' && strpos($spark_root, $spark_docroot) === 0) {
        $spark_relative = substr($spark_root, strlen($spark_docroot));
        define('BASE_URL', $spark_relative === '' ? '/' : $spark_relative . '/');
    } else {
        // Fora do document root (CLI ou configuração atípica): assume a raiz.
        define('BASE_URL', '/');
    }

    unset($spark_root, $spark_docroot, $spark_relative);
}
