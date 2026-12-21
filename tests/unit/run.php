<?php
/**
 * Executa os testes unitários PHP do Spark.
 *
 * Uso:
 *   php tests/unit/run.php
 * ou via Node (respeita SPARK_PHP):
 *   npm run test:unit
 */

require_once __DIR__ . '/bootstrap.php';

$arquivos = glob(__DIR__ . '/*.test.php') ?: [];
sort($arquivos);
foreach ($arquivos as $arquivo) {
    require_once $arquivo;
}

$total = 0;
$falhas = 0;
foreach ($GLOBALS['spark_unit_tests'] as [$nome, $callback]) {
    $total++;
    try {
        $callback();
        $GLOBALS['spark_unit_results'][] = ['nome' => $nome, 'ok' => true];
        echo "PASS {$nome}\n";
    } catch (Throwable $e) {
        $falhas++;
        $GLOBALS['spark_unit_results'][] = ['nome' => $nome, 'ok' => false, 'erro' => $e->getMessage()];
        echo "FAIL {$nome} :: {$e->getMessage()}\n";
    }
}

echo "\n=== TESTES UNITÁRIOS PHP: " . ($total - $falhas) . "/{$total} PASS, {$falhas} FAIL ===\n";
exit($falhas > 0 ? 1 : 0);
