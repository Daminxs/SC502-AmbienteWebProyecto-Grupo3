<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

exigirRolApi(['Administrador']);
$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'POST') {
    $data        = leerJsonBody();
    $accion      = $data['accion'] ?? 'guardar';
    $idEvento    = (int)($data['id_evento'] ?? 0);

    if ($accion === 'eliminar') {
        if ($idEvento <= 0) {
            jsonResponse(['success' => false, 'message' => 'Evento no válido.'], 400);
        }
        dbExecute($pdo, "DELETE FROM EVENTOS WHERE id_evento = :id", ['id' => $idEvento]);
        jsonResponse(['success' => true, 'message' => 'Evento eliminado correctamente.']);
    }

    $idGrupo     = (int)($data['id_grupo'] ?? 0);
    $titulo      = limpiarTexto($data['titulo'] ?? '');
    $descripcion = limpiarTexto($data['descripcion'] ?? '');
    $fechaInicio = str_replace('T', ' ', limpiarTexto($data['fecha_inicio'] ?? ''));
    $fechaFin    = str_replace('T', ' ', limpiarTexto($data['fecha_fin'] ?? ''));
    $lugar       = limpiarTexto($data['lugar'] ?? '');

    if (strlen($fechaInicio) === 16) $fechaInicio .= ':00';
    if (strlen($fechaFin) === 16) $fechaFin .= ':00';

    if ($idGrupo <= 0 || $titulo === '' || $fechaInicio === '' || $fechaFin === '') {
        jsonResponse(['success' => false, 'message' => 'Completa grupo, título, fecha de inicio y fecha de fin.'], 400);
    }

    if (strtotime($fechaFin) < strtotime($fechaInicio)) {
        jsonResponse(['success' => false, 'message' => 'La fecha de fin debe ser posterior o igual a la de inicio.'], 400);
    }

    if ($idEvento > 0) {
        dbExecute($pdo, "
            UPDATE EVENTOS
            SET id_grupo = :id_grupo, titulo = :titulo, descripcion = :descripcion,
                fecha_inicio = :inicio, fecha_fin = :fin, lugar = :lugar
            WHERE id_evento = :id
        ", [
            'id_grupo'    => $idGrupo,
            'titulo'      => $titulo,
            'descripcion' => $descripcion !== '' ? $descripcion : null,
            'inicio'      => $fechaInicio,
            'fin'         => $fechaFin,
            'lugar'       => $lugar !== '' ? $lugar : null,
            'id'          => $idEvento
        ]);
        jsonResponse(['success' => true, 'message' => 'Evento actualizado correctamente.']);
    }

    $nuevoId = dbInsert($pdo, "
        INSERT INTO EVENTOS (id_grupo, titulo, descripcion, fecha_inicio, fecha_fin, lugar)
        VALUES (:id_grupo, :titulo, :descripcion, :inicio, :fin, :lugar)
    ", [
        'id_grupo'    => $idGrupo,
        'titulo'      => $titulo,
        'descripcion' => $descripcion !== '' ? $descripcion : null,
        'inicio'      => $fechaInicio,
        'fin'         => $fechaFin,
        'lugar'       => $lugar !== '' ? $lugar : null
    ]);

    jsonResponse(['success' => true, 'message' => 'Evento registrado correctamente.', 'id_evento' => $nuevoId], 201);
}

$eventos = dbSelectAll($pdo, "
    SELECT
        ev.id_evento, ev.id_grupo, ev.titulo, ev.descripcion,
        ev.fecha_inicio, ev.fecha_fin, ev.lugar,
        g.numero_grupo, c.codigo, c.nombre AS curso_nombre
    FROM EVENTOS ev
    INNER JOIN GRUPOS g ON ev.id_grupo = g.id_grupo
    INNER JOIN CURSOS c ON g.id_curso = c.id_curso
    ORDER BY ev.fecha_inicio ASC
");

$grupos = dbSelectAll($pdo, "
    SELECT g.id_grupo, g.numero_grupo, c.codigo, c.nombre AS curso_nombre
    FROM GRUPOS g
    INNER JOIN CURSOS c ON g.id_curso = c.id_curso
    WHERE g.activo = 1
    ORDER BY c.codigo ASC, g.numero_grupo ASC
");

jsonResponse(['success' => true, 'eventos' => $eventos, 'grupos' => $grupos]);