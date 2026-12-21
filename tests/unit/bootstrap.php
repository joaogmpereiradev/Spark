<?php
/**
 * Micro runner de testes unitários em PHP puro (sem Composer/PHPUnit).
 * Mantém os testes isolados e portáveis em qualquer PHP 8.x.
 */

$GLOBALS['spark_unit_tests'] = [];
$GLOBALS['spark_unit_results'] = [];

function spark_test($name, $callback)
{
    $GLOBALS['spark_unit_tests'][] = [$name, $callback];
}

function spark_assert($cond, $message = '')
{
    if (!$cond) {
        throw new RuntimeException($message !== '' ? $message : 'Asserção falhou.');
    }
}

function spark_assert_same($expected, $actual, $message = '')
{
    if ($expected !== $actual) {
        $detalhe = 'esperado ' . var_export($expected, true) . ', recebido ' . var_export($actual, true);
        throw new RuntimeException(($message !== '' ? $message . ': ' : '') . $detalhe);
    }
}

function spark_assert_contains($needle, $haystack, $message = '')
{
    if (!is_string($haystack) || strpos($haystack, $needle) === false) {
        throw new RuntimeException(($message !== '' ? $message . ': ' : '') . 'não contém ' . var_export($needle, true));
    }
}

function spark_assert_not_contains($needle, $haystack, $message = '')
{
    if (is_string($haystack) && strpos($haystack, $needle) !== false) {
        throw new RuntimeException(($message !== '' ? $message . ': ' : '') . 'não deveria conter ' . var_export($needle, true));
    }
}

function spark_with_env(array $vars, callable $callback)
{
    $anteriores = [];
    foreach ($vars as $chave => $valor) {
        $anteriores[$chave] = getenv($chave);
        if ($valor === null) {
            putenv($chave);
        } else {
            putenv($chave . '=' . $valor);
        }
    }
    try {
        return $callback();
    } finally {
        foreach ($anteriores as $chave => $valor) {
            if ($valor === false) {
                putenv($chave);
            } else {
                putenv($chave . '=' . $valor);
            }
        }
    }
}

/**
 * Executa um trecho PHP em processo separado (para funções com exit/estado estático).
 *
 * @return array{code:int, stdout:string, stderr:string}
 */
function spark_unit_php($code, array $env = [])
{
    $arquivo = tempnam(sys_get_temp_dir(), 'spark-unit-');
    if ($arquivo === false) {
        throw new RuntimeException('Não foi possível criar arquivo temporário.');
    }
    file_put_contents($arquivo, "<?php\n" . $code);
    $envVars = getenv();
    if (!is_array($envVars)) {
        $envVars = [];
    }
    foreach ($env as $chave => $valor) {
        if ($valor === null) {
            unset($envVars[$chave]);
        } else {
            $envVars[$chave] = $valor;
        }
    }
    $desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open([PHP_BINARY, $arquivo], $desc, $pipes, null, $envVars);
    if (!is_resource($proc)) {
        @unlink($arquivo);
        throw new RuntimeException('Não foi possível executar o PHP em subprocesso.');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $codeExit = proc_close($proc);
    @unlink($arquivo);
    return ['code' => $codeExit, 'stdout' => (string) $stdout, 'stderr' => (string) $stderr];
}

function spark_test_cleanup_dir($dir)
{
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $caminho = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($caminho)) {
            spark_test_cleanup_dir($caminho);
        } else {
            @unlink($caminho);
        }
    }
    @rmdir($dir);
}
