<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/csrf.php';

spark_iniciar_sessao();

$destino = !empty($_SESSION['id_usuario'])
    ? 'telas/principal/telaprincipal.php'
    : 'auth/login/login.php';

header('Location: ' . BASE_URL . $destino);
exit;
