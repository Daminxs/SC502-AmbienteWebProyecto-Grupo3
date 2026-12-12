<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

$idDocente = exigirRolApi(['Docente']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data          = leerJsonBody();
    $idEntrega     = (int)($data['id_entrega'] ?? 0);
    $notaRaw       = $data['nota_obtenida'] ?? null;
    $observaciones = limpiarTexto($data['observaciones'] ?? '');

    if ($idEntrega <= 0 || $notaRaw === null || $notaRaw === '' || !is_numeric($notaRaw)) {
        jsonResponse(['success' => false, 'message' => 'Debes indicar una entrega válida y una nota numérica.'], 400);
    }

    $nota = (float)$notaRaw;

    $entrega = dbSelectOne($pdo, "
        SELECT e.id_entrega, a.puntaje_maximo
        FROM ENTREGAS e
        INNER JOIN ACTIVIDADES a ON e.id_actividad = a.id_actividad
        INNER JOIN GRUPOS g ON a.id_grupo = g.id_grupo
        WHERE e.id_entrega = :id_entrega AND g.id_usuario = :id_docente
    ", ['id_entrega' => $idEntrega, 'id_docente' => $idDocente]);

    if (!$entrega) {
        jsonResponse(['success' => false, 'message' => 'Entrega no encontrada o sin permiso para calificar.'], 403);
    }

    $maxActividad = (float)$entrega['puntaje_maximo'];
    if ($nota < 0 || $nota > $maxActividad || $nota > 100) {
        jsonResponse(['success' => false, 'message' => "La nota debe estar entre 0 y {$maxActividad}."], 400);
    }

    dbExecute($pdo, "
        UPDATE ENTREGAS
        SET nota_obtenida = :nota, observaciones = :observaciones
        WHERE id_entrega = :id_entrega
    ", [
        'nota'          => $nota,
        'observaciones' => $observaciones !== '' ? $observaciones : null,
        'id_entrega'    => $idEntrega
    ]);

    jsonResponse(['success' => true, 'message' => 'Calificación guardada correctamente.']);
}

$idGrupo = isset($_GET['id_grupo']) && $_GET['id_grupo'] !== '' ? (int)$_GET['id_grupo'] : null;

$sql = "
    SELECT
        e.id_entrega, e.contenido, e.fecha_entrega, e.estado, e.nota_obtenida, e.observaciones,
        a.id_actividad, a.titulo AS actividad_titulo, a.puntaje_maximo,
        g.id_grupo, g.numero_grupo, c.codigo, c.nombre AS curso_nombre,
        CONCAT(u.nombre, ' ', u.apellidos) AS estudiante_nombre
    FROM ENTREGAS e
    INNER JOIN ACTIVIDADES a ON e.id_actividad = a.id_actividad
    INNER JOIN GRUPOS g ON a.id_grupo = g.id_grupo
    INNER JOIN CURSOS c ON g.id_curso = c.id_curso
    INNER JOIN MATRICULAS m ON e.id_matricula = m.id_matricula
    INNER JOIN USUARIOS u ON m.id_usuario = u.id_usuario
    WHERE g.id_usuario = :id_docente
";
$params = ['id_docente' => $idDocente];

if ($idGrupo !== null) {
    $sql .= " AND g.id_grupo = :id_grupo";
    $params['id_grupo'] = $idGrupo;
}

$sql .= " ORDER BY e.fecha_entrega DESC";

jsonResponse(['success' => true, 'entregas' => dbSelectAll($pdo, $sql, $params)]);