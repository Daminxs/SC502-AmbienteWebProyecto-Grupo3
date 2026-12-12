<?php

/* =========================================
   CAMPUS VIRTUAL UNIVERSITARIO
   DESCARGA AUTORIZADA DE MATERIALES

   Acceso:
   - Docentes propietarios del grupo.
   - Estudiantes con matrícula activa.

   Los archivos se almacenan fuera
   de la raíz pública del servidor.
   ========================================= */

// =========================================
// 1. SEGURIDAD Y DEPENDENCIAS
// =========================================

$rolesRequeridosApi = [
    "docente",
    "estudiante"
];

require_once __DIR__ . "/verificar_api.php";
require_once __DIR__ . "/materiales_archivos.php";

// =========================================
// 2. FUNCIÓN DE RESPUESTA DE ERROR
// =========================================

function responderErrorDescarga(
    int $codigo,
    string $mensaje
): void {

    http_response_code($codigo);

    header(
        "Content-Type: application/json; charset=UTF-8"
    );

    echo json_encode(
        [
            "success" => false,
            "mensaje" => $mensaje,
            "message" => $mensaje
        ],
        JSON_UNESCAPED_UNICODE |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit();
}

// =========================================
// 3. VALIDAR MÉTODO HTTP
// =========================================

$metodo = $_SERVER["REQUEST_METHOD"] ?? "";

if ($metodo !== "GET") {

    header("Allow: GET");

    responderErrorDescarga(
        405,
        "Método HTTP no permitido."
    );
}

// =========================================
// 4. VALIDAR IDENTIFICADOR DEL MATERIAL
// =========================================

$idRecibido = $_GET["id_material"] ?? null;

if (
    !is_int($idRecibido) &&
    !is_string($idRecibido)
) {

    responderErrorDescarga(
        400,
        "Debe indicar un material válido."
    );
}

$idMaterial = filter_var(
    $idRecibido,
    FILTER_VALIDATE_INT,
    [
        "options" => [
            "min_range" => 1
        ]
    ]
);

if (
    $idMaterial === false ||
    $idMaterial === null
) {

    responderErrorDescarga(
        400,
        "El identificador del material no es válido."
    );
}

// =========================================
// 5. IDENTIFICAR USUARIO AUTENTICADO
// =========================================

// Estos valores provienen exclusivamente
// de verificar_api.php.
//
// No se aceptan identificadores de usuario
// ni roles enviados desde el navegador.

$idUsuario = (int) $idUsuarioApi;

$rolUsuario = $rolActualApi;

// Recurso del archivo.

$archivo = null;

// =========================================
// 6. CONSULTAR PERMISOS EN MYSQL
// =========================================

try {

    // =====================================
    // 6.1 AUTORIZACIÓN DEL DOCENTE
    // =====================================

    if ($rolUsuario === "docente") {

        $sql = "
            SELECT
                m.id_material,
                m.titulo,
                m.enlace
            FROM MATERIALES m
            INNER JOIN GRUPOS g
                ON g.id_grupo = m.id_grupo
            WHERE m.id_material = :id_material
              AND g.id_usuario = :id_usuario
            LIMIT 1
        ";

        $consulta = $pdo->prepare($sql);

        $consulta->execute([
            "id_material" => $idMaterial,
            "id_usuario" => $idUsuario
        ]);

    // =====================================
    // 6.2 AUTORIZACIÓN DEL ESTUDIANTE
    // =====================================

    } elseif ($rolUsuario === "estudiante") {

        $sql = "
            SELECT
                m.id_material,
                m.titulo,
                m.enlace
            FROM MATERIALES m
            INNER JOIN GRUPOS g
                ON g.id_grupo = m.id_grupo
            WHERE m.id_material = :id_material
              AND m.activo = 1
              AND g.activo = 1
              AND EXISTS (
                  SELECT 1
                  FROM MATRICULAS mat
                  WHERE mat.id_grupo = g.id_grupo
                    AND mat.id_usuario = :id_usuario
                    AND mat.estado = 'Activa'
              )
            LIMIT 1
        ";

        $consulta = $pdo->prepare($sql);

        $consulta->execute([
            "id_material" => $idMaterial,
            "id_usuario" => $idUsuario
        ]);

    } else {

        responderErrorDescarga(
            403,
            "No tiene permisos para descargar materiales."
        );
    }

    // =====================================
    // 7. VALIDAR RESULTADO DE LA CONSULTA
    // =====================================

    $material = $consulta->fetch(
        PDO::FETCH_ASSOC
    );

    // Utilizamos la misma respuesta para
    // materiales inexistentes y materiales
    // que no pertenecen al usuario.
    //
    // Así evitamos revelar la existencia
    // de recursos académicos ajenos.

    if (!$material) {

        responderErrorDescarga(
            404,
            "El material solicitado no está disponible."
        );
    }

    // =====================================
    // 8. VALIDAR REFERENCIA DEL ARCHIVO
    // =====================================

    $referencia = $material["enlace"] ?? null;

    // Los materiales que contienen solamente
    // texto o enlaces externos no se descargan
    // mediante este endpoint.

    if (!campusMaterialEsArchivo(
        $referencia
    )) {

        responderErrorDescarga(
            404,
            "El material no contiene un archivo descargable."
        );
    }

    // =====================================
    // 9. LOCALIZAR ARCHIVO PRIVADO
    // =====================================

    // La ruta se obtiene desde una referencia
    // validada de MySQL.
    //
    // Nunca se recibe una ruta física
    // directamente desde el navegador.

    $rutaArchivo = campusMaterialRuta(
        $referencia
    );

    // =====================================
    // 10. PREPARAR NOMBRE DE DESCARGA
    // =====================================

    $extension = strtolower(
        pathinfo(
            $rutaArchivo,
            PATHINFO_EXTENSION
        )
    );

    // Utilizar un nombre controlado evita
    // caracteres peligrosos en las cabeceras.

    $nombreDescarga =
        "material-" .
        (int) $material["id_material"] .
        "." .
        $extension;

    // =====================================
    // 11. ABRIR ARCHIVO
    // =====================================

    $archivo = @fopen(
        $rutaArchivo,
        "rb"
    );

    if ($archivo === false) {

        responderErrorDescarga(
            404,
            "No fue posible acceder al archivo."
        );
    }

    // Obtener información del archivo abierto.

    $informacionArchivo = fstat(
        $archivo
    );

    if (
        $informacionArchivo === false ||
        $informacionArchivo["size"] <= 0
    ) {

        fclose($archivo);

        $archivo = null;

        responderErrorDescarga(
            404,
            "El archivo solicitado no está disponible."
        );
    }

    // =====================================
    // 12. LIBERAR LA SESIÓN PHP
    // =====================================

    // La autorización ya fue comprobada.
    //
    // Liberar la sesión evita bloquear otras
    // solicitudes mientras se descarga
    // un documento.

    if (
        session_status() === PHP_SESSION_ACTIVE
    ) {

        session_write_close();
    }

// =========================================
// 13. MANEJO DE ERRORES
// =========================================

} catch (Throwable $error) {

    if (is_resource($archivo)) {
        fclose($archivo);
    }

    error_log(
        "Error al preparar descarga de material: " .
        $error->getMessage()
    );

    if (
        $error instanceof CampusArchivoException
    ) {

        $codigo = (int) $error->getCode();

        if ($codigo === 404) {

            responderErrorDescarga(
                404,
                "El archivo solicitado no está disponible."
            );
        }

        if ($codigo === 503) {

            responderErrorDescarga(
                503,
                "El servicio de materiales no está disponible."
            );
        }
    }

    responderErrorDescarga(
        500,
        "No fue posible preparar la descarga."
    );
}

// =========================================
// 14. CONFIGURAR CABECERAS DE DESCARGA
// =========================================

http_response_code(200);

// Reemplazar la cabecera JSON
// configurada por verificar_api.php.

header(
    "Content-Type: application/octet-stream"
);

// Forzar la descarga en lugar de ejecutar
// o mostrar directamente el archivo.

header(
    'Content-Disposition: attachment; filename="' .
    $nombreDescarga .
    '"'
);

header("X-Content-Type-Options: nosniff");

header(
    "Cache-Control: no-store, no-cache, " .
    "must-revalidate, max-age=0"
);

header("Pragma: no-cache");

header("Expires: 0");

// =========================================
// 15. ENVIAR ARCHIVO AL NAVEGADOR
// =========================================

// Transmitir el contenido sin cargar
// todo el documento en memoria.

try {

    if (fpassthru($archivo) === false) {

        error_log(
            "Campus Virtual: descarga de material incompleta."
        );
    }

} catch (Throwable $error) {

    // No enviar JSON después de haber
    // iniciado una descarga binaria.

    error_log(
        "Error durante la descarga: " .
        $error->getMessage()
    );

} finally {

    if (is_resource($archivo)) {
        fclose($archivo);
    }
}

exit();