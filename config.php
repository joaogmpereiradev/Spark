<?php
/**
 * Configuração central do SPARK.
 *
 * Detecta automaticamente a URL base do projeto, então o sistema funciona
 * tanto servido em uma subpasta (ex.: dentro de htdocs) quanto na raiz de um domínio.
 *
 * Use sempre BASE_URL em links e redirecionamentos:
 *   header('Location: ' . BASE_URL . 'telas/principal/telaprincipal.php');
 *   <a href="<?php echo BASE_URL; ?>telas/atividades/atividades.php">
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

/**
 * Chave do Google Maps.
 * Pode ser sobrescrita por variável de ambiente (SPARK_GOOGLE_MAPS_KEY)
 * ou por config.local.php, que não é versionado.
 */
$spark_local_config = __DIR__ . '/config.local.php';
if (is_file($spark_local_config)) {
    require_once $spark_local_config;
}

if (!defined('GOOGLE_MAPS_API_KEY')) {
    $spark_maps_key = getenv('SPARK_GOOGLE_MAPS_KEY');
    if ($spark_maps_key === false || $spark_maps_key === '') {
        // Chave pública usada no desenvolvimento; restrinja no console do Google.
        $spark_maps_key = 'AIzaSyCvybJ8_lYl97YMjbT2l3G36rGI8wF8S1Y';
    }
    define('GOOGLE_MAPS_API_KEY', $spark_maps_key);
}

unset($spark_local_config, $spark_maps_key);
