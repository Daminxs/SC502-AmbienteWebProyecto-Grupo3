<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Método no permitido.'], 405);
}

$data     = leerJsonBody();
$correo   = limpiarTexto($data['correoLogin'] ?? '');
$password = $data['passwordLogin'] ?? '';

if ($correo === '' || $password === '') {
    jsonResponse(['success' => false, 'message' => 'Por favor, complete todos los campos para continuar.'], 400);
}

$usuario = dbSelectOne($pdo, "
    SELECT u.id_usuario, u.id_rol, u.nombre, u.apellidos, u.correo, u.contrasena_hash, u.estado,
           r.descripcion AS rol
    FROM USUARIOS u
    INNER JOIN ROLES r ON u.id_rol = r.id_rol
    WHERE u.correo = :correo
    LIMIT 1
", ['correo' => $correo]);

if (!$usuario) {
    jsonResponse(['success' => false, 'message' => 'Credenciales incorrectas. Verifique sus datos.'], 401);
}

if (!(bool)$usuario['estado']) {
    jsonResponse(['success' => false, 'message' => 'Esta cuenta se encuentra inactiva. Contacte al administrador.'], 403);
}

// Soporta tanto password_hash() como claves de prueba en texto plano
$valida = password_verify($password, $usuario['contrasena_hash']) || hash_equals($usuario['contrasena_hash'], $password);

if (!$valida) {
    jsonResponse(['success' => false, 'message' => 'Credenciales incorrectas. Verifique sus datos.'], 401);
}

session_regenerate_id(true);
$_SESSION['id_usuario'] = (int)$usuario['id_usuario'];
$_SESSION['id_rol']     = (int)$usuario['id_rol'];
$_SESSION['rol']        = $usuario['rol'];
$_SESSION['nombre']     = $usuario['nombre'];
$_SESSION['apellidos']  = $usuario['apellidos'];
$_SESSION['correo']     = $usuario['correo'];

$rutasRol = [
    'Administrador' => 'paginas/administrador.php',
    'Docente'       => 'paginas/docente.php',
    'Estudiante'    => 'paginas/estudiante.php'
];

jsonResponse([
    'success'  => true,
    'message'  => 'Inicio de sesión exitoso.',
    'rol'      => $usuario['rol'],
    'redirect' => $rutasRol[$usuario['rol']] ?? 'index.html'
]);