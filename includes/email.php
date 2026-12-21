<?php
/**
 * Envio de e-mail compartilhado do Spark.
 *
 * Transportes suportados (variável SPARK_MAIL_TRANSPORT):
 *   - file (padrão): grava a mensagem em storage/mail/*.eml (útil em desenvolvimento e testes)
 *   - mail: usa a função mail() do PHP
 *   - smtp: conecta direto em um servidor SMTP (com STARTTLS/SSL e AUTH LOGIN)
 *
 * Variáveis de ambiente:
 *   SPARK_MAIL_TRANSPORT, SPARK_MAIL_FROM, SPARK_MAIL_FROM_NAME, SPARK_MAIL_FILE_DIR,
 *   SPARK_SMTP_HOST, SPARK_SMTP_PORT, SPARK_SMTP_USER, SPARK_SMTP_PASS,
 *   SPARK_SMTP_SECURE (tls|ssl|none), SPARK_SMTP_TIMEOUT, SPARK_SMTP_VERIFY_PEER
 *   SPARK_APP_URL (URL absoluta usada nos links dos e-mails)
 */

if (!function_exists('spark_email_config')) {
    function spark_email_config()
    {
        $env = static function ($nome, $padrao = '') {
            $valor = getenv($nome);
            return ($valor !== false && $valor !== '') ? $valor : $padrao;
        };

        return [
            'transport' => strtolower($env('SPARK_MAIL_TRANSPORT', 'file')),
            'from' => $env('SPARK_MAIL_FROM', 'no-reply@spark.local'),
            'from_name' => $env('SPARK_MAIL_FROM_NAME', 'Spark'),
            'file_dir' => $env('SPARK_MAIL_FILE_DIR', dirname(__DIR__) . '/storage/mail'),
            'smtp_host' => $env('SPARK_SMTP_HOST', ''),
            'smtp_port' => (int) $env('SPARK_SMTP_PORT', '587'),
            'smtp_user' => $env('SPARK_SMTP_USER', ''),
            'smtp_pass' => $env('SPARK_SMTP_PASS', ''),
            'smtp_secure' => strtolower($env('SPARK_SMTP_SECURE', 'tls')),
            'smtp_timeout' => max(1, (int) $env('SPARK_SMTP_TIMEOUT', '10')),
            'smtp_verify_peer' => strtolower($env('SPARK_SMTP_VERIFY_PEER', '1')) !== '0',
        ];
    }
}

if (!function_exists('spark_email_limpar_cabecalho')) {
    function spark_email_limpar_cabecalho($valor)
    {
        // Remove quebras de linha e qualquer conteúdo após a primeira (anti header injection).
        $primeiraLinha = preg_split('/[\r\n]/', (string) $valor, 2);
        $limpo = isset($primeiraLinha[0]) ? $primeiraLinha[0] : '';
        return trim(preg_replace('/[\x00-\x1F\x7F]/', '', $limpo));
    }
}

if (!function_exists('spark_url_absoluta')) {
    /**
     * Monta uma URL absoluta respeitando SPARK_APP_URL ou o host da requisição.
     */
    function spark_url_absoluta($caminho = '')
    {
        $appUrl = getenv('SPARK_APP_URL');
        if ($appUrl !== false && trim($appUrl) !== '') {
            return rtrim(trim($appUrl), '/') . '/' . ltrim($caminho, '/');
        }

        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        $host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : 'localhost';
        if (!preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host)) {
            $host = 'localhost';
        }

        $base = defined('BASE_URL') ? BASE_URL : '/';
        return ($https ? 'https' : 'http') . '://' . $host . rtrim($base, '/') . '/' . ltrim($caminho, '/');
    }
}

if (!function_exists('spark_email_montar_mensagem')) {
    function spark_email_montar_mensagem($para, $assunto, $corpo, $config)
    {
        $from = spark_email_limpar_cabecalho($config['from']);
        $fromName = spark_email_limpar_cabecalho($config['from_name']);
        $para = spark_email_limpar_cabecalho($para);
        $assunto = spark_email_limpar_cabecalho($assunto);

        $de = $fromName !== ''
            ? '=?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>'
            : $from;
        $assuntoCodificado = '=?UTF-8?B?' . base64_encode($assunto) . '?=';
        $idMensagem = bin2hex(random_bytes(12)) . '@spark.local';

        $corpo = str_replace(["\r\n", "\r"], "\n", (string) $corpo);
        $corpo = str_replace("\n", "\r\n", $corpo);

        $cabecalhos = [
            'Date: ' . date('r'),
            'From: ' . $de,
            'To: <' . $para . '>',
            'Subject: ' . $assuntoCodificado,
            'Message-ID: <' . $idMensagem . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];

        return [
            'from' => $from,
            'para' => $para,
            'assunto_codificado' => $assuntoCodificado,
            'cabecalhos' => implode("\r\n", $cabecalhos),
            'mensagem' => implode("\r\n", $cabecalhos) . "\r\n\r\n" . $corpo,
        ];
    }
}

if (!function_exists('spark_smtp_ler')) {
    function spark_smtp_ler($fp)
    {
        $resposta = '';
        while (($linha = fgets($fp, 515)) !== false) {
            $resposta .= $linha;
            if (preg_match('/^\d{3} /', $linha)) {
                break;
            }
        }
        return trim($resposta);
    }
}

if (!function_exists('spark_smtp_comando')) {
    function spark_smtp_comando($fp, $comando, $codigoEsperado)
    {
        if (@fwrite($fp, $comando . "\r\n") === false) {
            return [false, 'Falha ao enviar comando SMTP.'];
        }
        $resposta = spark_smtp_ler($fp);
        if (strpos($resposta, (string) $codigoEsperado) !== 0) {
            return [false, 'Resposta SMTP inesperada para "' . strtok($comando, ' ') . '": ' . $resposta];
        }
        return [true, $resposta];
    }
}

if (!function_exists('spark_email_enviar_smtp')) {
    function spark_email_enviar_smtp($para, $assunto, $corpo, $config)
    {
        $host = trim((string) $config['smtp_host']);
        $port = (int) $config['smtp_port'];
        if ($host === '' || $port <= 0) {
            return ['ok' => false, 'erro' => 'Servidor SMTP não configurado (SPARK_SMTP_HOST/SPARK_SMTP_PORT).'];
        }

        $partes = spark_email_montar_mensagem($para, $assunto, $corpo, $config);
        if (!filter_var($partes['from'], FILTER_VALIDATE_EMAIL) || !filter_var($partes['para'], FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'erro' => 'Remetente ou destinatário inválido.'];
        }

        $secure = in_array($config['smtp_secure'], ['ssl', 'tls', 'none'], true) ? $config['smtp_secure'] : 'tls';
        $contexto = stream_context_create([
            'ssl' => [
                'verify_peer' => (bool) $config['smtp_verify_peer'],
                'verify_peer_name' => (bool) $config['smtp_verify_peer'],
                'peer_name' => $host,
            ],
        ]);

        $prefixo = $secure === 'ssl' ? 'ssl://' : 'tcp://';
        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client(
            $prefixo . $host . ':' . $port,
            $errno,
            $errstr,
            $config['smtp_timeout'],
            STREAM_CLIENT_CONNECT,
            $contexto
        );

        if (!$fp) {
            return ['ok' => false, 'erro' => 'Não foi possível conectar ao SMTP: ' . trim($errstr)];
        }
        stream_set_timeout($fp, $config['smtp_timeout']);

        $fechar = static function ($fp) {
            if (is_resource($fp)) {
                @fwrite($fp, "QUIT\r\n");
                @fclose($fp);
            }
        };

        $saudacao = spark_smtp_ler($fp);
        if (strpos($saudacao, '220') !== 0) {
            $fechar($fp);
            return ['ok' => false, 'erro' => 'Saudação SMTP inválida: ' . $saudacao];
        }

        $ehloHost = preg_replace('/[^A-Za-z0-9.\-]/', '', (string) gethostname()) ?: 'localhost';
        [$ok, $resp] = spark_smtp_comando($fp, 'EHLO ' . $ehloHost, 250);
        if (!$ok) {
            $fechar($fp);
            return ['ok' => false, 'erro' => $resp];
        }

        if ($secure === 'tls') {
            [$ok, $resp] = spark_smtp_comando($fp, 'STARTTLS', 220);
            if (!$ok) {
                $fechar($fp);
                return ['ok' => false, 'erro' => $resp];
            }
            $crypto = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($crypto !== true) {
                $fechar($fp);
                return ['ok' => false, 'erro' => 'Falha ao iniciar TLS com o servidor SMTP.'];
            }
            [$ok, $resp] = spark_smtp_comando($fp, 'EHLO ' . $ehloHost, 250);
            if (!$ok) {
                $fechar($fp);
                return ['ok' => false, 'erro' => $resp];
            }
        }

        if ($config['smtp_user'] !== '') {
            [$ok, $resp] = spark_smtp_comando($fp, 'AUTH LOGIN', 334);
            if (!$ok) {
                $fechar($fp);
                return ['ok' => false, 'erro' => $resp];
            }
            [$ok, $resp] = spark_smtp_comando($fp, base64_encode($config['smtp_user']), 334);
            if (!$ok) {
                $fechar($fp);
                return ['ok' => false, 'erro' => $resp];
            }
            [$ok, $resp] = spark_smtp_comando($fp, base64_encode($config['smtp_pass']), 235);
            if (!$ok) {
                $fechar($fp);
                return ['ok' => false, 'erro' => 'Autenticação SMTP recusada: ' . $resp];
            }
        }

        [$ok, $resp] = spark_smtp_comando($fp, 'MAIL FROM:<' . $partes['from'] . '>', 250);
        if (!$ok) {
            $fechar($fp);
            return ['ok' => false, 'erro' => $resp];
        }
        [$ok, $resp] = spark_smtp_comando($fp, 'RCPT TO:<' . $partes['para'] . '>', 250);
        if (!$ok) {
            $fechar($fp);
            return ['ok' => false, 'erro' => $resp];
        }
        [$ok, $resp] = spark_smtp_comando($fp, 'DATA', 354);
        if (!$ok) {
            $fechar($fp);
            return ['ok' => false, 'erro' => $resp];
        }

        $conteudo = preg_replace('/^\./m', '..', $partes['mensagem']);
        if (@fwrite($fp, $conteudo . "\r\n.\r\n") === false) {
            $fechar($fp);
            return ['ok' => false, 'erro' => 'Falha ao enviar o conteúdo do e-mail.'];
        }
        $respostaFinal = spark_smtp_ler($fp);
        $fechar($fp);
        if (strpos($respostaFinal, '250') !== 0) {
            return ['ok' => false, 'erro' => 'Servidor SMTP recusou a mensagem: ' . $respostaFinal];
        }

        return ['ok' => true, 'erro' => ''];
    }
}

if (!function_exists('spark_email_enviar')) {
    /**
     * Envia um e-mail em texto puro.
     *
     * @return array{ok: bool, erro: string, arquivo?: string}
     */
    function spark_email_enviar($para, $assunto, $corpo)
    {
        $config = spark_email_config();
        $para = spark_email_limpar_cabecalho($para);
        if (!filter_var($para, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'erro' => 'Destinatário de e-mail inválido.'];
        }

        if ($config['transport'] === 'smtp') {
            return spark_email_enviar_smtp($para, $assunto, $corpo, $config);
        }

        $partes = spark_email_montar_mensagem($para, $assunto, $corpo, $config);

        if ($config['transport'] === 'mail') {
            if (!filter_var($partes['from'], FILTER_VALIDATE_EMAIL)) {
                return ['ok' => false, 'erro' => 'Remetente de e-mail inválido.'];
            }
            $fromName = spark_email_limpar_cabecalho($config['from_name']);
            $de = $fromName !== ''
                ? '=?UTF-8?B?' . base64_encode($fromName) . '?= <' . $partes['from'] . '>'
                : $partes['from'];
            $cabecalhos = [
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
                'From: ' . $de,
            ];
            $ok = @mail(
                $partes['para'],
                $partes['assunto_codificado'],
                $corpo,
                implode("\r\n", $cabecalhos),
                '-f' . $partes['from']
            );
            return ['ok' => (bool) $ok, 'erro' => $ok ? '' : 'Falha ao enviar e-mail via mail().'];
        }

        // Transporte padrão: arquivo .eml local (fora da área pública).
        $dir = rtrim((string) $config['file_dir'], "/\\");
        if ($dir === '') {
            return ['ok' => false, 'erro' => 'Diretório de e-mails não configurado.'];
        }
        if (!is_dir($dir) && !@mkdir($dir, 0770, true) && !is_dir($dir)) {
            return ['ok' => false, 'erro' => 'Não foi possível criar o diretório de e-mails.'];
        }

        $nome = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.eml';
        $arquivo = $dir . DIRECTORY_SEPARATOR . $nome;
        $conteudo = $partes['mensagem'];
        if (@file_put_contents($arquivo, $conteudo, LOCK_EX) === false) {
            return ['ok' => false, 'erro' => 'Não foi possível gravar o e-mail em arquivo.'];
        }
        @chmod($arquivo, 0600);
        return ['ok' => true, 'erro' => '', 'arquivo' => $arquivo];
    }
}
