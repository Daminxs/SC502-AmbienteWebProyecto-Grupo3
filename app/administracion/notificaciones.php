<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

exigirRolApi(['Administrador']);
$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'POST') {
    $data            = leerJsonBody();
    $accion          = $data['accion'] ?? 'crear';
    $idNotificacion  = (int)($data['id_notificacion'] ?? 0);

    if ($accion === 'toggle_leida') {
        if ($idNotificacion <= 0) {
            jsonResponse(['success' => false, 'message' => 'Notificación no válida.'], 400);
        }
        $actual = dbSelectOne($pdo, "SELECT leida FROM NOTIFICACIONES WHERE id_notificacion = :id", ['id' => $idNotificacion]);
        if (!$actual) {
            jsonResponse(['success' => false, 'message' => 'Notificación no encontrada.'], 404);
        }
        $nuevaLeida = ((int)$actual['leida'] === 1) ? 0 : 1;
        dbExecute($pdo, "UPDATE NOTIFICACIONES SET leida = :leida WHERE id_notificacion = :id", [
            'leida' => $nuevaLeida,
            'id'    => $idNotificacion
        ]);
        jsonResponse(['success' => true, 'message' => 'Estado de notificación actualizado.', 'leida' => $nuevaLeida]);
    }

    $idUsuario = (int)($data['id_usuario'] ?? 0);
    $idEvento  = isset($data['id_evento']) && (int)$data['id_evento'] > 0 ? (int)$data['id_evento'] : null;
    $titulo    = limpiarTexto($data['titulo'] ?? '');
    $mensaje   = limpiarTexto($data['mensaje'] ?? '');

    if ($idUsuario <= 0 || $titulo === '' || $mensaje === '') {
        jsonResponse(['success' => false, 'message' => 'Selecciona un destinatario e ingresa título y mensaje.'], 400);
    }

    $nuevoId = dbInsert($pdo, "
        INSERT INTO NOTIFICACIONES (id_usuario, id_evento, titulo, mensaje, leida)
        VALUES (:id_usuario, :id_evento, :titulo, :mensaje, 0)
    ", [
        'id_usuario' => $idUsuario,
        'id_evento'  => $idEvento,
        'titulo'     => $titulo,
        'mensaje'    => $mensaje
    ]);

    jsonResponse(['success' => true, 'message' => 'Notificación enviada.', 'id_notificacion' => $nuevoId], 201);
}

$notificaciones = dbSelectAll($pdo, "
    SELECT
        n.id_notificacion, n.id_usuario, n.id_evento, n.titulo, n.mensaje,
        n.fecha_creacion, n.leida,
        CONCAT(u.nombre, ' ', u.apellidos) AS destinatario_nombre,
        u.correo AS destinatario_correo
    FROM NOTIFICACIONES n
    INNER JOIN USUARIOS u ON n.id_usuario = u.id_usuario
    ORDER BY n.fecha_creacion DESC
");

$usuarios = dbSelectAll($pdo, "
    SELECT id_usuario, CONCAT(nombre, ' ', apellidos) AS nombre_completo, correo
    FROM USUARIOS
    WHERE estado = 1
    ORDER BY apellidos ASC, nombre ASC
");

jsonResponse(['success' => true, 'notificaciones' => $notificaciones, 'usuarios' => $usuarios]);