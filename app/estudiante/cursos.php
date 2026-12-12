<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

$idUsuario = exigirRolApi(['Estudiante']);
$accion = $_GET['accion'] ?? 'cursos';

function obtenerCursosEstudiante(PDO $pdo, int $idUsuario): array {
    $cursos = dbSelectAll($pdo, "
        SELECT 
            m.id_matricula,
            m.estado AS estado_matricula,
            m.fecha_matricula,
            g.id_grupo,
            g.numero_grupo,
            c.id_curso,
            c.codigo,
            c.nombre AS curso_nombre,
            c.descripcion AS curso_descripcion,
            c.creditos,
            p.nombre AS periodo_nombre,
            CONCAT(doc.nombre, ' ', doc.apellidos) AS docente_nombre,
            doc.correo AS docente_correo,
            cal.nota_final,
            cal.observaciones AS observacion_final
        FROM MATRICULAS m
        INNER JOIN GRUPOS g ON m.id_grupo = g.id_grupo
        INNER JOIN CURSOS c ON g.id_curso = c.id_curso
        INNER JOIN PERIODOS p ON g.id_periodo = p.id_periodo
        INNER JOIN USUARIOS doc ON g.id_usuario = doc.id_usuario
        LEFT JOIN CALIFICACIONES cal ON m.id_matricula = cal.id_matricula
        WHERE m.id_usuario = :id_usuario
          AND m.estado = 'Activa'
          AND g.activo = 1
        ORDER BY c.codigo ASC
    ", ['id_usuario' => $idUsuario]);

    $dias = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
    foreach ($cursos as &$curso) {
        $horarios = dbSelectAll($pdo, "
            SELECT dia_semana, TIME_FORMAT(hora_inicio, '%H:%i') AS inicio, TIME_FORMAT(hora_fin, '%H:%i') AS fin, aula
            FROM HORARIOS_GRUPO
            WHERE id_grupo = :id_grupo
            ORDER BY dia_semana, hora_inicio
        ", ['id_grupo' => $curso['id_grupo']]);

        $curso['horarios'] = array_map(function ($h) use ($dias) {
            return ($dias[(int)$h['dia_semana']] ?? 'Día') . " {$h['inicio']} - {$h['fin']}" . ($h['aula'] ? " ({$h['aula']})" : '');
        }, $horarios);
    }
    return $cursos;
}

if ($accion === 'cursos') {
    jsonResponse(['success' => true, 'cursos' => obtenerCursosEstudiante($pdo, $idUsuario)]);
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
        INNER JOIN MATRICULAS m ON m.id_grupo = g.id_grupo
        WHERE m.id_usuario = :id_usuario AND m.estado = 'Activa' AND mat.activo = 1
    ";
    $params = ['id_usuario' => $idUsuario];
    if ($idGrupo !== null) {
        $sql .= " AND g.id_grupo = :id_grupo";
        $params['id_grupo'] = $idGrupo;
    }
    $sql .= " ORDER BY mat.fecha_publicacion DESC";

    jsonResponse(['success' => true, 'materiales' => dbSelectAll($pdo, $sql, $params)]);
}

if ($accion === 'resumen_general') {
    $estudiante = dbSelectOne($pdo, "
        SELECT u.id_usuario, u.nombre, u.apellidos, u.correo, p.nombre AS programa, p.nivel
        FROM USUARIOS u
        LEFT JOIN ESTUDIANTES_PROGRAMAS ep ON u.id_usuario = ep.id_usuario AND ep.estado = 'Activo'
        LEFT JOIN PROGRAMAS p ON ep.id_programa = p.id_programa
        WHERE u.id_usuario = :id
    ", ['id' => $idUsuario]);

    $cursos = obtenerCursosEstudiante($pdo, $idUsuario);

    $actividades = dbSelectAll($pdo, "
        SELECT a.id_actividad, a.titulo, a.fecha_limite, a.puntaje_maximo,
               g.id_grupo, c.codigo, c.nombre AS curso_nombre,
               e.id_entrega, e.nota_obtenida
        FROM ACTIVIDADES a
        INNER JOIN GRUPOS g ON a.id_grupo = g.id_grupo
        INNER JOIN CURSOS c ON g.id_curso = c.id_curso
        INNER JOIN MATRICULAS m ON m.id_grupo = g.id_grupo
        LEFT JOIN ENTREGAS e ON e.id_actividad = a.id_actividad AND e.id_matricula = m.id_matricula
        WHERE m.id_usuario = :id_usuario AND m.estado = 'Activa' AND a.activo = 1
        ORDER BY a.fecha_limite ASC
    ", ['id_usuario' => $idUsuario]);

    $ahora = time();
    $pendientes = [];
    $completadas = [];
    foreach ($actividades as $a) {
        $limite = strtotime($a['fecha_limite']);
        $horas = ($limite - $ahora) / 3600;
        $a['vencida'] = ($a['id_entrega'] === null && $limite < $ahora);
        $a['urgente'] = ($a['id_entrega'] === null && $horas >= 0 && $horas <= 48);
        if ($a['id_entrega'] === null) {
            $pendientes[] = $a;
        } else {
            $completadas[] = $a;
        }
    }

    $calificadas = array_filter($completadas, fn($c) => $c['nota_obtenida'] !== null);
    $promedioGeneral = count($calificadas) > 0
        ? round(array_sum(array_map(fn($c) => (float)$c['nota_obtenida'], $calificadas)) / count($calificadas), 2)
        : null;

    $progresoCursos = [];
    foreach ($cursos as $curso) {
        $idG = (int)$curso['id_grupo'];
        $actsC = array_filter($actividades, fn($x) => (int)$x['id_grupo'] === $idG);
        $tot = count($actsC);
        $ent = count(array_filter($actsC, fn($x) => $x['id_entrega'] !== null));
        $progresoCursos[] = [
            'id_grupo'          => $idG,
            'codigo'            => $curso['codigo'],
            'curso_nombre'      => $curso['curso_nombre'],
            'total_actividades' => $tot,
            'entregadas'        => $ent,
            'pendientes'        => $tot - $ent,
            'porcentaje_avance' => $tot > 0 ? round(($ent / $tot) * 100) : 0
        ];
    }

    jsonResponse([
        'success'    => true,
        'estudiante' => $estudiante,
        'kpis'       => [
            'cursos_activos'          => count($cursos),
            'actividades_pendientes'  => count($pendientes),
            'actividades_completadas' => count($completadas),
            'promedio_general'        => $promedioGeneral
        ],
        'proximas_actividades' => array_slice($pendientes, 0, 5),
        'progreso_cursos'      => $progresoCursos
    ]);
}

jsonResponse(['success' => false, 'message' => 'Acción no válida.'], 400);