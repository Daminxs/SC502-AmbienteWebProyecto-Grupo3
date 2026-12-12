<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

$idDocente = exigirRolApi(['Docente']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data          = leerJsonBody();
    $idGrupo       = (int)($data['id_grupo'] ?? 0);
    $titulo        = limpiarTexto($data['titulo'] ?? '');
    $instrucciones = limpiarTexto($data['instrucciones'] ?? '');
    $fechaLimite   = str_replace('T', ' ', limpiarTexto($data['fecha_limite'] ?? ''));
    $puntajeMax    = (float)($data['puntaje_maximo'] ?? 0);

    if (strlen($fechaLimite) === 16) {
        $fechaLimite .= ':00';
    }

    if ($idGrupo <= 0 || $titulo === '' || $instrucciones === '' || $fechaLimite === '' || $puntajeMax <= 0 || $puntajeMax > 100) {
        jsonResponse(['success' => false, 'message' => 'Completa todos los campos con un puntaje válido entre 0.5 y 100.'], 400);
    }

    $grupo = dbSelectOne($pdo, "
        SELECT id_grupo FROM GRUPOS WHERE id_grupo = :id_grupo AND id_usuario = :id_docente AND activo = 1
    ", ['id_grupo' => $idGrupo, 'id_docente' => $idDocente]);

    if (!$grupo) {
        jsonResponse(['success' => false, 'message' => 'No tienes permiso sobre este grupo.'], 403);
    }

    $idActividad = dbInsert($pdo, "
        INSERT INTO ACTIVIDADES (id_grupo, titulo, instrucciones, fecha_limite, puntaje_maximo, activo)
        VALUES (:id_grupo, :titulo, :instrucciones, :fecha_limite, :puntaje_maximo, 1)
    ", [
        'id_grupo'       => $idGrupo,
        'titulo'         => $titulo,
        'instrucciones'  => $instrucciones,
        'fecha_limite'   => $fechaLimite,
        'puntaje_maximo' => $puntajeMax
    ]);

    jsonResponse(['success' => true, 'message' => 'Actividad creada correctamente.', 'id_actividad' => $idActividad], 201);
}

$idGrupo = isset($_GET['id_grupo']) && $_GET['id_grupo'] !== '' ? (int)$_GET['id_grupo'] : null;

$sql = "
    SELECT
        a.id_actividad, a.titulo, a.instrucciones, a.fecha_limite, a.puntaje_maximo, a.activo,
        g.id_grupo, g.numero_grupo, c.codigo, c.nombre AS curso_nombre,
        COUNT(e.id_entrega) AS total_entregas
    FROM ACTIVIDADES a
    INNER JOIN GRUPOS g ON a.id_grupo = g.id_grupo
    INNER JOIN CURSOS c ON g.id_curso = c.id_curso
    LEFT JOIN ENTREGAS e ON e.id_actividad = a.id_actividad
    WHERE g.id_usuario = :id_docente
";
$params = ['id_docente' => $idDocente];

if ($idGrupo !== null) {
    $sql .= " AND g.id_grupo = :id_grupo";
    $params['id_grupo'] = $idGrupo;
}

$sql .= " GROUP BY a.id_actividad, a.titulo, a.instrucciones, a.fecha_limite, a.puntaje_maximo, a.activo,
                 g.id_grupo, g.numero_grupo, c.codigo, c.nombre
          ORDER BY a.fecha_limite DESC";

jsonResponse(['success' => true, 'actividades' => dbSelectAll($pdo, $sql, $params)]);