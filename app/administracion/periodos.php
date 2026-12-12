<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

exigirRolApi(['Administrador']);
$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'POST') {
    $data      = leerJsonBody();
    $accion    = $data['accion'] ?? 'guardar';
    $idPeriodo = (int)($data['id_periodo'] ?? 0);

    if ($accion === 'cambiar_estado') {
        if ($idPeriodo <= 0) {
            jsonResponse(['success' => false, 'message' => 'Período no válido.'], 400);
        }
        $actual = dbSelectOne($pdo, "SELECT activo FROM PERIODOS WHERE id_periodo = :id", ['id' => $idPeriodo]);
        if (!$actual) {
            jsonResponse(['success' => false, 'message' => 'Período no encontrado.'], 404);
        }
        $nuevo = ((int)$actual['activo'] === 1) ? 0 : 1;
        dbExecute($pdo, "UPDATE PERIODOS SET activo = :activo WHERE id_periodo = :id", ['activo' => $nuevo, 'id' => $idPeriodo]);
        jsonResponse(['success' => true, 'message' => 'Estado del período actualizado.', 'activo' => $nuevo]);
    }

    $nombre      = limpiarTexto($data['nombre'] ?? '');
    $fechaInicio = limpiarTexto($data['fecha_inicio'] ?? '');
    $fechaFin    = limpiarTexto($data['fecha_fin'] ?? '');
    $activo      = isset($data['activo']) ? (int)(bool)$data['activo'] : 1;

    if ($nombre === '' || $fechaInicio === '' || $fechaFin === '') {
        jsonResponse(['success' => false, 'message' => 'Completa el nombre y las fechas de inicio y fin.'], 400);
    }

    if (strtotime($fechaFin) < strtotime($fechaInicio)) {
        jsonResponse(['success' => false, 'message' => 'La fecha de fin no puede ser anterior a la fecha de inicio.'], 400);
    }

    if ($idPeriodo > 0) {
        $dup = dbSelectOne($pdo, "SELECT id_periodo FROM PERIODOS WHERE nombre = :nombre AND id_periodo <> :id", [
            'nombre' => $nombre,
            'id'     => $idPeriodo
        ]);
        if ($dup) {
            jsonResponse(['success' => false, 'message' => 'Ya existe otro período con ese nombre.'], 409);
        }

        dbExecute($pdo, "
            UPDATE PERIODOS
            SET nombre = :nombre, fecha_inicio = :inicio, fecha_fin = :fin, activo = :activo
            WHERE id_periodo = :id
        ", [
            'nombre' => $nombre,
            'inicio' => $fechaInicio,
            'fin'    => $fechaFin,
            'activo' => $activo,
            'id'     => $idPeriodo
        ]);

        jsonResponse(['success' => true, 'message' => 'Período actualizado correctamente.']);
    }

    $dup = dbSelectOne($pdo, "SELECT id_periodo FROM PERIODOS WHERE nombre = :nombre", ['nombre' => $nombre]);
    if ($dup) {
        jsonResponse(['success' => false, 'message' => 'Ya existe un período con ese nombre.'], 409);
    }

    $nuevoId = dbInsert($pdo, "
        INSERT INTO PERIODOS (nombre, fecha_inicio, fecha_fin, activo)
        VALUES (:nombre, :inicio, :fin, :activo)
    ", [
        'nombre' => $nombre,
        'inicio' => $fechaInicio,
        'fin'    => $fechaFin,
        'activo' => $activo
    ]);

    jsonResponse(['success' => true, 'message' => 'Período creado correctamente.', 'id_periodo' => $nuevoId], 201);
}

jsonResponse([
    'success'  => true,
    'periodos' => dbSelectAll($pdo, "SELECT id_periodo, nombre, fecha_inicio, fecha_fin, activo FROM PERIODOS ORDER BY fecha_inicio DESC")
]);