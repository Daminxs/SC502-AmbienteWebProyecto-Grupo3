<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

$idAdmin = exigirRolApi(['Administrador']);
$metodo  = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'POST') {
    $data      = leerJsonBody();
    $nombre    = limpiarTexto($data['nombre'] ?? '');
    $apellidos = limpiarTexto($data['apellidos'] ?? '');
    $correo    = limpiarTexto($data['correo'] ?? '');
    $password  = (string)($data['password'] ?? '');

    if ($nombre === '' || $correo === '') {
        jsonResponse(['success' => false, 'message' => 'Nombre y correo son obligatorios.'], 400);
    }

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'message' => 'El formato del correo electrónico no es válido.'], 400);
    }

    $duplicado = dbSelectOne($pdo, "
        SELECT id_usuario FROM USUARIOS WHERE correo = :correo AND id_usuario <> :id
    ", ['correo' => $correo, 'id' => $idAdmin]);

    if ($duplicado) {
        jsonResponse(['success' => false, 'message' => 'Ese correo ya está en uso por otra cuenta.'], 409);
    }

    if ($apellidos === '') {
        $actual = dbSelectOne($pdo, "SELECT apellidos FROM USUARIOS WHERE id_usuario = :id", ['id' => $idAdmin]);
        $apellidos = $actual['apellidos'] ?? '';
    }

    if ($password !== '') {
        if (strlen($password) < 6) {
            jsonResponse(['success' => false, 'message' => 'La nueva contraseña debe tener al menos 6 caracteres.'], 400);
        }
        dbExecute($pdo, "
            UPDATE USUARIOS
            SET nombre = :nombre, apellidos = :apellidos, correo = :correo, contrasena_hash = :hash
            WHERE id_usuario = :id
        ", [
            'nombre'    => $nombre,
            'apellidos' => $apellidos,
            'correo'    => $correo,
            'hash'      => password_hash($password, PASSWORD_DEFAULT),
            'id'        => $idAdmin
        ]);
    } else {
        dbExecute($pdo, "
            UPDATE USUARIOS
            SET nombre = :nombre, apellidos = :apellidos, correo = :correo
            WHERE id_usuario = :id
        ", [
            'nombre'    => $nombre,
            'apellidos' => $apellidos,
            'correo'    => $correo,
            'id'        => $idAdmin
        ]);
    }

    $_SESSION['nombre']    = $nombre;
    $_SESSION['apellidos'] = $apellidos;
    $_SESSION['correo']    = $correo;

    jsonResponse(['success' => true, 'message' => 'Perfil actualizado correctamente.']);
}

$perfil = dbSelectOne($pdo, "
    SELECT u.id_usuario, u.nombre, u.apellidos, u.correo, u.estado, r.descripcion AS rol
    FROM USUARIOS u
    INNER JOIN ROLES r ON u.id_rol = r.id_rol
    WHERE u.id_usuario = :id
", ['id' => $idAdmin]);

jsonResponse(['success' => true, 'perfil' => $perfil]);