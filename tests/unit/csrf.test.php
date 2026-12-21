<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../../includes/csrf.php';

spark_test('csrf: gera token de 64 hex e reutiliza na mesma sessão', function () {
    spark_iniciar_sessao();
    $_SESSION = [];
    $token = spark_csrf_token();
    spark_assert_same(64, strlen($token), 'tamanho do token');
    spark_assert((bool) preg_match('/^[a-f0-9]{64}$/', $token), 'token deve ser hexadecimal minúsculo');
    spark_assert_same($token, spark_csrf_token(), 'token persistido na sessão');
});

spark_test('csrf: campo oculto contém o token escapado', function () {
    $_SESSION = [];
    $token = spark_csrf_token();
    $campo = spark_csrf_field();
    spark_assert_contains('type="hidden"', $campo);
    spark_assert_contains('name="csrf_token"', $campo);
    spark_assert_contains('value="' . $token . '"', $campo);
});

spark_test('csrf: valida token via POST, cabeçalho e rejeita ausente/errado', function () {
    $_SESSION = [];
    $_POST = [];
    $_SERVER['HTTP_X_CSRF_TOKEN'] = '';
    $token = spark_csrf_token();

    spark_assert_same(false, spark_csrf_validar(), 'sem token deve falhar');

    $_POST['csrf_token'] = str_repeat('a', 64);
    spark_assert_same(false, spark_csrf_validar(), 'token errado deve falhar');

    $_POST['csrf_token'] = $token;
    spark_assert_same(true, spark_csrf_validar(), 'token via POST deve passar');

    $_POST = [];
    $_SERVER['HTTP_X_CSRF_TOKEN'] = $token;
    spark_assert_same(true, spark_csrf_validar(), 'token via X-CSRF-Token deve passar');
    spark_assert_same($token, spark_csrf_token_recebido(), 'token lido do cabeçalho');

    $_POST['csrf_token'] = str_repeat('b', 64);
    spark_assert_same(str_repeat('b', 64), spark_csrf_token_recebido(), 'POST tem prioridade sobre cabeçalho');
    $_POST = [];
    $_SERVER['HTTP_X_CSRF_TOKEN'] = '';
});

spark_test('csrf: exigir não encerra quando token é válido', function () {
    $_SESSION = [];
    $token = spark_csrf_token();
    $_POST = ['csrf_token' => $token];
    spark_csrf_exigir(true);
    spark_assert(true, 'execução continuou após validação');
    $_POST = [];
});

spark_test('csrf: exigir com token inválido responde JSON 403 e encerra', function () {
    $root = dirname(__DIR__, 2);
    $code = "require " . var_export($root . '/includes/csrf.php', true) . ";\n"
        . "spark_iniciar_sessao(); \$_SESSION = []; \$_POST = ['csrf_token' => str_repeat('0', 64)];\n"
        . "spark_csrf_exigir(true);\n"
        . "echo 'NAO_DEVERIA_EXECUTAR';\n";
    $res = spark_unit_php($code);
    spark_assert_contains('"success":false', $res['stdout'], 'resposta JSON de erro');
    spark_assert_contains('Sess', $res['stdout'], 'mensagem de sessão expirada');
    spark_assert_not_contains('NAO_DEVERIA_EXECUTAR', $res['stdout'], 'exit deve interromper');
});
