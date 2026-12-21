<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../../includes/email.php';

spark_test('email: transporte file grava .eml com cabeçalhos UTF-8 e corpo', function () {
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spark-mail-' . bin2hex(random_bytes(4));
    $res = spark_with_env([
        'SPARK_MAIL_TRANSPORT' => 'file',
        'SPARK_MAIL_FILE_DIR' => $dir,
        'SPARK_MAIL_FROM' => 'no-reply@spark.local',
        'SPARK_MAIL_FROM_NAME' => "Spark\nTeste",
    ], function () use ($dir) {
        $envio = spark_email_enviar('pessoa@example.com', "Assunto com acentuação\nBcc: x@evil.test", "Linha 1\nLinha 2");
        spark_assert_same(true, $envio['ok'], $envio['erro'] ?? 'envio file');
        spark_assert(!empty($envio['arquivo']) && is_file($envio['arquivo']), 'arquivo .eml criado');
        $conteudo = file_get_contents($envio['arquivo']);
        spark_assert_contains('To: <pessoa@example.com>', $conteudo);
        spark_assert_contains('From: =?UTF-8?B?', $conteudo);
        spark_assert_contains("Line 1", str_replace('Linha 1', 'Line 1', $conteudo));
        spark_assert_contains("Line 1\r\nLine 2", str_replace(['Linha 1', 'Linha 2'], ['Line 1', 'Line 2'], $conteudo));
        spark_assert_contains('Content-Type: text/plain; charset=UTF-8', $conteudo);
        spark_assert_not_contains("\nBcc:", str_replace("\r\n", "\n", $conteudo), 'quebra de linha no assunto não cria cabeçalho');
        return ['envio' => $envio, 'conteudo' => $conteudo];
    });
    spark_assert_same('no-reply@spark.local', spark_email_limpar_cabecalho("no-reply@spark.local\r\nBcc: evil"), 'cabeçalho sanitizado');
    spark_test_cleanup_dir($dir);
});

spark_test('email: rejeita destinatário inválido e usa fallbacks de configuração', function () {
    $envio = spark_email_enviar('email-invalido', 'Assunto', 'Corpo');
    spark_assert_same(false, $envio['ok'], 'destinatário inválido');
    spark_assert_contains('inválido', $envio['erro']);

    $config = spark_with_env([
        'SPARK_MAIL_TRANSPORT' => null,
        'SPARK_MAIL_FROM' => null,
        'SPARK_MAIL_FROM_NAME' => null,
        'SPARK_MAIL_FILE_DIR' => null,
    ], function () {
        return spark_email_config();
    });
    spark_assert_same('file', $config['transport'], 'transporte padrão');
    spark_assert_same('no-reply@spark.local', $config['from'], 'remetente padrão');
    spark_assert_contains('storage', $config['file_dir'], 'diretório padrão de e-mails');
});

spark_test('email: smtp valida configuração e destinatário antes de conectar', function () {
    $res = spark_with_env(['SPARK_SMTP_HOST' => '', 'SPARK_SMTP_PORT' => '587'], function () {
        return spark_email_enviar_smtp('pessoa@example.com', 'Oi', 'Corpo', spark_email_config());
    });
    spark_assert_same(false, $res['ok'], 'SMTP sem host deve falhar');
    spark_assert_contains('SMTP', $res['erro']);

    $cfg = spark_email_config();
    $cfg['smtp_host'] = '127.0.0.1';
    $cfg['smtp_port'] = 587;
    $res = spark_email_enviar_smtp('invalido', 'Oi', 'Corpo', $cfg);
    spark_assert_same(false, $res['ok'], 'destinatário inválido no SMTP');
});

spark_test('email: URL absoluta respeita SPARK_APP_URL e monta mensagem', function () {
    spark_with_env(['SPARK_APP_URL' => 'https://spark.example.com/'], function () {
        spark_assert_same('https://spark.example.com/reset?x=1', spark_url_absoluta('/reset?x=1'), 'URL com app url');
    });
    spark_with_env(['SPARK_APP_URL' => null], function () {
        $anteriorHost = $_SERVER['HTTP_HOST'] ?? null;
        $anteriorHttps = $_SERVER['HTTPS'] ?? null;
        $_SERVER['HTTP_HOST'] = 'localhost:8080';
        $_SERVER['HTTPS'] = 'off';
        try {
            spark_assert_same('http://localhost:8080/telas/principal/telaprincipal.php', spark_url_absoluta('telas/principal/telaprincipal.php'), 'URL derivada do host');
        } finally {
            if ($anteriorHost === null) { unset($_SERVER['HTTP_HOST']); } else { $_SERVER['HTTP_HOST'] = $anteriorHost; }
            if ($anteriorHttps === null) { unset($_SERVER['HTTPS']); } else { $_SERVER['HTTPS'] = $anteriorHttps; }
        }
    });

    $config = ['from' => 'no-reply@spark.local', 'from_name' => 'Spark'];
    $partes = spark_email_montar_mensagem('user@example.com', 'Assunto', "Oi\nTudo bem", $config);
    spark_assert_same('no-reply@spark.local', $partes['from']);
    spark_assert_contains('Subject: =?UTF-8?B?', $partes['mensagem']);
    spark_assert_contains("Oi\r\nTudo bem", $partes['mensagem']);
});
