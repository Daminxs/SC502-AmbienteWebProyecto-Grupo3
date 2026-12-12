<?php
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

$idAdmin = exigirRolApi(['Administrador']);
$metodo  = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'POST') {
    $data           = leerJsonBody();
    $idDestinatario = (int)($data['id_usuario_destinatario'] ?? 0);
    $asunto         = limpiarTexto($data['asunto'] ?? '');
    $contenido      = limpiarTexto($data['contenido'] ?? '');

    if ($idDestinatario <= 0 || $asunto === '' || $contenido === '') {
        jsonResponse(['success' => false, 'message' => 'Selecciona un destinatario e ingresa asunto y mensaje.'], 400);
    }

    $nuevoId = dbInsert($pdo, "
        INSERT INTO MENSAJES (id_usuario_emisor, id_usuario_destinatario, asunto, contenido, leido)
        VALUES (:emisor, :destinatario, :asunto, :contenido, 0)
    ", [
        'emisor'       => $idAdmin,
        'destinatario' => $idDestinatario,
        'asunto'       => $asunto,
        'contenido'    => $contenido
    ]);

    jsonResponse(['success' => true, 'message' => 'Mensaje enviado correctamente.', 'id_mensaje' => $nuevoId], 201);
}

$mensajes = dbSelectAll($pdo, "
    SELECT
        m.id_mensaje, m.id_usuario_emisor, m.id_usuario_destinatario,
        m.asunto, m.contenido, m.fecha_envio, m.leido,
        CONCAT(em.nombre, ' ', em.apellidos) AS emisor_nombre,
        CONCAT(de.nombre, ' ', de.apellidos) AS destinatario_nombre
    FROM MENSAJES m
    INNER JOIN USUARIOS em ON m.id_usuario_emisor = em.id_usuario
    INNER JOIN USUARIOS de ON m.id_usuario_destinatario = de.id_usuario
    WHERE m.id_usuario_emisor = :id1 OR m.id_usuario_destinatario = :id2
    ORDER BY m.fecha_envio DESC
", ['id1' => $idAdmin, 'id2' => $idAdmin]);

jsonResponse(['success' => true, 'mensajes' => $mensajes]);