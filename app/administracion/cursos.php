<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

exigirRolApi(['Administrador']);
$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'POST') {
    $data     = leerJsonBody();
    $accion   = $data['accion'] ?? 'guardar';
    $idCurso  = (int)($data['id_curso'] ?? 0);

    if ($accion === 'cambiar_estado') {
        if ($idCurso <= 0) {
            jsonResponse(['success' => false, 'message' => 'Curso no válido.'], 400);
        }
        $actual = dbSelectOne($pdo, "SELECT activo FROM CURSOS WHERE id_curso = :id", ['id' => $idCurso]);
        if (!$actual) {
            jsonResponse(['success' => false, 'message' => 'Curso no encontrado.'], 404);
        }
        $nuevo = ((int)$actual['activo'] === 1) ? 0 : 1;
        dbExecute($pdo, "UPDATE CURSOS SET activo = :activo WHERE id_curso = :id", ['activo' => $nuevo, 'id' => $idCurso]);
        jsonResponse(['success' => true, 'message' => 'Estado del curso actualizado.', 'activo' => $nuevo]);
    }

    $codigo      = strtoupper(limpiarTexto($data['codigo'] ?? ''));
    $nombre      = limpiarTexto($data['nombre'] ?? '');
    $descripcion = limpiarTexto($data['descripcion'] ?? '');
    $creditos    = (int)($data['creditos'] ?? 0);
    $activo      = isset($data['activo']) ? (int)(bool)$data['activo'] : 1;

    if ($codigo === '' || $nombre === '' || $creditos <= 0) {
        jsonResponse(['success' => false, 'message' => 'Ingresa código, nombre y créditos mayores a cero.'], 400);
    }

    if ($idCurso > 0) {
        $dup = dbSelectOne($pdo, "SELECT id_curso FROM CURSOS WHERE codigo = :codigo AND id_curso <> :id", [
            'codigo' => $codigo,
            'id'     => $idCurso
        ]);
        if ($dup) {
            jsonResponse(['success' => false, 'message' => 'Ya existe otro curso con ese código.'], 409);
        }

        dbExecute($pdo, "
            UPDATE CURSOS
            SET codigo = :codigo, nombre = :nombre, descripcion = :descripcion, creditos = :creditos, activo = :activo
            WHERE id_curso = :id
        ", [
            'codigo'      => $codigo,
            'nombre'      => $nombre,
            'descripcion' => $descripcion !== '' ? $descripcion : null,
            'creditos'    => $creditos,
            'activo'      => $activo,
            'id'          => $idCurso
        ]);

        jsonResponse(['success' => true, 'message' => 'Curso actualizado correctamente.']);
    }

    $dup = dbSelectOne($pdo, "SELECT id_curso FROM CURSOS WHERE codigo = :codigo", ['codigo' => $codigo]);
    if ($dup) {
        jsonResponse(['success' => false, 'message' => 'Ya existe un curso con ese código.'], 409);
    }

    $nuevoId = dbInsert($pdo, "
        INSERT INTO CURSOS (codigo, nombre, descripcion, creditos, activo)
        VALUES (:codigo, :nombre, :descripcion, :creditos, :activo)
    ", [
        'codigo'      => $codigo,
        'nombre'      => $nombre,
        'descripcion' => $descripcion !== '' ? $descripcion : null,
        'creditos'    => $creditos,
        'activo'      => $activo
    ]);

    jsonResponse(['success' => true, 'message' => 'Curso creado correctamente.', 'id_curso' => $nuevoId], 201);
}

$buscar = limpiarTexto($_GET['buscar'] ?? '');
$sql = "SELECT id_curso, codigo, nombre, descripcion, creditos, activo FROM CURSOS WHERE 1 = 1";
$params = [];

if ($buscar !== '') {
    $sql .= " AND (codigo LIKE :b1 OR nombre LIKE :b2)";
    $like = "%{$buscar}%";
    $params['b1'] = $like;
    $params['b2'] = $like;
}

$sql .= " ORDER BY codigo ASC";
jsonResponse(['success' => true, 'cursos' => dbSelectAll($pdo, $sql, $params)]);