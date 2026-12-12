<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function usuarioAutenticado(): bool {
    return isset($_SESSION['id_usuario']) && (int)$_SESSION['id_usuario'] > 0;
}

function obtenerUsuarioSesion(): ?array {
    if (!usuarioAutenticado()) {
        return null;
    }
    return [
        'id_usuario' => (int)$_SESSION['id_usuario'],
        'id_rol'     => (int)$_SESSION['id_rol'],
        'rol'        => $_SESSION['rol'] ?? '',
        'nombre'     => $_SESSION['nombre'] ?? '',
        'apellidos'  => $_SESSION['apellidos'] ?? '',
        'correo'     => $_SESSION['correo'] ?? ''
    ];
}

// Para proteger páginas PHP (administrador.php, docente.php, estudiante.php)
function exigirRolVista(string $rolPermitido): void {
    if (!usuarioAutenticado()) {
        header('Location: ../index.html');
        exit;
    }
    if (strcasecmp($_SESSION['rol'] ?? '', $rolPermitido) !== 0) {
        $destinos = [
            'Administrador' => 'administrador.php',
            'Docente'       => 'docente.php',
            'Estudiante'    => 'estudiante.php'
        ];
        $destino = $destinos[$_SESSION['rol']] ?? '../index.html';
        header("Location: {$destino}");
        exit;
    }
}

// Para proteger endpoints JSON (app/estudiante/*, app/docente/*, app/administracion/*)
function exigirRolApi(array $rolesPermitidos): int {
    if (!usuarioAutenticado()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'message' => 'Sesión no iniciada.']);
        exit;
    }
    $rolActual = $_SESSION['rol'] ?? '';
    $autorizado = false;
    foreach ($rolesPermitidos as $rol) {
        if (strcasecmp($rolActual, $rol) === 0) {
            $autorizado = true;
            break;
        }
    }
    if (!$autorizado) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'message' => 'No tienes permisos para realizar esta acción.']);
        exit;
    }
    return (int)$_SESSION['id_usuario'];
}