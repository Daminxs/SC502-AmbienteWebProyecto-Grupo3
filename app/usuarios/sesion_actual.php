<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../helpers/response.php';

$usuario = obtenerUsuarioSesion();
if (!$usuario) {
    jsonResponse(['success' => false, 'message' => 'No hay sesión activa.'], 401);
}

jsonResponse(['success' => true, 'usuario' => $usuario]);