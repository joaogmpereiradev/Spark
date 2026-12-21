<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../../includes/http.php';

spark_test('http: request id aceita cabeçalho válido e gera hex quando inválido', function () {
    $root = dirname(__DIR__, 2);
    $http = var_export($root . '/includes/http.php', true);

    $res = spark_unit_php("\$_SERVER['HTTP_X_REQUEST_ID'] = 'req-abc12345';\nrequire {$http};\necho spark_request_id();");
    spark_assert_same(0, $res['code'], 'subprocesso válido');
    spark_assert_same('req-abc12345', trim($res['stdout']), 'ID recebido do proxy');

    $res = spark_unit_php("\$_SERVER['HTTP_X_REQUEST_ID'] = 'invalido com espacos';\nrequire {$http};\necho spark_request_id();");
    spark_assert_same(0, $res['code'], 'subprocesso inválido');
    $id = trim($res['stdout']);
    spark_assert_same(16, strlen($id), 'ID gerado deve ter 16 hex');
    spark_assert((bool) preg_match('/^[a-f0-9]{16}$/', $id), 'ID gerado deve ser hex');
});

spark_test('http: log JSON Lines grava campos, redige segredos e escapa valores', function () {
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spark-logs-' . bin2hex(random_bytes(4));
    spark_with_env(['SPARK_LOG_DIR' => $dir], function () use ($dir) {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/telas/favoritos/api.php?x=1';
        $_SESSION = ['id_usuario' => 7];
        spark_log('info', 'teste.evento', [
            'senha' => 'segredo123',
            'nested' => ['token' => 'abc', 'password_hash' => 'xyz', 'ok' => 1],
            'descricao' => 'Ação acentuada',
        ]);
        $arquivo = $dir . DIRECTORY_SEPARATOR . 'app-' . gmdate('Y-m-d') . '.log';
        spark_assert(is_file($arquivo), 'arquivo de log diário criado');
        $linhas = file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        spark_assert_same(1, count($linhas), 'uma linha JSON por evento');
        $reg = json_decode($linhas[0], true);
        spark_assert(is_array($reg), 'linha deve ser JSON válido');
        spark_assert_same('info', $reg['level']);
        spark_assert_same('teste.evento', $reg['event']);
        spark_assert_same(7, $reg['user_id']);
        spark_assert_same('POST', $reg['method']);
        spark_assert_same('/telas/favoritos/api.php', $reg['path']);
        spark_assert_same('[REDIGIDO]', $reg['context']['senha']);
        spark_assert_same('[REDIGIDO]', $reg['context']['nested']['token']);
        spark_assert_same('[REDIGIDO]', $reg['context']['nested']['password_hash']);
        spark_assert_same(1, $reg['context']['nested']['ok']);
        spark_assert_same('Ação acentuada', $reg['context']['descricao']);
        spark_assert_not_contains('segredo123', $linhas[0], 'senha não pode aparecer no log');
    });
    spark_test_cleanup_dir($dir);
    unset($_SESSION['id_usuario']);
});

spark_test('http: resposta de erro interno é genérica em CLI/HTTP', function () {
    $root = dirname(__DIR__, 2);
    $http = var_export($root . '/includes/http.php', true);
    $res = spark_unit_php("require {$http};\nspark_http_registrar();\nthrow new RuntimeException('falha-controlada');");
    spark_assert($res['code'] !== 0 || $res['stdout'] !== '' || $res['stderr'] !== '', 'exceção tratada sem travar');
    spark_assert_not_contains('stack trace', strtolower($res['stdout']), 'não deve expor stack trace');
    spark_assert_not_contains('Stack trace', $res['stdout'], 'não deve expor Stack trace');
});
