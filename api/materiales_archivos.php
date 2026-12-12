<?php

/* =========================================
   CAMPUS VIRTUAL
   ALMACENAMIENTO SEGURO DE MATERIALES
   ========================================= */

const CAMPUS_TAMANO_MAXIMO_MATERIAL = 10 * 1024 * 1024;

const CAMPUS_PREFIJO_MATERIAL = "privado/materiales/";

// =========================================
// 1. EXCEPCIONES DE ARCHIVOS
// =========================================

class CampusArchivoException extends RuntimeException
{
}

// =========================================
// 2. FORMATOS PERMITIDOS
// =========================================

function campusMaterialTiposPermitidos(): array
{
    return [
        "pdf" => [
            "application/pdf"
        ],

        "doc" => [
            "application/msword",
            "application/x-ole-storage",
            "application/CDFV2"
        ],

        "docx" => [
            "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
            "application/zip"
        ],

        "xls" => [
            "application/vnd.ms-excel",
            "application/x-ole-storage",
            "application/CDFV2"
        ],

        "xlsx" => [
            "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
            "application/zip"
        ],

        "ppt" => [
            "application/vnd.ms-powerpoint",
            "application/x-ole-storage",
            "application/CDFV2"
        ],

        "pptx" => [
            "application/vnd.openxmlformats-officedocument.presentationml.presentation",
            "application/zip"
        ],

        "txt" => [
            "text/plain"
        ],

        "zip" => [
            "application/zip",
            "application/x-zip-compressed"
        ],

        "png" => [
            "image/png"
        ],

        "jpg" => [
            "image/jpeg"
        ],

        "jpeg" => [
            "image/jpeg"
        ]
    ];
}

// =========================================
// 3. NORMALIZAR RUTAS DEL SISTEMA
// =========================================

function campusNormalizarRuta(string $ruta): string
{
    $ruta = str_replace("\\", "/", $ruta);

    $ruta = rtrim($ruta, "/");

    if (DIRECTORY_SEPARATOR === "\\") {
        $ruta = strtolower($ruta);
    }

    return $ruta;
}

function campusRutaDentroDe(
    string $ruta,
    string $directorio
): bool {

    $ruta = campusNormalizarRuta($ruta);

    $directorio = campusNormalizarRuta(
        $directorio
    );

    return $ruta === $directorio ||
        strpos($ruta, $directorio . "/") === 0;
}

// =========================================
// 4. DIRECTORIO PRIVADO
// =========================================

function campusMaterialDirectorio(
    bool $crear = false
): string {

    $directorioProyecto = realpath(
        dirname(__DIR__)
    );

    $directorioPadre = realpath(
        dirname(__DIR__, 2)
    );

    if (
        $directorioProyecto === false ||
        $directorioPadre === false
    ) {

        throw new CampusArchivoException(
            "No fue posible localizar el almacenamiento.",
            500
        );
    }

    $ruta = $directorioPadre .
        DIRECTORY_SEPARATOR .
        "campus_virtual_materiales";

    // Identificar la raíz pública del servidor.

    $raizPublica = $_SERVER["DOCUMENT_ROOT"] ?? "";

    $raizPublicaReal = "";

    if ($raizPublica !== "") {

        $raizPublicaReal = realpath(
            $raizPublica
        );

        if ($raizPublicaReal === false) {

            throw new CampusArchivoException(
                "Configuración del servidor inválida.",
                500
            );
        }
    }

    // Impedir el almacenamiento dentro
    // del repositorio o de la raíz pública.

    if (
        campusRutaDentroDe(
            $ruta,
            $directorioProyecto
        ) ||
        (
            $raizPublicaReal !== "" &&
            campusRutaDentroDe(
                $ruta,
                $raizPublicaReal
            )
        )
    ) {

        throw new CampusArchivoException(
            "El almacenamiento debe estar fuera de la raíz pública.",
            500
        );
    }

    // No aceptar enlaces simbólicos.

    if (is_link($ruta)) {

        throw new CampusArchivoException(
            "La ruta de almacenamiento no es válida.",
            500
        );
    }

    // Crear la carpeta solamente cuando
    // se necesite almacenar un archivo.

    if (!is_dir($ruta) && $crear) {

        if (
            !@mkdir($ruta, 0700, true) &&
            !is_dir($ruta)
        ) {

            throw new CampusArchivoException(
                "No fue posible crear el almacenamiento.",
                500
            );
        }
    }

    $rutaReal = realpath($ruta);

    if (
        $rutaReal === false ||
        !is_dir($rutaReal)
    ) {

        throw new CampusArchivoException(
            "El almacenamiento de materiales no está disponible.",
            500
        );
    }

    // Verificar nuevamente la ruta real.

    if (
        campusRutaDentroDe(
            $rutaReal,
            $directorioProyecto
        ) ||
        (
            $raizPublicaReal !== "" &&
            campusRutaDentroDe(
                $rutaReal,
                $raizPublicaReal
            )
        )
    ) {

        throw new CampusArchivoException(
            "La ubicación del almacenamiento no es segura.",
            500
        );
    }

    return $rutaReal;
}

// =========================================
// 5. VALIDAR DOCUMENTOS OFFICE MODERNOS
// =========================================

function campusValidarDocumentoOffice(
    string $rutaTemporal,
    string $extension
): void {

    $estructuras = [
        "docx" => "word/document.xml",
        "xlsx" => "xl/workbook.xml",
        "pptx" => "ppt/presentation.xml"
    ];

    if (!isset($estructuras[$extension])) {
        return;
    }

    if (!class_exists("ZipArchive")) {

        throw new CampusArchivoException(
            "La validación de documentos Office no está disponible.",
            503
        );
    }

    $zip = new ZipArchive();

    if ($zip->open($rutaTemporal) !== true) {

        throw new CampusArchivoException(
            "El documento Office no es válido.",
            400
        );
    }

    try {

        $estructuraValida =
            $zip->locateName(
                "[Content_Types].xml"
            ) !== false &&
            $zip->locateName(
                $estructuras[$extension]
            ) !== false;

        if (!$estructuraValida) {

            throw new CampusArchivoException(
                "El contenido no corresponde al formato indicado.",
                400
            );
        }

    } finally {

        $zip->close();
    }
}

// =========================================
// 6. GUARDAR UN MATERIAL
// =========================================

function campusMaterialGuardar(
    array $archivo
): string {

    $error = $archivo["error"] ?? null;

    $nombreOriginal = $archivo["name"] ?? null;

    $rutaTemporal = $archivo["tmp_name"] ?? null;

    // Validar estructura de $_FILES.

    if (
        !is_int($error) ||
        !is_string($nombreOriginal) ||
        !is_string($rutaTemporal)
    ) {

        throw new CampusArchivoException(
            "Los datos del archivo no son válidos.",
            400
        );
    }

    // Validar errores de subida.

    if (
        $error === UPLOAD_ERR_INI_SIZE ||
        $error === UPLOAD_ERR_FORM_SIZE
    ) {

        throw new CampusArchivoException(
            "El archivo supera el tamaño permitido.",
            413
        );
    }

    if ($error !== UPLOAD_ERR_OK) {

        throw new CampusArchivoException(
            "No se pudo recibir el archivo.",
            400
        );
    }

    // Comprobar que realmente proviene
    // de una subida HTTP de PHP.

    if (!is_uploaded_file($rutaTemporal)) {

        throw new CampusArchivoException(
            "El archivo recibido no es válido.",
            400
        );
    }

    // Consultar el tamaño real.

    $tamano = filesize($rutaTemporal);

    if ($tamano === false || $tamano <= 0) {

        throw new CampusArchivoException(
            "El archivo está vacío o no es válido.",
            400
        );
    }

    if ($tamano > CAMPUS_TAMANO_MAXIMO_MATERIAL) {

        throw new CampusArchivoException(
            "El archivo supera el máximo de 10 MB.",
            413
        );
    }

    // Validar extensión.

    $extension = strtolower(
        pathinfo(
            $nombreOriginal,
            PATHINFO_EXTENSION
        )
    );

    $tiposPermitidos =
        campusMaterialTiposPermitidos();

    if (!isset($tiposPermitidos[$extension])) {

        throw new CampusArchivoException(
            "La extensión del archivo no está permitida.",
            415
        );
    }

    // Validar el tipo MIME real.

    if (!class_exists("finfo")) {

        throw new CampusArchivoException(
            "La validación de archivos no está disponible.",
            503
        );
    }

    $informacionArchivo = new finfo(
        FILEINFO_MIME_TYPE
    );

    $tipoMime = $informacionArchivo->file(
        $rutaTemporal
    );

    if (
        $tipoMime === false ||
        !in_array(
            $tipoMime,
            $tiposPermitidos[$extension],
            true
        )
    ) {

        throw new CampusArchivoException(
            "El contenido del archivo no coincide con su extensión.",
            415
        );
    }

    // Validar estructura de DOCX, XLSX y PPTX.

    campusValidarDocumentoOffice(
        $rutaTemporal,
        $extension
    );

    // Obtener o crear el almacenamiento privado.

    $directorio = campusMaterialDirectorio(
        true
    );

    // Generar un nombre aleatorio.
    // No utilizar el nombre original.

    $nombreSeguro = bin2hex(
        random_bytes(24)
    ) . "." . $extension;

    $destino = $directorio .
        DIRECTORY_SEPARATOR .
        $nombreSeguro;

    if (!move_uploaded_file(
        $rutaTemporal,
        $destino
    )) {

        throw new CampusArchivoException(
            "No fue posible almacenar el material.",
            500
        );
    }

    // Restringir permisos en sistemas
    // compatibles con chmod.

    if (DIRECTORY_SEPARATOR !== "\\") {
        @chmod($destino, 0600);
    }

    // Devolver una referencia lógica.
    // No devolver la ruta física del servidor.

    return CAMPUS_PREFIJO_MATERIAL .
        $nombreSeguro;
}

// =========================================
// 7. VALIDAR REFERENCIAS DE ARCHIVOS
// =========================================

function campusMaterialEsArchivo(
    $referencia
): bool {

    if (!is_string($referencia)) {
        return false;
    }

    if (
        preg_match(
            '~\Aprivado/materiales/[a-f0-9]{48}\.([a-z0-9]+)\z~',
            $referencia,
            $coincidencias
        ) !== 1
    ) {

        return false;
    }

    $tiposPermitidos =
        campusMaterialTiposPermitidos();

    return isset(
        $tiposPermitidos[$coincidencias[1]]
    );
}

// =========================================
// 8. LOCALIZAR ARCHIVO PRIVADO
// =========================================

function campusMaterialRuta(
    string $referencia
): string {

    if (!campusMaterialEsArchivo(
        $referencia
    )) {

        throw new CampusArchivoException(
            "La referencia del material no es válida.",
            404
        );
    }

    $directorio = campusMaterialDirectorio();

    $nombre = basename($referencia);

    $ruta = $directorio .
        DIRECTORY_SEPARATOR .
        $nombre;

    if (is_link($ruta)) {

        throw new CampusArchivoException(
            "La ruta del material no es válida.",
            404
        );
    }

    $rutaReal = realpath($ruta);

    if (
        $rutaReal === false ||
        !is_file($rutaReal) ||
        !is_readable($rutaReal) ||
        campusNormalizarRuta(
            dirname($rutaReal)
        ) !== campusNormalizarRuta(
            $directorio
        )
    ) {

        throw new CampusArchivoException(
            "El archivo solicitado no está disponible.",
            404
        );
    }

    return $rutaReal;
}

// =========================================
// 9. ELIMINAR ARCHIVO PRIVADO
// =========================================

function campusMaterialBorrar(
    $referencia
): bool {

    // Los enlaces externos no son
    // archivos administrados por el sistema.

    if (!campusMaterialEsArchivo(
        $referencia
    )) {

        return false;
    }

    try {

        $ruta = campusMaterialRuta(
            $referencia
        );

        if (!@unlink($ruta)) {

            error_log(
                "Campus Virtual: no se pudo eliminar un material."
            );

            return false;
        }

        return true;

    } catch (Throwable $error) {

        error_log(
            "Error al eliminar material: " .
            $error->getMessage()
        );

        return false;
    }
}