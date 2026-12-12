<?php
require_once __DIR__ . '/../config/sesion.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

// Si se llama por fetch devuelve JSON; si es enlace directo redirige al login
if (!empty($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json')) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => true, 'redirect' => '../index.html']);
    exit;
}

header('Location: ../../index.html');
exit;