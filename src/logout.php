<?php

require_once __DIR__ . '/seguranca.php';
vm_iniciar_sessao();

// Logout só por POST com token CSRF: um link de outro site não desloga ninguém.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !vm_csrf_valido()) {
    header('Location: ../index.php');
    exit();
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $parametros = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $parametros['path'],
        'domain' => $parametros['domain'],
        'secure' => $parametros['secure'],
        'httponly' => $parametros['httponly'],
        'samesite' => $parametros['samesite'] ?? 'Lax',
    ]);
}
session_destroy();
header('Location: ../index.php');
exit();
