<?php
/**
 * Validações compartilhadas de upload do SPARK.
 */

/**
 * Valida um arquivo de imagem recebido via $_FILES.
 *
 * @param array $arquivo Item de $_FILES.
 * @param int   $max_bytes Tamanho máximo permitido (padrão: 5 MB).
 * @return array{ok: bool, extensao?: string, erro?: string}
 */
function spark_validar_upload_imagem($arquivo, $max_bytes = 5242880)
{
    if (!is_array($arquivo) || !isset($arquivo['error']) || $arquivo['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'erro' => 'Nenhum arquivo válido foi enviado.'];
    }

    if (!isset($arquivo['size'], $arquivo['tmp_name'], $arquivo['name']) || $arquivo['size'] > $max_bytes) {
        return ['ok' => false, 'erro' => 'A imagem deve ter no máximo 5 MB.'];
    }

    $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));

    if (!in_array($extensao, $extensoes_permitidas, true)) {
        return ['ok' => false, 'erro' => 'Formato de imagem não permitido. Use JPG, PNG, GIF ou WEBP.'];
    }

    $info = @getimagesize($arquivo['tmp_name']);
    if ($info === false) {
        return ['ok' => false, 'erro' => 'O arquivo enviado não é uma imagem válida.'];
    }

    return ['ok' => true, 'extensao' => $extensao];
}
