<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

$idAdmin = exigirRolApi(['Administrador']);
$metodo  = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'POST') {
    $data      = leerJsonBody();
    $accion    = $data['accion'] ?? 'guardar';
    $idUsuario = (int)($data['id_usuario'] ?? 0);

    if ($accion === 'cambiar_estado') {
        if ($idUsuario <= 0) {
            jsonResponse(['success' => false, 'message' => 'Usuario no válido.'], 400);
        }
        if ($idUsuario === $idAdmin) {
            jsonResponse(['success' => false, 'message' => 'No puedes desactivar tu propia cuenta activa.'], 400);
        }

        $actual = dbSelectOne($pdo, "SELECT estado FROM USUARIOS WHERE id_usuario = :id", ['id' => $idUsuario]);
        if (!$actual) {
            jsonResponse(['success' => false, 'message' => 'Usuario no encontrado.'], 404);
        }

        $nuevoEstado = ((int)$actual['estado'] === 1) ? 0 : 1;
        dbExecute($pdo, "UPDATE USUARIOS SET estado = :estado WHERE id_usuario = :id", [
            'estado' => $nuevoEstado,
            'id'     => $idUsuario
        ]);

        jsonResponse([
            'success' => true,
            'message' => $nuevoEstado === 1 ? 'Usuario activado.' : 'Usuario desactivado.',
            'estado'  => $nuevoEstado
        ]);
    }

    $nombre    = limpiarTexto($data['nombre'] ?? '');
    $apellidos = limpiarTexto($data['apellidos'] ?? '');
    $correo    = limpiarTexto($data['correo'] ?? '');
    $password  = (string)($data['password'] ?? '');
    $idRol     = (int)($data['id_rol'] ?? 0);
    $rolNombre = limpiarTexto($data['rol'] ?? '');
    $estado    = isset($data['estado']) ? (int)(bool)$data['estado'] : 1;

    if ($idRol <= 0 && $rolNombre !== '') {
        $rolRow = dbSelectOne($pdo, "SELECT id_rol FROM ROLES WHERE LOWER(descripcion) = LOWER(:rol) LIMIT 1", ['rol' => $rolNombre]);
        if ($rolRow) {
            $idRol = (int)$rolRow['id_rol'];
        }
    }

    if ($nombre === '' || $apellidos === '' || $correo === '' || $idRol <= 0) {
        jsonResponse(['success' => false, 'message' => 'Completa nombre, apellidos, correo y rol.'], 400);
    }

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'message' => 'El correo electrónico no tiene un formato válido.'], 400);
    }

    $rolExiste = dbSelectOne($pdo, "SELECT id_rol FROM ROLES WHERE id_rol = :id_rol", ['id_rol' => $idRol]);
    if (!$rolExiste) {
        jsonResponse(['success' => false, 'message' => 'El rol seleccionado no existe.'], 400);
    }

    if ($idUsuario > 0) {
        $duplicado = dbSelectOne($pdo, "
            SELECT id_usuario FROM USUARIOS WHERE correo = :correo AND id_usuario <> :id
        ", ['correo' => $correo, 'id' => $idUsuario]);
        if ($duplicado) {
            jsonResponse(['success' => false, 'message' => 'Ya existe otro usuario con ese correo.'], 409);
        }

        if ($password !== '') {
            if (strlen($password) < 6) {
                jsonResponse(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.'], 400);
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            dbExecute($pdo, "
                UPDATE USUARIOS
                SET id_rol = :id_rol, nombre = :nombre, apellidos = :apellidos,
                    correo = :correo, contrasena_hash = :hash, estado = :estado
                WHERE id_usuario = :id
            ", [
                'id_rol'    => $idRol,
                'nombre'    => $nombre,
                'apellidos' => $apellidos,
                'correo'    => $correo,
                'hash'      => $hash,
                'estado'    => $estado,
                'id'        => $idUsuario
            ]);
        } else {
            dbExecute($pdo, "
                UPDATE USUARIOS
                SET id_rol = :id_rol, nombre = :nombre, apellidos = :apellidos,
                    correo = :correo, estado = :estado
                WHERE id_usuario = :id
            ", [
                'id_rol'    => $idRol,
                'nombre'    => $nombre,
                'apellidos' => $apellidos,
                'correo'    => $correo,
                'estado'    => $estado,
                'id'        => $idUsuario
            ]);
        }

        jsonResponse(['success' => true, 'message' => 'Usuario actualizado correctamente.']);
    }

    $existe = dbSelectOne($pdo, "SELECT id_usuario FROM USUARIOS WHERE correo = :correo", ['correo' => $correo]);
    if ($existe) {
        jsonResponse(['success' => false, 'message' => 'Ya existe una cuenta registrada con ese correo.'], 409);
    }

    if (strlen($password) < 6) {
        jsonResponse(['success' => false, 'message' => 'La contraseña inicial debe tener al menos 6 caracteres.'], 400);
    }

    $nuevoId = dbInsert($pdo, "
        INSERT INTO USUARIOS (id_rol, nombre, apellidos, correo, contrasena_hash, estado)
        VALUES (:id_rol, :nombre, :apellidos, :correo, :hash, :estado)
    ", [
        'id_rol'    => $idRol,
        'nombre'    => $nombre,
        'apellidos' => $apellidos,
        'correo'    => $correo,
        'hash'      => password_hash($password, PASSWORD_DEFAULT),
        'estado'    => $estado
    ]);

    jsonResponse(['success' => true, 'message' => 'Usuario creado correctamente.', 'id_usuario' => $nuevoId], 201);
}

$buscar = limpiarTexto($_GET['buscar'] ?? '');
$rol    = limpiarTexto($_GET['rol'] ?? '');
$estado = $_GET['estado'] ?? '';

$sql = "
    SELECT
        u.id_usuario,
        u.id_rol,
        u.nombre,
        u.apellidos,
        CONCAT(u.nombre, ' ', u.apellidos) AS nombre_completo,
        u.correo,
        u.estado,
        r.descripcion AS rol
    FROM USUARIOS u
    INNER JOIN ROLES r ON u.id_rol = r.id_rol
    WHERE 1 = 1
";
$params = [];

if ($buscar !== '') {
    $sql .= " AND (u.nombre LIKE :b1 OR u.apellidos LIKE :b2 OR u.correo LIKE :b3)";
    $like = "%{$buscar}%";
    $params['b1'] = $like;
    $params['b2'] = $like;
    $params['b3'] = $like;
}

if ($rol !== '') {
    $sql .= " AND LOWER(r.descripcion) = LOWER(:rol)";
    $params['rol'] = $rol;
}

if ($estado !== '' && ($estado === '1' || $estado === '0' || strtolower($estado) === 'activo' || strtolower($estado) === 'inactivo')) {
    $valEstado = ($estado === '1' || strtolower($estado) === 'activo') ? 1 : 0;
    $sql .= " AND u.estado = :estado";
    $params['estado'] = $valEstado;
}

$sql .= " ORDER BY u.id_usuario ASC";

jsonResponse([
    'success'  => true,
    'usuarios' => dbSelectAll($pdo, $sql, $params),
    'roles'    => dbSelectAll($pdo, "SELECT id_rol, descripcion FROM ROLES ORDER BY id_rol ASC")
]);