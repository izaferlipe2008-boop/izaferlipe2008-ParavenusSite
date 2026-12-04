<?php
/** Encerra a sessão e volta ao login. O botão "Sair" do cabeçalho aponta para cá. */
require_once __DIR__ . '/inc/sessao.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $c = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $c['path'], $c['domain'] ?? '', $c['secure'], $c['httponly']);
}
session_destroy();
header('Location: login.php');
exit;
