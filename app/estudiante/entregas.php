<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

$idUsuario = exigirRolApi(['Estudiante']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Método no permitido.'], 405);
}

$data        = leerJsonBody();
$idActividad = (int)($data['id_actividad'] ?? 0);
$contenido   = limpiarTexto($data['contenido'] ?? '');

if ($idActividad <= 0 || $contenido === '') {
    jsonResponse(['success' => false, 'message' => 'Debe seleccionar una actividad e ingresar el enlace o contenido de entrega.'], 400);
}

$info = dbSelectOne($pdo, "
    SELECT m.id_matricula, a.fecha_limite
    FROM ACTIVIDADES a
    INNER JOIN MATRICULAS m ON m.id_grupo = a.id_grupo
    WHERE a.id_actividad = :id_actividad
      AND m.id_usuario = :id_usuario
      AND m.estado = 'Activa'
      AND a.activo = 1
    LIMIT 1
", [
    'id_actividad' => $idActividad,
    'id_usuario'   => $idUsuario
]);

if (!$info) {
    jsonResponse(['success' => false, 'message' => 'No tienes matrícula activa en el curso de esta actividad.'], 403);
}

$idMatricula   = (int)$info['id_matricula'];
$esTardia      = (time() > strtotime($info['fecha_limite']));
$estadoEntrega = $esTardia ? 'Entrega tardía' : 'Entregada';

$existente = dbSelectOne($pdo, "
    SELECT id_entrega, nota_obtenida
    FROM ENTREGAS
    WHERE id_actividad = :id_actividad AND id_matricula = :id_matricula
", [
    'id_actividad' => $idActividad,
    'id_matricula' => $idMatricula
]);

if ($existente) {
    if ($existente['nota_obtenida'] !== null) {
        jsonResponse(['success' => false, 'message' => 'Esta entrega ya fue calificada por el docente y no puede modificarse.'], 400);
    }
    dbExecute($pdo, "
        UPDATE ENTREGAS
        SET contenido = :contenido, fecha_entrega = NOW(), estado = :estado
        WHERE id_entrega = :id_entrega
    ", [
        'contenido'  => $contenido,
        'estado'     => $estadoEntrega,
        'id_entrega' => $existente['id_entrega']
    ]);
    $msg = "Entrega actualizada correctamente ({$estadoEntrega}).";
} else {
    dbInsert($pdo, "
        INSERT INTO ENTREGAS (id_actividad, id_matricula, contenido, fecha_entrega, estado)
        VALUES (:id_actividad, :id_matricula, :contenido, NOW(), :estado)
    ", [
        'id_actividad' => $idActividad,
        'id_matricula' => $idMatricula,
        'contenido'    => $contenido,
        'estado'       => $estadoEntrega
    ]);
    $msg = "Asignación entregada exitosamente ({$estadoEntrega}).";
}

jsonResponse(['success' => true, 'message' => $msg]);