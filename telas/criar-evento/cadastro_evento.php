<?php
require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/conexao.php';
require_once __DIR__ . '/../../includes/upload.php';
require_once __DIR__ . '/../../includes/csrf.php';

spark_csrf_exigir();

$idUsuario = (int) $_SESSION['id_usuario'];
$urlBase = BASE_URL;

function renderizar_pagina_evento(string $titulo, string $mensagem, bool $sucesso = false, string $destino = ''): void
{
    global $urlBase;
    $tituloEsc = htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8');
    $mensagemEsc = htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8');
    $cssUrl = htmlspecialchars($urlBase . 'assets/css/style.css', ENT_QUOTES, 'UTF-8');
    $formUrl = htmlspecialchars($urlBase . 'telas/criar-evento/criar_evento.html', ENT_QUOTES, 'UTF-8');
    $classe = $sucesso ? 'page-cadastro-evento-sucesso' : 'page-criar-evento';
    $metaRefresh = '';
    $link = '';

    if ($sucesso && $destino !== '') {
        $destinoEsc = htmlspecialchars($destino, ENT_QUOTES, 'UTF-8');
        $metaRefresh = "<meta http-equiv=\"refresh\" content=\"3;url={$destinoEsc}\">";
        $link = '<p>Redirecionando...</p>';
    } else {
        $link = '<p><a class="btn-default" href="' . $formUrl . '">Voltar ao formulário</a></p>';
    }

    echo "<!DOCTYPE html><html lang='pt-BR'><head><meta charset=\"UTF-8\">"
        . "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">"
        . "<title>{$tituloEsc}</title>{$metaRefresh}"
        . "<link rel=\"stylesheet\" href=\"{$cssUrl}\"></head>"
        . "<body class=\"{$classe}\"><div id=\"form_container\"><h1>{$tituloEsc}</h1>"
        . "<p>{$mensagemEsc}</p>{$link}</div></body></html>";
}

$nomeParque = trim((string) ($_POST['nomeParque'] ?? ''));
$enderecoParque = trim((string) ($_POST['enderecoParque'] ?? ''));
$cepParque = trim((string) ($_POST['cepParque'] ?? ''));
$nomeEvento = trim((string) ($_POST['nomeEvento'] ?? ''));
$dataEvento = trim((string) ($_POST['dataEvento'] ?? ''));
$horaInicio = trim((string) ($_POST['horaInicio'] ?? ''));
$horaTermino = trim((string) ($_POST['horaTermino'] ?? ''));
$descricaoEvento = trim((string) ($_POST['descricaoEvento'] ?? ''));

if (
    $nomeParque === '' || $enderecoParque === '' || $cepParque === '' ||
    $nomeEvento === '' || $dataEvento === '' || $horaInicio === '' || $horaTermino === ''
) {
    renderizar_pagina_evento('Dados incompletos', 'Preencha todos os campos obrigatórios do evento.');
    exit;
}

$imagem_path = null;
$arquivo_enviado = isset($_FILES['imagemEvento']) && $_FILES['imagemEvento']['error'] !== UPLOAD_ERR_NO_FILE;

if ($arquivo_enviado) {
    $diretorio_uploads = __DIR__ . '/../../uploads/';
    if (!is_dir($diretorio_uploads) && !mkdir($diretorio_uploads, 0775, true) && !is_dir($diretorio_uploads)) {
        renderizar_pagina_evento('Erro no servidor', 'Não foi possível preparar o diretório de uploads.');
        exit;
    }

    $validacao = spark_validar_upload_imagem($_FILES['imagemEvento']);
    if (!$validacao['ok']) {
        renderizar_pagina_evento('Upload inválido', $validacao['erro']);
        exit;
    }

    $nome_unico = uniqid('evento_', true) . '.' . $validacao['extensao'];
    if (!move_uploaded_file($_FILES['imagemEvento']['tmp_name'], $diretorio_uploads . $nome_unico)) {
        renderizar_pagina_evento('Erro no servidor', 'Não foi possível salvar a imagem enviada.');
        exit;
    }

    $imagem_path = 'uploads/' . $nome_unico;
}

$stmt_parque = $conexao->prepare('SELECT idParque FROM Parque WHERE endereco = ? LIMIT 1');
$stmt_parque->bind_param('s', $enderecoParque);
$stmt_parque->execute();
$resultado_parque = $stmt_parque->get_result();
$idParque = null;

if ($resultado_parque->num_rows > 0) {
    $idParque = (int) $resultado_parque->fetch_assoc()['idParque'];
} else {
    $stmt_novo_parque = $conexao->prepare('INSERT INTO Parque (nome, endereco, cep) VALUES (?, ?, ?)');
    $stmt_novo_parque->bind_param('sss', $nomeParque, $enderecoParque, $cepParque);
    $stmt_novo_parque->execute();
    $idParque = (int) $conexao->insert_id;
    $stmt_novo_parque->close();
}
$stmt_parque->close();

if ($idParque <= 0) {
    if ($imagem_path !== null) {
        @unlink(__DIR__ . '/../../' . $imagem_path);
    }
    renderizar_pagina_evento('Erro no servidor', 'Não foi possível processar os dados do parque.');
    exit;
}

$conexao->begin_transaction();

try {
    $stmt_evento = $conexao->prepare(
        'INSERT INTO Evento (idParque, idUsuario, nome, dia, horario_inicio, horario_termino, descricao, imagem_path)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt_evento->bind_param(
        'iissssss',
        $idParque,
        $idUsuario,
        $nomeEvento,
        $dataEvento,
        $horaInicio,
        $horaTermino,
        $descricaoEvento,
        $imagem_path
    );
    $stmt_evento->execute();
    $idNovoEvento = (int) $conexao->insert_id;
    $stmt_evento->close();

    $stmt_participante = $conexao->prepare(
        "INSERT INTO Participantes (idUsuario, idEvento, dataInscricao, dataParticipacao, status)
         VALUES (?, ?, CURDATE(), CURDATE(), 'inscrito')"
    );
    $stmt_participante->bind_param('ii', $idUsuario, $idNovoEvento);
    $stmt_participante->execute();
    $stmt_participante->close();

    $conexao->commit();
} catch (mysqli_sql_exception $exception) {
    $conexao->rollback();
    error_log('Erro ao cadastrar evento: ' . $exception->getMessage());
    if ($imagem_path !== null) {
        @unlink(__DIR__ . '/../../' . $imagem_path);
    }
    $conexao->close();
    renderizar_pagina_evento('Erro no servidor', 'Não foi possível cadastrar o evento. Tente novamente.');
    exit;
}

$conexao->close();
renderizar_pagina_evento(
    'Sucesso!',
    'Evento cadastrado com sucesso! Você foi automaticamente inscrito no evento.',
    true,
    $urlBase . 'telas/atividades/atividades.php'
);
