
<?php

session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../config/conexion.php';

// Si hay sesión activa se usa su id_usuario; si aún no se integra login, toma el primer estudiante registrado
$idUsuario = $_SESSION['id_usuario'] ?? null;

if (!$idUsuario) {
    $stmtFallback = $pdo->query("
        SELECT u.id_usuario 
        FROM USUARIOS u
        INNER JOIN ROLES r ON u.id_rol = r.id_rol
        WHERE r.descripcion = 'Estudiante' AND u.estado = 1
        ORDER BY u.id_usuario ASC
        LIMIT 1
    ");
    $rowUser = $stmtFallback->fetch();
    $idUsuario = $rowUser ? (int)$rowUser['id_usuario'] : 0;
}

if ($idUsuario === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'No se encontró ningún usuario con rol Estudiante en la base de datos.'
    ]);
    exit;
}

$accion = $_GET['accion'] ?? '';

try {
    switch ($accion) {
        case 'resumen_general':
            obtenerResumenGeneral($pdo, $idUsuario);
            break;

        case 'cursos':
            obtenerCursosMatriculados($pdo, $idUsuario);
            break;

        case 'materiales':
            $idGrupo = isset($_GET['id_grupo']) && $_GET['id_grupo'] !== '' ? (int)$_GET['id_grupo'] : null;
            obtenerMateriales($pdo, $idUsuario, $idGrupo);
            break;

        case 'actividades':
            $idGrupo = isset($_GET['id_grupo']) && $_GET['id_grupo'] !== '' ? (int)$_GET['id_grupo'] : null;
            obtenerActividades($pdo, $idUsuario, $idGrupo);
            break;

        case 'entregar':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido.');
            }
            registrarEntrega($pdo, $idUsuario);
            break;

        case 'calificaciones_progreso':
            obtenerCalificacionesYProgreso($pdo, $idUsuario);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida.']);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function obtenerResumenGeneral(PDO $pdo, int $idUsuario): void {
    // Datos del estudiante
    $stmtEst = $pdo->prepare("
        SELECT u.id_usuario, u.nombre, u.apellidos, u.correo,
               p.nombre AS programa, p.nivel
        FROM USUARIOS u
        LEFT JOIN ESTUDIANTES_PROGRAMAS ep ON u.id_usuario = ep.id_usuario AND ep.estado = 'Activo'
        LEFT JOIN PROGRAMAS p ON ep.id_programa = p.id_programa
        WHERE u.id_usuario = :id
    ");
    $stmtEst->execute(['id' => $idUsuario]);
    $estudiante = $stmtEst->fetch();

    // Cursos matriculados activos
    $cursos = consultarCursos($pdo, $idUsuario);

    // Actividades y entregas
    $actividades = consultarActividades($pdo, $idUsuario, null);
    $pendientes = array_values(array_filter($actividades, fn($a) => $a['id_entrega'] === null));
    $completadas = array_values(array_filter($actividades, fn($a) => $a['id_entrega'] !== null));

    // Ordenar pendientes por fecha_limite ascendente (Priorización)
    usort($pendientes, fn($a, $b) => strtotime($a['fecha_limite']) <=> strtotime($b['fecha_limite']));

    // Calcular promedio general de actividades calificadas
    $calificadas = array_filter($completadas, fn($c) => $c['nota_obtenida'] !== null);
    $promedioGeneral = null;
    if (count($calificadas) > 0) {
        $suma = array_sum(array_map(fn($c) => (float)$c['nota_obtenida'], $calificadas));
        $promedioGeneral = round($suma / count($calificadas), 2);
    }

    // Progreso por curso
    $progresoCursos = calcularProgresoPorCurso($cursos, $actividades);

    echo json_encode([
        'success' => true,
        'estudiante' => $estudiante,
        'kpis' => [
            'cursos_activos' => count($cursos),
            'actividades_pendientes' => count($pendientes),
            'actividades_completadas' => count($completadas),
            'promedio_general' => $promedioGeneral
        ],
        'proximas_actividades' => array_slice($pendientes, 0, 5),
        'progreso_cursos' => $progresoCursos
    ]);
}

function consultarCursos(PDO $pdo, int $idUsuario): array {
    $stmt = $pdo->prepare("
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
    ");
    $stmt->execute(['id_usuario' => $idUsuario]);
    $cursos = $stmt->fetchAll();

    $dias = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
    $stmtHorario = $pdo->prepare("
        SELECT dia_semana, TIME_FORMAT(hora_inicio, '%H:%i') AS inicio, TIME_FORMAT(hora_fin, '%H:%i') AS fin, aula
        FROM HORARIOS_GRUPO
        WHERE id_grupo = :id_grupo
        ORDER BY dia_semana, hora_inicio
    ");

    foreach ($cursos as &$curso) {
        $stmtHorario->execute(['id_grupo' => $curso['id_grupo']]);
        $horarios = $stmtHorario->fetchAll();
        $curso['horarios'] = array_map(function ($h) use ($dias) {
            return ($dias[(int)$h['dia_semana']] ?? 'Día') . " {$h['inicio']} - {$h['fin']}" . ($h['aula'] ? " ({$h['aula']})" : '');
        }, $horarios);
    }

    return $cursos;
}

function obtenerCursosMatriculados(PDO $pdo, int $idUsuario): void {
    echo json_encode([
        'success' => true,
        'cursos' => consultarCursos($pdo, $idUsuario)
    ]);
}

function obtenerMateriales(PDO $pdo, int $idUsuario, ?int $idGrupo): void {
    $sql = "
        SELECT 
            mat.id_material,
            mat.titulo,
            mat.descripcion,
            mat.enlace,
            mat.fecha_publicacion,
            g.id_grupo,
            g.numero_grupo,
            c.codigo,
            c.nombre AS curso_nombre
        FROM MATERIALES mat
        INNER JOIN GRUPOS g ON mat.id_grupo = g.id_grupo
        INNER JOIN CURSOS c ON g.id_curso = c.id_curso
        INNER JOIN MATRICULAS m ON m.id_grupo = g.id_grupo
        WHERE m.id_usuario = :id_usuario
          AND m.estado = 'Activa'
          AND mat.activo = 1
    ";
    $params = ['id_usuario' => $idUsuario];

    if ($idGrupo !== null) {
        $sql .= " AND g.id_grupo = :id_grupo";
        $params['id_grupo'] = $idGrupo;
    }

    $sql .= " ORDER BY mat.fecha_publicacion DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    echo json_encode([
        'success' => true,
        'materiales' => $stmt->fetchAll()
    ]);
}

function consultarActividades(PDO $pdo, int $idUsuario, ?int $idGrupo): array {
    $sql = "
        SELECT 
            a.id_actividad,
            a.titulo,
            a.instrucciones,
            a.fecha_limite,
            a.puntaje_maximo,
            g.id_grupo,
            g.numero_grupo,
            c.codigo,
            c.nombre AS curso_nombre,
            m.id_matricula,
            e.id_entrega,
            e.contenido AS contenido_entrega,
            e.fecha_entrega,
            e.estado AS estado_entrega,
            e.nota_obtenida,
            e.observaciones
        FROM ACTIVIDADES a
        INNER JOIN GRUPOS g ON a.id_grupo = g.id_grupo
        INNER JOIN CURSOS c ON g.id_curso = c.id_curso
        INNER JOIN MATRICULAS m ON m.id_grupo = g.id_grupo
        LEFT JOIN ENTREGAS e ON e.id_actividad = a.id_actividad AND e.id_matricula = m.id_matricula
        WHERE m.id_usuario = :id_usuario
          AND m.estado = 'Activa'
          AND a.activo = 1
    ";
    $params = ['id_usuario' => $idUsuario];

    if ($idGrupo !== null) {
        $sql .= " AND g.id_grupo = :id_grupo";
        $params['id_grupo'] = $idGrupo;
    }

    $sql .= " ORDER BY a.fecha_limite ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $ahora = time();
    foreach ($rows as &$r) {
        $limite = strtotime($r['fecha_limite']);
        $horasRestantes = ($limite - $ahora) / 3600;
        $r['vencida'] = ($r['id_entrega'] === null && $limite < $ahora);
        $r['urgente'] = ($r['id_entrega'] === null && $horasRestantes >= 0 && $horasRestantes <= 48);
    }

    return $rows;
}

function obtenerActividades(PDO $pdo, int $idUsuario, ?int $idGrupo): void {
    $todas = consultarActividades($pdo, $idUsuario, $idGrupo);
    $pendientes = array_values(array_filter($todas, fn($a) => $a['id_entrega'] === null));
    $completadas = array_values(array_filter($todas, fn($a) => $a['id_entrega'] !== null));

    echo json_encode([
        'success' => true,
        'pendientes' => $pendientes,
        'completadas' => $completadas
    ]);
}

function registrarEntrega(PDO $pdo, int $idUsuario): void {
    $data = json_decode(file_get_contents('php://input'), true);
    $idActividad = (int)($data['id_actividad'] ?? 0);
    $contenido   = trim($data['contenido'] ?? '');

    if ($idActividad <= 0 || $contenido === '') {
        throw new Exception('Debe seleccionar una actividad y escribir el contenido o enlace de su entrega.');
    }

    // Verificar que el estudiante esté matriculado en el grupo de la actividad
    $stmtVal = $pdo->prepare("
        SELECT m.id_matricula, a.fecha_limite
        FROM ACTIVIDADES a
        INNER JOIN MATRICULAS m ON m.id_grupo = a.id_grupo
        WHERE a.id_actividad = :id_actividad
          AND m.id_usuario = :id_usuario
          AND m.estado = 'Activa'
          AND a.activo = 1
        LIMIT 1
    ");
    $stmtVal->execute([
        'id_actividad' => $idActividad,
        'id_usuario'   => $idUsuario
    ]);
    $info = $stmtVal->fetch();

    if (!$info) {
        throw new Exception('No tienes matrícula activa en el curso de esta actividad.');
    }

    $idMatricula = (int)$info['id_matricula'];
    $esTardia = (time() > strtotime($info['fecha_limite']));
    $estadoEntrega = $esTardia ? 'Entrega tardía' : 'Entregada';

    // Verificar si ya existe entrega previa (y si aún no ha sido calificada)
    $stmtCheck = $pdo->prepare("
        SELECT id_entrega, nota_obtenida 
        FROM ENTREGAS 
        WHERE id_actividad = :id_actividad AND id_matricula = :id_matricula
    ");
    $stmtCheck->execute([
        'id_actividad' => $idActividad,
        'id_matricula' => $idMatricula
    ]);
    $existente = $stmtCheck->fetch();

    if ($existente) {
        if ($existente['nota_obtenida'] !== null) {
            throw new Exception('Esta entrega ya fue calificada por el docente y no puede modificarse.');
        }
        $stmtUpd = $pdo->prepare("
            UPDATE ENTREGAS
            SET contenido = :contenido,
                fecha_entrega = NOW(),
                estado = :estado
            WHERE id_entrega = :id_entrega
        ");
        $stmtUpd->execute([
            'contenido'  => $contenido,
            'estado'     => $estadoEntrega,
            'id_entrega' => $existente['id_entrega']
        ]);
        $msg = "Entrega actualizada correctamente ({$estadoEntrega}).";
    } else {
        $stmtIns = $pdo->prepare("
            INSERT INTO ENTREGAS (id_actividad, id_matricula, contenido, fecha_entrega, estado)
            VALUES (:id_actividad, :id_matricula, :contenido, NOW(), :estado)
        ");
        $stmtIns->execute([
            'id_actividad' => $idActividad,
            'id_matricula' => $idMatricula,
            'contenido'    => $contenido,
            'estado'       => $estadoEntrega
        ]);
        $msg = "Asignación entregada exitosamente ({$estadoEntrega}).";
    }

    echo json_encode([
        'success' => true,
        'message' => $msg
    ]);
}

function calcularProgresoPorCurso(array $cursos, array $actividades): array {
    $resultado = [];
    foreach ($cursos as $curso) {
        $idGrupo = (int)$curso['id_grupo'];
        $actsCurso = array_filter($actividades, fn($a) => (int)$a['id_grupo'] === $idGrupo);
        $total = count($actsCurso);
        $entregadas = count(array_filter($actsCurso, fn($a) => $a['id_entrega'] !== null));
        $porcentaje = $total > 0 ? round(($entregadas / $total) * 100) : 0;

        // Promedio acumulado del curso basado en notas obtenidas
        $calificadas = array_filter($actsCurso, fn($a) => $a['nota_obtenida'] !== null);
        $puntosObtenidos = 0.0;
        $puntosEvaluados = 0.0;
        foreach ($calificadas as $c) {
            $puntosObtenidos += (float)$c['nota_obtenida'];
            $puntosEvaluados += (float)$c['puntaje_maximo'];
        }
        $promedioCurso = $puntosEvaluados > 0 ? round(($puntosObtenidos / $puntosEvaluados) * 100, 2) : null;

        $resultado[] = [
            'id_grupo'         => $idGrupo,
            'codigo'           => $curso['codigo'],
            'curso_nombre'     => $curso['curso_nombre'],
            'numero_grupo'     => $curso['numero_grupo'],
            'docente_nombre'   => $curso['docente_nombre'],
            'total_actividades'=> $total,
            'entregadas'       => $entregadas,
            'pendientes'       => $total - $entregadas,
            'porcentaje_avance'=> $porcentaje,
            'puntos_obtenidos' => round($puntosObtenidos, 2),
            'puntos_evaluados' => round($puntosEvaluados, 2),
            'promedio_curso'   => $promedioCurso,
            'nota_final'       => $curso['nota_final'],
            'observacion_final'=> $curso['observacion_final']
        ];
    }
    return $resultado;
}

function obtenerCalificacionesYProgreso(PDO $pdo, int $idUsuario): void {
    $cursos = consultarCursos($pdo, $idUsuario);
    $actividades = consultarActividades($pdo, $idUsuario, null);
    $progreso = calcularProgresoPorCurso($cursos, $actividades);

    echo json_encode([
        'success' => true,
        'progreso_cursos' => $progreso,
        'detalle_actividades' => $actividades
    ]);
}