<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../../includes/upload.php';

$sparkUnitRoot = dirname(__DIR__, 2);

spark_test('upload: aceita PNG real e normaliza extensão', function () use ($sparkUnitRoot) {
    $png = $sparkUnitRoot . '/uploads/categorias/outros.png';
    $res = spark_validar_upload_imagem([
        'name' => 'foto.PNG',
        'tmp_name' => $png,
        'size' => filesize($png),
        'error' => UPLOAD_ERR_OK,
    ]);
    spark_assert_same(true, $res['ok'], 'PNG válido deve ser aceito');
    spark_assert_same('png', $res['extensao'], 'extensão normalizada');
});

spark_test('upload: aceita GIF válido', function () {
    $tmp = tempnam(sys_get_temp_dir(), 'spark-gif-');
    file_put_contents($tmp, base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw=='));
    try {
        $res = spark_validar_upload_imagem([
            'name' => 'pixel.gif',
            'tmp_name' => $tmp,
            'size' => filesize($tmp),
            'error' => UPLOAD_ERR_OK,
        ], 1048576);
        spark_assert_same(true, $res['ok'], 'GIF válido deve ser aceito');
        spark_assert_same('gif', $res['extensao'], 'extensão gif');
    } finally {
        @unlink($tmp);
    }
});

spark_test('upload: rejeita extensão não permitida, inclusive .php', function () use ($sparkUnitRoot) {
    $png = $sparkUnitRoot . '/uploads/categorias/outros.png';
    foreach (['malicioso.php', 'documento.pdf', 'sem_extensao'] as $nome) {
        $res = spark_validar_upload_imagem([
            'name' => $nome,
            'tmp_name' => $png,
            'size' => filesize($png),
            'error' => UPLOAD_ERR_OK,
        ]);
        spark_assert_same(false, $res['ok'], $nome . ' deve ser rejeitado');
        spark_assert(!empty($res['erro']), 'mensagem de erro para ' . $nome);
    }
});

spark_test('upload: rejeita arquivo falso com extensão de imagem', function () {
    $tmp = tempnam(sys_get_temp_dir(), 'spark-fake-');
    file_put_contents($tmp, 'isto nao e uma imagem');
    try {
        $res = spark_validar_upload_imagem([
            'name' => 'falsa.png',
            'tmp_name' => $tmp,
            'size' => filesize($tmp),
            'error' => UPLOAD_ERR_OK,
        ]);
        spark_assert_same(false, $res['ok'], 'conteúdo inválido deve falhar');
        spark_assert_contains('imagem', $res['erro'], 'mensagem de imagem inválida');
    } finally {
        @unlink($tmp);
    }
});

spark_test('upload: respeita limite de tamanho e códigos de erro do PHP', function () use ($sparkUnitRoot) {
    $png = $sparkUnitRoot . '/uploads/categorias/outros.png';
    $res = spark_validar_upload_imagem([
        'name' => 'grande.png',
        'tmp_name' => $png,
        'size' => 200,
        'error' => UPLOAD_ERR_OK,
    ], 100);
    spark_assert_same(false, $res['ok'], 'arquivo acima do limite deve falhar');

    $res = spark_validar_upload_imagem([
        'name' => 'parcial.png',
        'tmp_name' => $png,
        'size' => filesize($png),
        'error' => UPLOAD_ERR_PARTIAL,
    ]);
    spark_assert_same(false, $res['ok'], 'upload parcial deve falhar');
    spark_assert_contains('Nenhum arquivo', $res['erro'], 'mensagem para upload inválido');

    $res = spark_validar_upload_imagem(null);
    spark_assert_same(false, $res['ok'], 'entrada nula deve falhar');
});
