<?php
require_once __DIR__ . '/../../auth/verificacao.php';
require_once __DIR__ . '/../../includes/conexao.php';

$url_base = BASE_URL;
$meuId = (int) $_SESSION['id_usuario'];

$sql = "
    (SELECT
        'evento' AS tipo,
        ae.idAvaliacao,
        ae.nota,
        ae.comentario,
        ae.data_avaliacao AS data,
        ae.imagem_path,
        NULL AS place_id,
        e.nome AS titulo,
        e.idEvento AS id_referencia
     FROM Avaliacao_evento ae
     JOIN Evento e ON ae.idEvento = e.idEvento
     WHERE ae.idUsuario = ?)
    UNION ALL
    (SELECT
        'parque' AS tipo,
        ap.idAvaliacao,
        ap.nota,
        ap.comentario,
        ap.created_at AS data,
        NULL AS imagem_path,
        p.place_id AS place_id,
        p.nome AS titulo,
        p.idParque AS id_referencia
     FROM Avaliacao_parque ap
     JOIN Parque p ON ap.idParque = p.idParque
     WHERE ap.idUsuario = ?)
    ORDER BY data DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $meuId, $meuId);
$stmt->execute();
$result = $stmt->get_result();

$avaliacoes = [];
while ($row = $result->fetch_assoc()) {
    $row['data_formatada'] = $row['data'] ? date('d/m/Y', strtotime($row['data'])) : 'Data não registrada';
    $row['imagem_url'] = !empty($row['imagem_path']) ? $url_base . $row['imagem_path'] : null;

    if ($row['tipo'] === 'evento') {
        $row['link'] = '../evento/tela-evento.php?id=' . (int) $row['id_referencia']
            . '#avaliacao-' . (int) $row['idAvaliacao'];
    } else {
        $placeId = (string) ($row['place_id'] ?? '');
        $row['link'] = '../mapa/index.php' . ($placeId !== '' ? '?place_id=' . rawurlencode($placeId) : '');
    }

    $avaliacoes[] = $row;
}
$stmt->close();
$conn->close();

function renderizarEstrelas($nota)
{
    $html = '';
    $nota = (int) $nota;
    for ($i = 1; $i <= 5; $i++) {
        $html .= $i <= $nota
            ? '<i class="fa-solid fa-star star-filled"></i>'
            : '<i class="fa-regular fa-star star-empty"></i>';
    }
    return $html;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no"/>
  <title>Minhas Avaliações - Spark</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body class="page-minhas-avaliacoes">
  <header class="appbar">
    <a class="icon-btn" href="teladeusuario.php" aria-label="Voltar">
      <i class="fa-solid fa-arrow-left"></i>
    </a>
    <h1>Minhas Avaliações</h1>
    <div class="header-spacer"></div>
  </header>

  <div class="app-content">
    <?php if (count($avaliacoes) > 0): ?>
        <div class="reviews-list">
            <?php foreach ($avaliacoes as $av): ?>
                <a class="review-card" href="<?php echo htmlspecialchars($av['link'], ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="review-header">
                        <div class="review-info">
                            <span class="type-badge <?php echo htmlspecialchars($av['tipo'], ENT_QUOTES, 'UTF-8'); ?>">
                                <i class="fa-solid <?php echo $av['tipo'] === 'evento' ? 'fa-calendar-day' : 'fa-tree'; ?>"></i>
                                <?php echo ucfirst($av['tipo']); ?>
                            </span>
                            <h3 class="review-title"><?php echo htmlspecialchars($av['titulo'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        </div>
                        <div class="review-date">
                            <?php echo htmlspecialchars($av['data_formatada'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    </div>

                    <div class="review-stars">
                        <?php echo renderizarEstrelas($av['nota']); ?>
                    </div>

                    <p class="review-comment">
                        <?php echo !empty($av['comentario']) ? nl2br(htmlspecialchars($av['comentario'], ENT_QUOTES, 'UTF-8')) : 'Sem comentário.'; ?>
                    </p>

                    <?php if ($av['imagem_url']): ?>
                        <div class="review-image-container">
                            <img src="<?php echo htmlspecialchars($av['imagem_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="Foto da avaliação" class="review-img">
                        </div>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fa-regular fa-star"></i>
            <p>Você ainda não avaliou nenhum evento ou parque.</p>
        </div>
    <?php endif; ?>
  </div>
</body>
</html>
