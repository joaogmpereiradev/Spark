<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csrf.php';

spark_iniciar_sessao();

if (empty($_SESSION['id_usuario'])) {
    session_unset();
    session_destroy();
    header('Location: ' . BASE_URL . 'auth/login/login.php?erro=restrito');
    exit;
}
