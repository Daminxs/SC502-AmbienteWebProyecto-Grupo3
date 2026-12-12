<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

$idUsuario = exigirRolApi(['Estudiante']);
$idGrupo = isset($_GET['id_grupo']) && $_GET['id_grupo'] !== '' ? (int)$_GET['id_grupo'] : null;

$sql = "
    SELECT 
        a.id_actividad, a.titulo, a.instrucciones, a.fecha_limite, a.puntaje_maximo,
        g.id_grupo, g.numero_grupo, c.codigo, c.nombre AS curso_nombre,
        m.id_matricula,
        e.id_entrega, e.contenido AS contenido_entrega, e.fecha_entrega,
        e.estado AS estado_entrega, e.nota_obtenida, e.observaciones
    FROM ACTIVIDADES a
    INNER JOIN GRUPOS g ON a.id_grupo = g.id_grupo
    INNER JOIN CURSOS c ON g.id_curso = c.id_curso
    INNER JOIN MATRICULAS m ON m.id_grupo = g.id_grupo
    LEFT JOIN ENTREGAS e ON e.id_actividad = a.id_actividad AND e.id_matricula = m.id_matricula
    WHERE m.id_usuario = :id_usuario AND m.estado = 'Activa' AND a.activo = 1
";
$params = ['id_usuario' => $idUsuario];

if ($idGrupo !== null) {
    $sql .= " AND g.id_grupo = :id_grupo";
    $params['id_grupo'] = $idGrupo;
}
$sql .= " ORDER BY a.fecha_limite ASC";

$todas = dbSelectAll($pdo, $sql, $params);
$ahora = time();
$pendientes = [];
$completadas = [];

foreach ($todas as $r) {
    $limite = strtotime($r['fecha_limite']);
    $horas = ($limite - $ahora) / 3600;
    $r['vencida'] = ($r['id_entrega'] === null && $limite < $ahora);
    $r['urgente'] = ($r['id_entrega'] === null && $horas >= 0 && $horas <= 48);

    if ($r['id_entrega'] === null) {
        $pendientes[] = $r;
    } else {
        $completadas[] = $r;
    }
}

jsonResponse([
    'success'     => true,
    'pendientes'  => $pendientes,
    'completadas' => $completadas
]);