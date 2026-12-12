<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

$idUsuario = exigirRolApi(['Estudiante']);

$cursos = dbSelectAll($pdo, "
    SELECT m.id_matricula, g.id_grupo, g.numero_grupo, c.codigo, c.nombre AS curso_nombre,
           CONCAT(doc.nombre, ' ', doc.apellidos) AS docente_nombre,
           cal.nota_final, cal.observaciones AS observacion_final
    FROM MATRICULAS m
    INNER JOIN GRUPOS g ON m.id_grupo = g.id_grupo
    INNER JOIN CURSOS c ON g.id_curso = c.id_curso
    INNER JOIN USUARIOS doc ON g.id_usuario = doc.id_usuario
    LEFT JOIN CALIFICACIONES cal ON m.id_matricula = cal.id_matricula
    WHERE m.id_usuario = :id_usuario AND m.estado = 'Activa' AND g.activo = 1
    ORDER BY c.codigo ASC
", ['id_usuario' => $idUsuario]);

$actividades = dbSelectAll($pdo, "
    SELECT a.id_actividad, a.titulo, a.fecha_limite, a.puntaje_maximo,
           g.id_grupo, c.codigo, c.nombre AS curso_nombre,
           e.id_entrega, e.fecha_entrega, e.estado AS estado_entrega,
           e.nota_obtenida, e.observaciones
    FROM ACTIVIDADES a
    INNER JOIN GRUPOS g ON a.id_grupo = g.id_grupo
    INNER JOIN CURSOS c ON g.id_curso = c.id_curso
    INNER JOIN MATRICULAS m ON m.id_grupo = g.id_grupo
    LEFT JOIN ENTREGAS e ON e.id_actividad = a.id_actividad AND e.id_matricula = m.id_matricula
    WHERE m.id_usuario = :id_usuario AND m.estado = 'Activa' AND a.activo = 1
    ORDER BY c.codigo ASC, a.fecha_limite ASC
", ['id_usuario' => $idUsuario]);

$progresoCursos = [];
foreach ($cursos as $curso) {
    $idGrupo = (int)$curso['id_grupo'];
    $actsCurso = array_filter($actividades, fn($a) => (int)$a['id_grupo'] === $idGrupo);
    $total = count($actsCurso);
    $entregadas = count(array_filter($actsCurso, fn($a) => $a['id_entrega'] !== null));

    $puntosObtenidos = 0.0;
    $puntosEvaluados = 0.0;
    foreach ($actsCurso as $c) {
        if ($c['nota_obtenida'] !== null) {
            $puntosObtenidos += (float)$c['nota_obtenida'];
            $puntosEvaluados += (float)$c['puntaje_maximo'];
        }
    }

    $progresoCursos[] = [
        'id_grupo'          => $idGrupo,
        'codigo'            => $curso['codigo'],
        'curso_nombre'      => $curso['curso_nombre'],
        'numero_grupo'      => $curso['numero_grupo'],
        'docente_nombre'    => $curso['docente_nombre'],
        'total_actividades' => $total,
        'entregadas'        => $entregadas,
        'pendientes'        => $total - $entregadas,
        'porcentaje_avance' => $total > 0 ? round(($entregadas / $total) * 100) : 0,
        'puntos_obtenidos'  => round($puntosObtenidos, 2),
        'puntos_evaluados'  => round($puntosEvaluados, 2),
        'promedio_curso'    => $puntosEvaluados > 0 ? round(($puntosObtenidos / $puntosEvaluados) * 100, 2) : null,
        'nota_final'        => $curso['nota_final'],
        'observacion_final' => $curso['observacion_final']
    ];
}

jsonResponse([
    'success'             => true,
    'progreso_cursos'     => $progresoCursos,
    'detalle_actividades' => $actividades
]);