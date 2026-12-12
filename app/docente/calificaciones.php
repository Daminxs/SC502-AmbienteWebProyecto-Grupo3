<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

$idDocente = exigirRolApi(['Docente']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data          = leerJsonBody();
    $idMatricula   = (int)($data['id_matricula'] ?? 0);
    $notaRaw       = $data['nota_final'] ?? null;
    $observaciones = limpiarTexto($data['observaciones'] ?? '');

    if ($idMatricula <= 0 || $notaRaw === null || $notaRaw === '' || !is_numeric($notaRaw)) {
        jsonResponse(['success' => false, 'message' => 'Selecciona una matrícula e ingresa una nota final válida.'], 400);
    }

    $notaFinal = (float)$notaRaw;
    if ($notaFinal < 0 || $notaFinal > 100) {
        jsonResponse(['success' => false, 'message' => 'La nota final debe estar entre 0 y 100.'], 400);
    }

    $matricula = dbSelectOne($pdo, "
        SELECT m.id_matricula
        FROM MATRICULAS m
        INNER JOIN GRUPOS g ON m.id_grupo = g.id_grupo
        WHERE m.id_matricula = :id_matricula AND g.id_usuario = :id_docente
    ", ['id_matricula' => $idMatricula, 'id_docente' => $idDocente]);

    if (!$matricula) {
        jsonResponse(['success' => false, 'message' => 'No tienes permiso sobre esta matrícula.'], 403);
    }

    $existente = dbSelectOne($pdo, "
        SELECT id_calificacion FROM CALIFICACIONES WHERE id_matricula = :id_matricula
    ", ['id_matricula' => $idMatricula]);

    if ($existente) {
        dbExecute($pdo, "
            UPDATE CALIFICACIONES
            SET nota_final = :nota_final, observaciones = :observaciones, fecha_registro = NOW()
            WHERE id_matricula = :id_matricula
        ", [
            'nota_final'    => $notaFinal,
            'observaciones' => $observaciones !== '' ? $observaciones : null,
            'id_matricula'  => $idMatricula
        ]);
    } else {
        dbInsert($pdo, "
            INSERT INTO CALIFICACIONES (id_matricula, nota_final, observaciones)
            VALUES (:id_matricula, :nota_final, :observaciones)
        ", [
            'id_matricula'  => $idMatricula,
            'nota_final'    => $notaFinal,
            'observaciones' => $observaciones !== '' ? $observaciones : null
        ]);
    }

    jsonResponse(['success' => true, 'message' => 'Nota final registrada correctamente.']);
}

$idGrupo = isset($_GET['id_grupo']) && $_GET['id_grupo'] !== '' ? (int)$_GET['id_grupo'] : null;

$sql = "
    SELECT
        m.id_matricula,
        m.estado AS estado_matricula,
        g.id_grupo,
        g.numero_grupo,
        c.codigo,
        c.nombre AS curso_nombre,
        CONCAT(u.nombre, ' ', u.apellidos) AS estudiante_nombre,
        u.correo,
        cal.nota_final,
        cal.observaciones,
        ROUND(AVG(CASE WHEN e.nota_obtenida IS NOT NULL THEN (e.nota_obtenida / a.puntaje_maximo) * 100 END), 2) AS promedio_entregas
    FROM MATRICULAS m
    INNER JOIN GRUPOS g ON m.id_grupo = g.id_grupo
    INNER JOIN CURSOS c ON g.id_curso = c.id_curso
    INNER JOIN USUARIOS u ON m.id_usuario = u.id_usuario
    LEFT JOIN CALIFICACIONES cal ON cal.id_matricula = m.id_matricula
    LEFT JOIN ACTIVIDADES a ON a.id_grupo = g.id_grupo AND a.activo = 1
    LEFT JOIN ENTREGAS e ON e.id_actividad = a.id_actividad AND e.id_matricula = m.id_matricula
    WHERE g.id_usuario = :id_docente AND m.estado = 'Activa'
";
$params = ['id_docente' => $idDocente];

if ($idGrupo !== null) {
    $sql .= " AND g.id_grupo = :id_grupo";
    $params['id_grupo'] = $idGrupo;
}

$sql .= " GROUP BY m.id_matricula, m.estado, g.id_grupo, g.numero_grupo,
                 c.codigo, c.nombre, u.nombre, u.apellidos, u.correo,
                 cal.nota_final, cal.observaciones
          ORDER BY c.codigo ASC, u.apellidos ASC";

jsonResponse(['success' => true, 'matriculas' => dbSelectAll($pdo, $sql, $params)]);