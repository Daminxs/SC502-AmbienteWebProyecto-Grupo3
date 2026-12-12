<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Método no permitido.'], 405);
}

$data      = leerJsonBody();
$nombre    = limpiarTexto($data['nombre'] ?? '');
$apellidos = limpiarTexto($data['apellidos'] ?? '');
$correo    = limpiarTexto($data['correo'] ?? '');
$password  = $data['password'] ?? '';

if ($nombre === '' || $apellidos === '' || $correo === '' || $password === '') {
    jsonResponse(['success' => false, 'message' => 'Todos los campos son obligatorios.'], 400);
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'El formato del correo electrónico no es válido.'], 400);
}

if (strlen($password) < 6) {
    jsonResponse(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.'], 400);
}

$existe = dbSelectOne($pdo, "SELECT id_usuario FROM USUARIOS WHERE correo = :correo", ['correo' => $correo]);
if ($existe) {
    jsonResponse(['success' => false, 'message' => 'Ya existe una cuenta registrada con ese correo.'], 409);
}

// Registro público crea cuenta con rol Estudiante por defecto
$rolEst = dbSelectOne($pdo, "SELECT id_rol FROM ROLES WHERE descripcion = 'Estudiante' LIMIT 1");
if (!$rolEst) {
    jsonResponse(['success' => false, 'message' => 'No se encontró el rol Estudiante en la base de datos.'], 500);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$idNuevo = dbInsert($pdo, "
    INSERT INTO USUARIOS (id_rol, nombre, apellidos, correo, contrasena_hash, estado)
    VALUES (:id_rol, :nombre, :apellidos, :correo, :hash, 1)
", [
    'id_rol'    => (int)$rolEst['id_rol'],
    'nombre'    => $nombre,
    'apellidos' => $apellidos,
    'correo'    => $correo,
    'hash'      => $hash
]);

jsonResponse([
    'success'    => true,
    'message'    => 'Cuenta creada correctamente. Ya puedes iniciar sesión.',
    'id_usuario' => $idNuevo
], 201);