<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

$idDocente = exigirRolApi(['Docente']);
$metodo    = $_SERVER['REQUEST_METHOD'];

function obtenerGruposDocente(PDO $pdo, int $idDocente): array {
    $grupos = dbSelectAll($pdo, "
        SELECT
            g.id_grupo,
            g.numero_grupo,
            g.cupo_maximo,
            g.activo,
            c.id_curso,
            c.codigo,
            c.nombre AS curso_nombre,
            c.creditos,
            p.nombre AS periodo_nombre,
            COUNT(DISTINCT CASE WHEN m.estado = 'Activa' THEN m.id_matricula END) AS total_matriculados,
            COUNT(DISTINCT CASE WHEN e.id_entrega IS NOT NULL AND e.nota_obtenida IS NULL THEN e.id_entrega END) AS pendientes_calificar
        FROM GRUPOS g
        INNER JOIN CURSOS c ON g.id_curso = c.id_curso
        INNER JOIN PERIODOS p ON g.id_periodo = p.id_periodo
        LEFT JOIN MATRICULAS m ON m.id_grupo = g.id_grupo
        LEFT JOIN ACTIVIDADES a ON a.id_grupo = g.id_grupo AND a.activo = 1
        LEFT JOIN ENTREGAS e ON e.id_actividad = a.id_actividad AND e.id_matricula = m.id_matricula
        WHERE g.id_usuario = :id_docente AND g.activo = 1
        GROUP BY g.id_grupo, g.numero_grupo, g.cupo_maximo, g.activo,
                 c.id_curso, c.codigo, c.nombre, c.creditos, p.nombre
        ORDER BY c.codigo ASC, g.numero_grupo ASC
    ", ['id_docente' => $idDocente]);

    $dias = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
    foreach ($grupos as &$g) {
        $horarios = dbSelectAll($pdo, "
            SELECT dia_semana, TIME_FORMAT(hora_inicio, '%H:%i') AS inicio, TIME_FORMAT(hora_fin, '%H:%i') AS fin, aula
            FROM HORARIOS_GRUPO
            WHERE id_grupo = :id_grupo
            ORDER BY dia_semana, hora_inicio
        ", ['id_grupo' => $g['id_grupo']]);

        $g['horarios'] = array_map(function ($h) use ($dias) {
            return ($dias[(int)$h['dia_semana']] ?? 'Día') . " {$h['inicio']}-{$h['fin']}" . ($h['aula'] ? " ({$h['aula']})" : '');
        }, $horarios);
    }

    return $grupos;
}

if ($metodo === 'POST') {
    $data     = leerJsonBody();
    $idGrupo  = (int)($data['id_grupo'] ?? 0);
    $titulo   = limpiarTexto($data['titulo'] ?? '');
    $desc     = limpiarTexto($data['descripcion'] ?? '');
    $enlace   = limpiarTexto($data['enlace'] ?? '');

    if ($idGrupo <= 0 || $titulo === '') {
        jsonResponse(['success' => false, 'message' => 'Selecciona un grupo e ingresa un título para el material.'], 400);
    }

    $pertenece = dbSelectOne($pdo, "
        SELECT id_grupo FROM GRUPOS WHERE id_grupo = :id_grupo AND id_usuario = :id_docente AND activo = 1
    ", ['id_grupo' => $idGrupo, 'id_docente' => $idDocente]);

    if (!$pertenece) {
        jsonResponse(['success' => false, 'message' => 'No tienes permiso sobre el grupo seleccionado.'], 403);
    }

    $idMaterial = dbInsert($pdo, "
        INSERT INTO MATERIALES (id_grupo, titulo, descripcion, enlace, activo)
        VALUES (:id_grupo, :titulo, :descripcion, :enlace, 1)
    ", [
        'id_grupo'    => $idGrupo,
        'titulo'      => $titulo,
        'descripcion' => $desc !== '' ? $desc : null,
        'enlace'      => $enlace !== '' ? $enlace : null
    ]);

    jsonResponse(['success' => true, 'message' => 'Material publicado correctamente.', 'id_material' => $idMaterial], 201);
}

$accion = $_GET['accion'] ?? 'grupos';

if ($accion === 'grupos') {
    jsonResponse(['success' => true, 'grupos' => obtenerGruposDocente($pdo, $idDocente)]);
}

if ($accion === 'estudiantes') {
    $idGrupo = (int)($_GET['id_grupo'] ?? 0);
    if ($idGrupo <= 0) {
        jsonResponse(['success' => false, 'message' => 'Grupo no válido.'], 400);
    }

    $estudiantes = dbSelectAll($pdo, "
        SELECT
            m.id_matricula,
            m.estado,
            m.fecha_matricula,
            u.id_usuario,
            CONCAT(u.nombre, ' ', u.apellidos) AS nombre_completo,
            u.correo
        FROM MATRICULAS m
        INNER JOIN GRUPOS g ON m.id_grupo = g.id_grupo
        INNER JOIN USUARIOS u ON m.id_usuario = u.id_usuario
        WHERE g.id_grupo = :id_grupo AND g.id_usuario = :id_docente
        ORDER BY u.apellidos ASC, u.nombre ASC
    ", ['id_grupo' => $idGrupo, 'id_docente' => $idDocente]);

    jsonResponse(['success' => true, 'estudiantes' => $estudiantes]);
}

if ($accion === 'materiales') {
    $idGrupo = isset($_GET['id_grupo']) && $_GET['id_grupo'] !== '' ? (int)$_GET['id_grupo'] : null;
    $sql = "
        SELECT
            mat.id_material, mat.titulo, mat.descripcion, mat.enlace, mat.fecha_publicacion,
            g.id_grupo, g.numero_grupo, c.codigo, c.nombre AS curso_nombre
        FROM MATERIALES mat
        INNER JOIN GRUPOS g ON mat.id_grupo = g.id_grupo
        INNER JOIN CURSOS c ON g.id_curso = c.id_curso
        WHERE g.id_usuario = :id_docente AND mat.activo = 1
    ";
    $params = ['id_docente' => $idDocente];

    if ($idGrupo !== null) {
        $sql .= " AND g.id_grupo = :id_grupo";
        $params['id_grupo'] = $idGrupo;
    }
    $sql .= " ORDER BY mat.fecha_publicacion DESC";

    jsonResponse(['success' => true, 'materiales' => dbSelectAll($pdo, $sql, $params)]);
}

if ($accion === 'resumen') {
    $grupos = obtenerGruposDocente($pdo, $idDocente);

    $kpisRow = dbSelectOne($pdo, "
        SELECT
            COUNT(DISTINCT g.id_grupo) AS grupos_asignados,
            COUNT(DISTINCT CASE WHEN m.estado = 'Activa' THEN m.id_matricula END) AS estudiantes_matriculados,
            COUNT(DISTINCT CASE WHEN e.id_entrega IS NOT NULL AND e.nota_obtenida IS NULL THEN e.id_entrega END) AS entregas_pendientes,
            COUNT(DISTINCT CASE WHEN a.activo = 1 THEN a.id_actividad END) AS actividades_activas
        FROM GRUPOS g
        LEFT JOIN MATRICULAS m ON m.id_grupo = g.id_grupo
        LEFT JOIN ACTIVIDADES a ON a.id_grupo = g.id_grupo
        LEFT JOIN ENTREGAS e ON e.id_actividad = a.id_actividad AND e.id_matricula = m.id_matricula
        WHERE g.id_usuario = :id_docente AND g.activo = 1
    ", ['id_docente' => $idDocente]);

    jsonResponse([
        'success' => true,
        'kpis'    => $kpisRow ?? [
            'grupos_asignados'         => 0,
            'estudiantes_matriculados' => 0,
            'entregas_pendientes'      => 0,
            'actividades_activas'      => 0
        ],
        'grupos'  => $grupos
    ]);
}

jsonResponse(['success' => false, 'message' => 'Acción no válida.'], 400);