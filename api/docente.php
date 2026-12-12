<?php

/* =========================================
   CAMPUS VIRTUAL UNIVERSITARIO
   API DEL MÓDULO DOCENTE

   Implementación basada en el módulo
   desarrollado por Nicole Delgado.

   Adaptación:
   - Autenticación mediante sesiones PHP.
   - Autorización por roles y recursos.
   - Protección CSRF.
   - Almacenamiento privado de materiales.
   - Transacciones y validaciones SQL.
   ========================================= */

// =========================================
// 1. SEGURIDAD Y DEPENDENCIAS
// =========================================

$rolesRequeridosApi = ["docente"];

require_once __DIR__ . "/verificar_api.php";
require_once __DIR__ . "/materiales_archivos.php";

// Obtener el docente exclusivamente
// desde la sesión validada en el servidor.

$idDocente = (int) $idUsuarioApi;

const MATRICULA_ACTIVA = "Activa";
const NOTA_MAXIMA = 100;
const VALOR_MAXIMO_GRUPO = 100;

// =========================================
// 2. EXCEPCIONES DE LA API
// =========================================

class CampusDocenteException extends RuntimeException
{
}

function errorDocente(
    int $codigo,
    string $mensaje
): void {

    throw new CampusDocenteException(
        $mensaje,
        $codigo
    );
}

// =========================================
// 3. RESPUESTAS JSON
// =========================================

function responder(
    int $codigo,
    bool $success,
    string $message,
    $data = null
): void {

    http_response_code($codigo);

    $respuesta = [
        "success" => $success,
        "message" => $message,
        "mensaje" => $message
    ];

    if ($data !== null) {
        $respuesta["data"] = $data;
    }

    echo json_encode(
        $respuesta,
        JSON_UNESCAPED_UNICODE |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit();
}

// =========================================
// 4. RECIBIR DATOS DE LAS SOLICITUDES
// =========================================

function leerDatos(): array
{
    $tipoContenido = strtolower(
        trim(
            explode(
                ";",
                $_SERVER["CONTENT_TYPE"] ?? ""
            )[0]
        )
    );

    // Formularios con archivos.

    if (
        $tipoContenido === "multipart/form-data" ||
        $tipoContenido === "application/x-www-form-urlencoded"
    ) {

        return $_POST;
    }

    // Solicitudes JSON.

    if ($tipoContenido !== "application/json") {

        errorDocente(
            415,
            "Formato de solicitud no permitido."
        );
    }

    $contenido = file_get_contents("php://input");

    if ($contenido === false || $contenido === "") {

        errorDocente(
            400,
            "No se recibieron los datos."
        );
    }

    $datos = json_decode(
        $contenido,
        true
    );

    if (
        json_last_error() !== JSON_ERROR_NONE ||
        !is_array($datos)
    ) {

        errorDocente(
            400,
            "Los datos enviados no son válidos."
        );
    }

    return $datos;
}

// =========================================
// 5. VALIDACIONES GENERALES
// =========================================

function entero(
    $valor,
    bool $opcional = false
): ?int {

    if (
        $opcional &&
        ($valor === null || $valor === "")
    ) {

        return null;
    }

    if (
        !is_int($valor) &&
        !is_string($valor)
    ) {

        errorDocente(
            400,
            "El identificador recibido no es válido."
        );
    }

    $numero = filter_var(
        $valor,
        FILTER_VALIDATE_INT,
        [
            "options" => [
                "min_range" => 1
            ]
        ]
    );

    if ($numero === false) {

        errorDocente(
            400,
            "El identificador recibido no es válido."
        );
    }

    return $numero;
}

function texto(
    array $datos,
    string $campo
): string {

    $valor = $datos[$campo] ?? "";

    if (!is_string($valor)) {

        errorDocente(
            400,
            "El campo " . $campo . " no es válido."
        );
    }

    return trim($valor);
}

function booleano(
    array $datos,
    string $campo
): int {

    $valor = $datos[$campo] ?? null;

    if (
        in_array(
            $valor,
            [true, 1, "1", "true"],
            true
        )
    ) {

        return 1;
    }

    if (
        in_array(
            $valor,
            [false, 0, "0", "false"],
            true
        )
    ) {

        return 0;
    }

    errorDocente(
        400,
        "El estado indicado no es válido."
    );

    return 0;
}

function decimalDocente(
    $valor,
    float $minimo,
    float $maximo,
    string $mensaje
): float {

    if (
        !is_string($valor) &&
        !is_int($valor) &&
        !is_float($valor)
    ) {

        errorDocente(400, $mensaje);
    }

    $numero = filter_var(
        $valor,
        FILTER_VALIDATE_FLOAT
    );

    if (
        $numero === false ||
        !is_finite((float) $numero) ||
        $numero < $minimo ||
        $numero > $maximo
    ) {

        errorDocente(400, $mensaje);
    }

    $redondeado = round(
        (float) $numero,
        2
    );

    if (
        abs(
            (float) $numero - $redondeado
        ) > 0.0000001
    ) {

        errorDocente(
            400,
            "El valor admite un máximo de dos decimales."
        );
    }

    return $redondeado;
}

function fechaHora($valor): ?string
{
    if (!is_string($valor)) {
        return null;
    }

    if (
        preg_match(
            '/\A\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2})?\z/',
            $valor
        ) !== 1
    ) {

        return null;
    }

    $formatos = [
        "Y-m-d\TH:i",
        "Y-m-d\TH:i:s",
        "Y-m-d H:i:s",
        "Y-m-d H:i"
    ];

    foreach ($formatos as $formato) {

        $fecha = DateTimeImmutable::createFromFormat(
            "!" . $formato,
            $valor
        );

        if (
            $fecha &&
            $fecha->format($formato) === $valor
        ) {

            return $fecha->format(
                "Y-m-d H:i:s"
            );
        }
    }

    return null;
}

function urlValida(
    string $url
): bool {

    if (
        filter_var(
            $url,
            FILTER_VALIDATE_URL
        ) === false
    ) {

        return false;
    }

    $esquema = strtolower(
        (string) parse_url(
            $url,
            PHP_URL_SCHEME
        )
    );

    return in_array(
        $esquema,
        ["http", "https"],
        true
    );
}

function validarTitulo(
    string $titulo
): void {

    if (
        $titulo === "" ||
        mb_strlen($titulo, "UTF-8") > 150
    ) {

        errorDocente(
            400,
            "El título es obligatorio y admite un máximo de 150 caracteres."
        );
    }
}

function validarTextoLargo(
    string $valor
): void {

    // Límite conservador para columnas TEXT.

    if (strlen($valor) > 65535) {

        errorDocente(
            400,
            "El texto supera el tamaño permitido."
        );
    }
}

function validarObservaciones(
    string $observaciones
): void {

    if (
        mb_strlen(
            $observaciones,
            "UTF-8"
        ) > 2000
    ) {

        errorDocente(
            400,
            "Las observaciones no pueden superar 2000 caracteres."
        );
    }
}

// =========================================
// 6. FUNCIONES DE CONSULTA PDO
// =========================================

function consultarDocente(
    PDO $pdo,
    string $sql,
    array $parametros = []
): PDOStatement {

    $stmt = $pdo->prepare($sql);

    $stmt->execute($parametros);

    return $stmt;
}

// =========================================
// 7. VALIDAR PERTENENCIA DE RECURSOS
// =========================================

function grupoDelDocente(
    PDO $pdo,
    int $idGrupo,
    int $idDocente,
    bool $bloquear = false
) {

    $sql = "
        SELECT
            g.id_grupo,
            g.activo,
            c.nombre AS curso
        FROM GRUPOS g
        INNER JOIN CURSOS c
            ON c.id_curso = g.id_curso
        WHERE g.id_grupo = ?
          AND g.id_usuario = ?
    ";

    if ($bloquear) {
        $sql .= " FOR UPDATE";
    }

    return consultarDocente(
        $pdo,
        $sql,
        [$idGrupo, $idDocente]
    )->fetch();
}

function materialDelDocente(
    PDO $pdo,
    int $idMaterial,
    int $idDocente,
    bool $bloquear = false
) {

    $sql = "
        SELECT
            m.id_material,
            m.id_grupo,
            m.enlace,
            m.activo
        FROM MATERIALES m
        INNER JOIN GRUPOS g
            ON g.id_grupo = m.id_grupo
        WHERE m.id_material = ?
          AND g.id_usuario = ?
    ";

    if ($bloquear) {
        $sql .= " FOR UPDATE";
    }

    return consultarDocente(
        $pdo,
        $sql,
        [$idMaterial, $idDocente]
    )->fetch();
}

function actividadDelDocente(
    PDO $pdo,
    int $idActividad,
    int $idDocente,
    bool $bloquear = false
) {

    $sql = "
        SELECT
            a.*,
            c.codigo,
            c.nombre AS curso,
            g.numero_grupo
        FROM ACTIVIDADES a
        INNER JOIN GRUPOS g
            ON g.id_grupo = a.id_grupo
        INNER JOIN CURSOS c
            ON c.id_curso = g.id_curso
        WHERE a.id_actividad = ?
          AND g.id_usuario = ?
    ";

    if ($bloquear) {
        $sql .= " FOR UPDATE";
    }

    return consultarDocente(
        $pdo,
        $sql,
        [$idActividad, $idDocente]
    )->fetch();
}

function entregaDelDocente(
    PDO $pdo,
    int $idEntrega,
    int $idDocente,
    bool $bloquear = false
) {

    $sql = "
        SELECT
            e.id_entrega,
            a.id_grupo,
            a.titulo AS actividad,
            m.id_usuario AS id_estudiante
        FROM ENTREGAS e
        INNER JOIN ACTIVIDADES a
            ON a.id_actividad = e.id_actividad
        INNER JOIN GRUPOS g
            ON g.id_grupo = a.id_grupo
        INNER JOIN MATRICULAS m
            ON m.id_matricula = e.id_matricula
           AND m.id_grupo = a.id_grupo
        WHERE e.id_entrega = ?
          AND g.id_usuario = ?
    ";

    if ($bloquear) {
        $sql .= " FOR UPDATE";
    }

    return consultarDocente(
        $pdo,
        $sql,
        [$idEntrega, $idDocente]
    )->fetch();
}

function matriculaDelDocente(
    PDO $pdo,
    int $idMatricula,
    int $idDocente,
    bool $bloquear = false
) {

    $sql = "
        SELECT
            m.id_matricula,
            m.id_grupo,
            m.id_usuario AS id_estudiante,
            m.estado,
            c.nombre AS curso
        FROM MATRICULAS m
        INNER JOIN GRUPOS g
            ON g.id_grupo = m.id_grupo
        INNER JOIN CURSOS c
            ON c.id_curso = g.id_curso
        WHERE m.id_matricula = ?
          AND g.id_usuario = ?
    ";

    if ($bloquear) {
        $sql .= " FOR UPDATE";
    }

    return consultarDocente(
        $pdo,
        $sql,
        [$idMatricula, $idDocente]
    )->fetch();
}

function exigirGrupoDocente(
    PDO $pdo,
    int $idGrupo,
    int $idDocente
): void {

    if (
        !grupoDelDocente(
            $pdo,
            $idGrupo,
            $idDocente
        )
    ) {

        errorDocente(
            404,
            "Curso no encontrado."
        );
    }
}

// =========================================
// 8. TRANSACCIONES Y BLOQUEOS
// =========================================

function iniciarTransaccionGrupo(
    PDO $pdo,
    int $idGrupo,
    int $idDocente
): void {

    $pdo->beginTransaction();

    // Bloquear el grupo para serializar
    // las modificaciones académicas.

    if (
        !grupoDelDocente(
            $pdo,
            $idGrupo,
            $idDocente,
            true
        )
    ) {

        errorDocente(
            404,
            "Curso no encontrado."
        );
    }
}

function recursoParaEscritura(
    PDO $pdo,
    string $funcionConsulta,
    int $idRecurso,
    int $idDocente,
    string $mensaje
): array {

    // Identificar el grupo del recurso.

    $recurso = $funcionConsulta(
        $pdo,
        $idRecurso,
        $idDocente
    );

    if (!$recurso) {
        errorDocente(404, $mensaje);
    }

    $idGrupo = (int) $recurso["id_grupo"];

    // Bloquear primero el grupo.

    iniciarTransaccionGrupo(
        $pdo,
        $idGrupo,
        $idDocente
    );

    // Comprobar nuevamente el recurso
    // dentro de la transacción.

    $recursoActual = $funcionConsulta(
        $pdo,
        $idRecurso,
        $idDocente,
        true
    );

    if (
        !$recursoActual ||
        (int) $recursoActual["id_grupo"] !== $idGrupo
    ) {

        errorDocente(404, $mensaje);
    }

    return $recursoActual;
}

// =========================================
// 9. VALIDAR PESO DE ACTIVIDADES
// =========================================

function validarPesoActividad(
    PDO $pdo,
    int $idGrupo,
    float $puntaje,
    int $idActividad = 0
): void {

    $stmt = consultarDocente(
        $pdo,
        "
            SELECT COALESCE(
                SUM(puntaje_maximo),
                0
            )
            FROM ACTIVIDADES
            WHERE id_grupo = ?
              AND activo = 1
              AND id_actividad <> ?
        ",
        [$idGrupo, $idActividad]
    );

    // Utilizar centésimas enteras para
    // evitar errores de precisión decimal.

    $usado = (int) round(
        (float) $stmt->fetchColumn() * 100
    );

    $nuevo = (int) round(
        $puntaje * 100
    );

    $limite = VALOR_MAXIMO_GRUPO * 100;

    if ($usado + $nuevo > $limite) {

        $disponible = max(
            0,
            ($limite - $usado) / 100
        );

        errorDocente(
            400,
            "El valor total del curso supera el 100 %. Disponible: " .
            $disponible .
            " %."
        );
    }
}

// =========================================
// 10. NOTIFICACIONES
// =========================================

function notificarGrupo(
    PDO $pdo,
    int $idGrupo,
    string $titulo,
    string $mensaje
): void {

    consultarDocente(
        $pdo,
        "
            INSERT INTO NOTIFICACIONES
                (id_usuario, titulo, mensaje)
            SELECT
                m.id_usuario,
                ?,
                ?
            FROM MATRICULAS m
            INNER JOIN USUARIOS u
                ON u.id_usuario = m.id_usuario
            INNER JOIN ROLES r
                ON r.id_rol = u.id_rol
            WHERE m.id_grupo = ?
              AND m.estado = ?
              AND u.estado = 1
              AND LOWER(TRIM(r.descripcion)) = 'estudiante'
        ",
        [
            $titulo,
            $mensaje,
            $idGrupo,
            MATRICULA_ACTIVA
        ]
    );
}

function notificarEstudiante(
    PDO $pdo,
    int $idEstudiante,
    string $titulo,
    string $mensaje
): void {

    consultarDocente(
        $pdo,
        "
            INSERT INTO NOTIFICACIONES
                (id_usuario, titulo, mensaje)
            VALUES (?, ?, ?)
        ",
        [
            $idEstudiante,
            $titulo,
            $mensaje
        ]
    );
}

// =========================================
// 11. CONFIGURACIÓN DE LA SOLICITUD
// =========================================

$metodo = $_SERVER["REQUEST_METHOD"] ?? "";

$accion = $_GET["accion"] ?? "";

// Control de archivos nuevos para limpiar
// el almacenamiento si una operación falla.

$archivoPendiente = null;

$confirmandoArchivo = false;

// =========================================
// 12. OPERACIONES DEL MÓDULO DOCENTE
// =========================================

try {

    if (
        !is_string($accion) ||
        trim($accion) === ""
    ) {

        errorDocente(
            400,
            "Debe indicar una acción válida."
        );
    }

    // El docente ya fue verificado por
    // verificar_api.php.

    $docente = [
        "id_usuario" => $idDocente,
        "nombre" => $usuarioActualApi["nombre"],
        "apellidos" => $usuarioActualApi["apellidos"],
        "correo" => $usuarioActualApi["correo"]
    ];

    switch ($metodo . ":" . $accion) {

        // =====================================
        // 12.1 PANEL PRINCIPAL
        // =====================================

        case "GET:dashboard":

            $resumen = [];

            $resumen["grupos_activos"] = (int)
                consultarDocente(
                    $pdo,
                    "
                        SELECT COUNT(*)
                        FROM GRUPOS
                        WHERE id_usuario = ?
                          AND activo = 1
                    ",
                    [$idDocente]
                )->fetchColumn();

            $resumen["estudiantes"] = (int)
                consultarDocente(
                    $pdo,
                    "
                        SELECT COUNT(
                            DISTINCT m.id_usuario
                        )
                        FROM MATRICULAS m
                        INNER JOIN GRUPOS g
                            ON g.id_grupo = m.id_grupo
                        WHERE g.id_usuario = ?
                          AND g.activo = 1
                          AND m.estado = ?
                    ",
                    [
                        $idDocente,
                        MATRICULA_ACTIVA
                    ]
                )->fetchColumn();

            $resumen["por_calificar"] = (int)
                consultarDocente(
                    $pdo,
                    "
                        SELECT COUNT(*)
                        FROM ENTREGAS e
                        INNER JOIN ACTIVIDADES a
                            ON a.id_actividad = e.id_actividad
                        INNER JOIN GRUPOS g
                            ON g.id_grupo = a.id_grupo
                        INNER JOIN MATRICULAS m
                            ON m.id_matricula = e.id_matricula
                           AND m.id_grupo = a.id_grupo
                        WHERE g.id_usuario = ?
                          AND e.nota_obtenida IS NULL
                    ",
                    [$idDocente]
                )->fetchColumn();

            $resumen["actividades_abiertas"] = (int)
                consultarDocente(
                    $pdo,
                    "
                        SELECT COUNT(*)
                        FROM ACTIVIDADES a
                        INNER JOIN GRUPOS g
                            ON g.id_grupo = a.id_grupo
                        WHERE g.id_usuario = ?
                          AND g.activo = 1
                          AND a.activo = 1
                          AND a.fecha_limite >= NOW()
                    ",
                    [$idDocente]
                )->fetchColumn();

            // Entregas pendientes.

            $pendientes = consultarDocente(
                $pdo,
                "
                    SELECT
                        e.id_entrega,
                        e.fecha_entrega,
                        a.id_actividad,
                        a.titulo AS actividad,
                        g.id_grupo,
                        c.nombre AS curso,
                        CONCAT(
                            u.nombre,
                            ' ',
                            u.apellidos
                        ) AS estudiante,
                        (
                            e.fecha_entrega > a.fecha_limite
                        ) AS tardia
                    FROM ENTREGAS e
                    INNER JOIN ACTIVIDADES a
                        ON a.id_actividad = e.id_actividad
                    INNER JOIN GRUPOS g
                        ON g.id_grupo = a.id_grupo
                    INNER JOIN CURSOS c
                        ON c.id_curso = g.id_curso
                    INNER JOIN MATRICULAS m
                        ON m.id_matricula = e.id_matricula
                       AND m.id_grupo = a.id_grupo
                    INNER JOIN USUARIOS u
                        ON u.id_usuario = m.id_usuario
                    WHERE g.id_usuario = ?
                      AND e.nota_obtenida IS NULL
                    ORDER BY e.fecha_entrega ASC
                    LIMIT 6
                ",
                [$idDocente]
            )->fetchAll();

            // Próximas actividades.

            $proximasActividades = consultarDocente(
                $pdo,
                "
                    SELECT
                        a.id_actividad,
                        a.titulo,
                        a.fecha_limite,
                        g.id_grupo,
                        c.nombre AS curso
                    FROM ACTIVIDADES a
                    INNER JOIN GRUPOS g
                        ON g.id_grupo = a.id_grupo
                    INNER JOIN CURSOS c
                        ON c.id_curso = g.id_curso
                    WHERE g.id_usuario = ?
                      AND g.activo = 1
                      AND a.activo = 1
                      AND a.fecha_limite >= NOW()
                    ORDER BY a.fecha_limite ASC
                    LIMIT 5
                ",
                [$idDocente]
            )->fetchAll();

            // Próximos eventos.

            $proximosEventos = consultarDocente(
                $pdo,
                "
                    SELECT
                        ev.id_evento,
                        ev.titulo,
                        ev.fecha_inicio,
                        ev.lugar,
                        c.nombre AS curso
                    FROM EVENTOS ev
                    INNER JOIN GRUPOS g
                        ON g.id_grupo = ev.id_grupo
                    INNER JOIN CURSOS c
                        ON c.id_curso = g.id_curso
                    WHERE g.id_usuario = ?
                      AND g.activo = 1
                      AND ev.fecha_inicio >= NOW()
                    ORDER BY ev.fecha_inicio ASC
                    LIMIT 5
                ",
                [$idDocente]
            )->fetchAll();

            responder(
                200,
                true,
                "Dashboard cargado.",
                [
                    "docente" => $docente,
                    "resumen" => $resumen,
                    "entregas_pendientes" => $pendientes,
                    "proximas_actividades" => $proximasActividades,
                    "proximos_eventos" => $proximosEventos
                ]
            );

        // =====================================
        // 12.2 CURSOS ASIGNADOS
        // =====================================

        case "GET:cursos":

            $grupos = consultarDocente(
                $pdo,
                "
                    SELECT
                        g.id_grupo,
                        g.numero_grupo,
                        g.cupo_maximo,
                        g.activo,
                        c.codigo,
                        c.nombre,
                        c.descripcion,
                        c.creditos,
                        p.nombre AS periodo,

                        (
                            SELECT COUNT(*)
                            FROM MATRICULAS m
                            WHERE m.id_grupo = g.id_grupo
                              AND m.estado = ?
                        ) AS estudiantes,

                        (
                            SELECT COUNT(*)
                            FROM ACTIVIDADES a
                            WHERE a.id_grupo = g.id_grupo
                              AND a.activo = 1
                        ) AS actividades,

                        (
                            SELECT COUNT(*)
                            FROM ENTREGAS e
                            INNER JOIN ACTIVIDADES a
                                ON a.id_actividad = e.id_actividad
                            INNER JOIN MATRICULAS m
                                ON m.id_matricula = e.id_matricula
                               AND m.id_grupo = a.id_grupo
                            WHERE a.id_grupo = g.id_grupo
                              AND e.nota_obtenida IS NULL
                        ) AS por_calificar

                    FROM GRUPOS g
                    INNER JOIN CURSOS c
                        ON c.id_curso = g.id_curso
                    INNER JOIN PERIODOS p
                        ON p.id_periodo = g.id_periodo
                    WHERE g.id_usuario = ?
                    ORDER BY
                        g.activo DESC,
                        p.fecha_inicio DESC,
                        c.nombre ASC
                ",
                [
                    MATRICULA_ACTIVA,
                    $idDocente
                ]
            )->fetchAll();

            $filasHorarios = consultarDocente(
                $pdo,
                "
                    SELECT
                        h.id_grupo,
                        h.dia_semana,
                        h.hora_inicio,
                        h.hora_fin,
                        h.aula
                    FROM HORARIOS_GRUPO h
                    INNER JOIN GRUPOS g
                        ON g.id_grupo = h.id_grupo
                    WHERE g.id_usuario = ?
                    ORDER BY
                        h.dia_semana,
                        h.hora_inicio
                ",
                [$idDocente]
            )->fetchAll();

            $horarios = [];

            foreach ($filasHorarios as $horario) {

                $horarios[
                    $horario["id_grupo"]
                ][] = $horario;
            }

            foreach ($grupos as &$grupo) {

                $grupo["horarios"] =
                    $horarios[
                        $grupo["id_grupo"]
                    ] ?? [];
            }

            unset($grupo);

            responder(
                200,
                true,
                "Cursos asignados.",
                $grupos
            );

        // =====================================
        // 12.3 LISTAR MATERIALES
        // =====================================

        case "GET:materiales":

            $idGrupo = entero(
                $_GET["id_grupo"] ?? null
            );

            exigirGrupoDocente(
                $pdo,
                $idGrupo,
                $idDocente
            );

            $materiales = consultarDocente(
                $pdo,
                "
                    SELECT
                        id_material,
                        titulo,
                        descripcion,
                        enlace,
                        fecha_publicacion,
                        activo
                    FROM MATERIALES
                    WHERE id_grupo = ?
                    ORDER BY fecha_publicacion DESC
                ",
                [$idGrupo]
            )->fetchAll();

            responder(
                200,
                true,
                "Materiales del curso.",
                $materiales
            );

        // =====================================
        // 12.4 CREAR O EDITAR MATERIAL
        // =====================================

        case "POST:material_guardar":

            $datos = leerDatos();

            $idMaterial = entero(
                $datos["id_material"] ?? null,
                true
            );

            $titulo = texto(
                $datos,
                "titulo"
            );

            $descripcion = texto(
                $datos,
                "descripcion"
            );

            $enlace = texto(
                $datos,
                "enlace"
            );

            validarTitulo($titulo);

            validarTextoLargo($descripcion);

            $archivo = $_FILES["archivo"] ?? null;

            if (
                $archivo !== null &&
                !is_array($archivo)
            ) {

                errorDocente(
                    400,
                    "El archivo recibido no es válido."
                );
            }

            $hayArchivo =
                $archivo !== null &&
                (
                    $archivo["error"] ?? null
                ) !== UPLOAD_ERR_NO_FILE;

            if (
                !$hayArchivo &&
                $enlace !== "" &&
                !urlValida($enlace)
            ) {

                errorDocente(
                    400,
                    "El enlace debe ser una URL HTTP o HTTPS válida."
                );
            }

            $anterior = null;

            // Edición de un material.

            if ($idMaterial !== null) {

                $anterior = recursoParaEscritura(
                    $pdo,
                    "materialDelDocente",
                    $idMaterial,
                    $idDocente,
                    "Material no encontrado."
                );

                $idGrupo = (int)
                    $anterior["id_grupo"];

            } else {

                // Publicación de un material.

                $idGrupo = entero(
                    $datos["id_grupo"] ?? null
                );

                iniciarTransaccionGrupo(
                    $pdo,
                    $idGrupo,
                    $idDocente
                );
            }

            // Conservar el archivo anterior
            // cuando no se sube un reemplazo.

            $conservaArchivo =
                $anterior !== null &&
                !$hayArchivo &&
                $enlace === "" &&
                campusMaterialEsArchivo(
                    $anterior["enlace"]
                );

            if (
                $descripcion === "" &&
                $enlace === "" &&
                !$hayArchivo &&
                !$conservaArchivo
            ) {

                errorDocente(
                    400,
                    "Agregue una descripción, un enlace o un archivo."
                );
            }

            $ruta = $enlace !== ""
                ? $enlace
                : null;

            if ($hayArchivo) {

                // Guardar fuera del repositorio
                // y de la raíz pública.

                $archivoPendiente =
                    campusMaterialGuardar(
                        $archivo
                    );

                $ruta = $archivoPendiente;

            } elseif ($conservaArchivo) {

                $ruta = $anterior["enlace"];
            }

            // Actualizar material existente.

            if ($idMaterial !== null) {

                consultarDocente(
                    $pdo,
                    "
                        UPDATE MATERIALES
                        SET
                            titulo = ?,
                            descripcion = ?,
                            enlace = ?
                        WHERE id_material = ?
                    ",
                    [
                        $titulo,
                        $descripcion !== ""
                            ? $descripcion
                            : null,
                        $ruta,
                        $idMaterial
                    ]
                );

                $confirmandoArchivo =
                    $archivoPendiente !== null;

                $pdo->commit();

                $archivoPendiente = null;
                $confirmandoArchivo = false;

                // Eliminar el archivo anterior
                // solamente después del commit.

                if (
                    $anterior["enlace"] !== $ruta
                ) {

                    campusMaterialBorrar(
                        $anterior["enlace"]
                    );
                }

                responder(
                    200,
                    true,
                    "Material actualizado."
                );
            }

            // Insertar material nuevo.

            consultarDocente(
                $pdo,
                "
                    INSERT INTO MATERIALES
                        (
                            id_grupo,
                            titulo,
                            descripcion,
                            enlace
                        )
                    VALUES (?, ?, ?, ?)
                ",
                [
                    $idGrupo,
                    $titulo,
                    $descripcion !== ""
                        ? $descripcion
                        : null,
                    $ruta
                ]
            );

            $nuevoId = (int)
                $pdo->lastInsertId();

            notificarGrupo(
                $pdo,
                $idGrupo,
                "Nuevo material",
                "Se publicó el material: " . $titulo
            );

            $confirmandoArchivo =
                $archivoPendiente !== null;

            $pdo->commit();

            $archivoPendiente = null;
            $confirmandoArchivo = false;

            responder(
                201,
                true,
                "Material publicado.",
                [
                    "id_material" => $nuevoId
                ]
            );

        // =====================================
        // 12.5 CAMBIAR ESTADO DE MATERIAL
        // =====================================

        case "PUT:material_estado":

            $datos = leerDatos();

            $idMaterial = entero(
                $datos["id_material"] ?? null
            );

            $activo = booleano(
                $datos,
                "activo"
            );

            recursoParaEscritura(
                $pdo,
                "materialDelDocente",
                $idMaterial,
                $idDocente,
                "Material no encontrado."
            );

            consultarDocente(
                $pdo,
                "
                    UPDATE MATERIALES
                    SET activo = ?
                    WHERE id_material = ?
                ",
                [$activo, $idMaterial]
            );

            $pdo->commit();

            responder(
                200,
                true,
                $activo
                    ? "Material visible para los estudiantes."
                    : "Material oculto para los estudiantes."
            );

        // =====================================
        // 12.6 ELIMINAR MATERIAL
        // =====================================

        case "DELETE:material_eliminar":

            $idMaterial = entero(
                $_GET["id_material"] ?? null
            );

            $material = recursoParaEscritura(
                $pdo,
                "materialDelDocente",
                $idMaterial,
                $idDocente,
                "Material no encontrado."
            );

            consultarDocente(
                $pdo,
                "
                    DELETE FROM MATERIALES
                    WHERE id_material = ?
                ",
                [$idMaterial]
            );

            $pdo->commit();

            // Eliminar el archivo físico
            // después de eliminar su referencia.

            campusMaterialBorrar(
                $material["enlace"]
            );

            responder(
                200,
                true,
                "Material eliminado."
            );

        // =====================================
        // 12.7 LISTAR ACTIVIDADES
        // =====================================

        case "GET:actividades":

            $idGrupo = entero(
                $_GET["id_grupo"] ?? null
            );

            exigirGrupoDocente(
                $pdo,
                $idGrupo,
                $idDocente
            );

            $actividades = consultarDocente(
                $pdo,
                "
                    SELECT
                        a.id_actividad,
                        a.titulo,
                        a.instrucciones,
                        a.fecha_limite,
                        a.puntaje_maximo,
                        a.activo,

                        (
                            SELECT COUNT(*)
                            FROM ENTREGAS e
                            INNER JOIN MATRICULAS m
                                ON m.id_matricula = e.id_matricula
                            WHERE e.id_actividad = a.id_actividad
                              AND m.id_grupo = a.id_grupo
                        ) AS entregadas,

                        (
                            SELECT COUNT(*)
                            FROM ENTREGAS e
                            INNER JOIN MATRICULAS m
                                ON m.id_matricula = e.id_matricula
                            WHERE e.id_actividad = a.id_actividad
                              AND m.id_grupo = a.id_grupo
                              AND e.nota_obtenida IS NULL
                        ) AS por_calificar

                    FROM ACTIVIDADES a
                    WHERE a.id_grupo = ?
                    ORDER BY a.fecha_limite ASC
                ",
                [$idGrupo]
            )->fetchAll();

            $total = 0;

            foreach ($actividades as $actividad) {

                if ((int) $actividad["activo"] === 1) {

                    $total += (int) round(
                        (float)
                            $actividad["puntaje_maximo"]
                        * 100
                    );
                }
            }

            responder(
                200,
                true,
                "Actividades del curso.",
                [
                    "actividades" => $actividades,
                    "valor_total" => $total / 100
                ]
            );

        // =====================================
        // 12.8 CREAR ACTIVIDAD
        // 12.9 EDITAR ACTIVIDAD
        // =====================================

        case "POST:actividad_crear":
        case "PUT:actividad_editar":

            $datos = leerDatos();

            $titulo = texto(
                $datos,
                "titulo"
            );

            $instrucciones = texto(
                $datos,
                "instrucciones"
            );

            $puntaje = decimalDocente(
                $datos["puntaje_maximo"] ?? null,
                0.01,
                VALOR_MAXIMO_GRUPO,
                "El valor de la actividad debe estar entre 0.01 y 100."
            );

            $fechaLimite = fechaHora(
                $datos["fecha_limite"] ?? null
            );

            validarTitulo($titulo);

            validarTextoLargo($instrucciones);

            if ($instrucciones === "") {

                errorDocente(
                    400,
                    "Las instrucciones son obligatorias."
                );
            }

            if ($fechaLimite === null) {

                errorDocente(
                    400,
                    "Indique una fecha límite válida."
                );
            }

            $idActividad = 0;

            $actividadActiva = true;

            if ($accion === "actividad_crear") {

                $idGrupo = entero(
                    $datos["id_grupo"] ?? null
                );

                iniciarTransaccionGrupo(
                    $pdo,
                    $idGrupo,
                    $idDocente
                );

                // Utilizar la fecha de MySQL
                // como referencia del servidor.

                $fechaActual = $pdo->query(
                    "SELECT NOW()"
                )->fetchColumn();

                if ($fechaLimite <= $fechaActual) {

                    errorDocente(
                        400,
                        "La fecha límite debe ser posterior a la fecha actual."
                    );
                }

            } else {

                $idActividad = entero(
                    $datos["id_actividad"] ?? null
                );

                $actividad = recursoParaEscritura(
                    $pdo,
                    "actividadDelDocente",
                    $idActividad,
                    $idDocente,
                    "Actividad no encontrada."
                );

                $idGrupo = (int)
                    $actividad["id_grupo"];

                $actividadActiva =
                    (int) $actividad["activo"] === 1;
            }

            // Solo las actividades activas
            // cuentan para el peso del curso.

            if ($actividadActiva) {

                validarPesoActividad(
                    $pdo,
                    $idGrupo,
                    $puntaje,
                    $idActividad
                );
            }

            // Crear una actividad nueva.

            if ($accion === "actividad_crear") {

                consultarDocente(
                    $pdo,
                    "
                        INSERT INTO ACTIVIDADES
                            (
                                id_grupo,
                                titulo,
                                instrucciones,
                                fecha_limite,
                                puntaje_maximo
                            )
                        VALUES (?, ?, ?, ?, ?)
                    ",
                    [
                        $idGrupo,
                        $titulo,
                        $instrucciones,
                        $fechaLimite,
                        $puntaje
                    ]
                );

                $nuevoId = (int)
                    $pdo->lastInsertId();

                $fechaNotificacion =
                    DateTimeImmutable::createFromFormat(
                        "Y-m-d H:i:s",
                        $fechaLimite
                    )->format("d/m/Y H:i");

                notificarGrupo(
                    $pdo,
                    $idGrupo,
                    "Nueva actividad",
                    $titulo .
                    " - fecha límite: " .
                    $fechaNotificacion
                );

                $pdo->commit();

                responder(
                    201,
                    true,
                    "Actividad creada.",
                    [
                        "id_actividad" => $nuevoId
                    ]
                );
            }

            // Editar una actividad existente.

            consultarDocente(
                $pdo,
                "
                    UPDATE ACTIVIDADES
                    SET
                        titulo = ?,
                        instrucciones = ?,
                        fecha_limite = ?,
                        puntaje_maximo = ?
                    WHERE id_actividad = ?
                ",
                [
                    $titulo,
                    $instrucciones,
                    $fechaLimite,
                    $puntaje,
                    $idActividad
                ]
            );

            $pdo->commit();

            responder(
                200,
                true,
                "Actividad actualizada."
            );

        // =====================================
        // 12.10 CAMBIAR ESTADO DE ACTIVIDAD
        // =====================================

        case "PUT:actividad_estado":

            $datos = leerDatos();

            $idActividad = entero(
                $datos["id_actividad"] ?? null
            );

            $activo = booleano(
                $datos,
                "activo"
            );

            $actividad = recursoParaEscritura(
                $pdo,
                "actividadDelDocente",
                $idActividad,
                $idDocente,
                "Actividad no encontrada."
            );

            // Comprobar el porcentaje total
            // antes de activar una actividad.

            if ($activo === 1) {

                validarPesoActividad(
                    $pdo,
                    (int) $actividad["id_grupo"],
                    (float)
                        $actividad["puntaje_maximo"],
                    $idActividad
                );
            }

            consultarDocente(
                $pdo,
                "
                    UPDATE ACTIVIDADES
                    SET activo = ?
                    WHERE id_actividad = ?
                ",
                [
                    $activo,
                    $idActividad
                ]
            );

            $pdo->commit();

            responder(
                200,
                true,
                $activo
                    ? "Actividad activada."
                    : "Actividad desactivada."
            );

        // =====================================
        // 12.11 ELIMINAR ACTIVIDAD
        // =====================================

        case "DELETE:actividad_eliminar":

            $idActividad = entero(
                $_GET["id_actividad"] ?? null
            );

            recursoParaEscritura(
                $pdo,
                "actividadDelDocente",
                $idActividad,
                $idDocente,
                "Actividad no encontrada."
            );

            // No eliminar actividades que
            // contienen trabajos de estudiantes.

            $cantidadEntregas = (int)
                consultarDocente(
                    $pdo,
                    "
                        SELECT COUNT(*)
                        FROM ENTREGAS
                        WHERE id_actividad = ?
                    ",
                    [$idActividad]
                )->fetchColumn();

            if ($cantidadEntregas > 0) {

                errorDocente(
                    409,
                    "La actividad ya tiene entregas. Puede desactivarla en lugar de eliminarla."
                );
            }

            consultarDocente(
                $pdo,
                "
                    DELETE FROM ACTIVIDADES
                    WHERE id_actividad = ?
                ",
                [$idActividad]
            );

            $pdo->commit();

            responder(
                200,
                true,
                "Actividad eliminada."
            );

        // =====================================
        // 12.12 CONSULTAR ENTREGAS
        // =====================================

        case "GET:entregas":

            $idActividad = entero(
                $_GET["id_actividad"] ?? null
            );

            $actividad = actividadDelDocente(
                $pdo,
                $idActividad,
                $idDocente
            );

            if (!$actividad) {

                errorDocente(
                    404,
                    "Actividad no encontrada."
                );
            }

            $filas = consultarDocente(
                $pdo,
                "
                    SELECT
                        m.id_matricula,
                        CONCAT(
                            u.nombre,
                            ' ',
                            u.apellidos
                        ) AS estudiante,
                        u.correo,
                        e.id_entrega,
                        e.contenido,
                        e.fecha_entrega,
                        e.estado,
                        e.nota_obtenida,
                        e.observaciones
                    FROM MATRICULAS m
                    INNER JOIN USUARIOS u
                        ON u.id_usuario = m.id_usuario
                    LEFT JOIN ENTREGAS e
                        ON e.id_matricula = m.id_matricula
                       AND e.id_actividad = ?
                    WHERE m.id_grupo = ?
                      AND (
                          m.estado = ?
                          OR e.id_entrega IS NOT NULL
                      )
                    ORDER BY
                        u.apellidos ASC,
                        u.nombre ASC
                ",
                [
                    $idActividad,
                    $actividad["id_grupo"],
                    MATRICULA_ACTIVA
                ]
            )->fetchAll();

            foreach ($filas as &$fila) {

                $fila["tardia"] =
                    $fila["id_entrega"] !== null &&
                    $fila["fecha_entrega"] >
                        $actividad["fecha_limite"];

                if ($fila["id_entrega"] === null) {

                    $fila["estado_mostrar"] =
                        "Sin entregar";

                } elseif (
                    $fila["nota_obtenida"] !== null
                ) {

                    $fila["estado_mostrar"] =
                        "Calificada";

                } elseif ($fila["tardia"]) {

                    $fila["estado_mostrar"] =
                        "Entrega tardía";

                } else {

                    $fila["estado_mostrar"] =
                        $fila["estado"] ?: "Entregada";
                }
            }

            unset($fila);

            responder(
                200,
                true,
                "Entregas de la actividad.",
                [
                    "actividad" => $actividad,
                    "entregas" => $filas
                ]
            );

        // =====================================
        // 12.13 CALIFICAR ENTREGA
        // =====================================

        case "PUT:calificar":

            $datos = leerDatos();

            $idEntrega = entero(
                $datos["id_entrega"] ?? null
            );

            // Cada entrega se califica
            // mediante una nota de 0 a 100.

            $nota = decimalDocente(
                $datos["nota_obtenida"] ?? null,
                0,
                NOTA_MAXIMA,
                "La nota debe estar entre 0 y 100."
            );

            $observaciones = texto(
                $datos,
                "observaciones"
            );

            validarObservaciones(
                $observaciones
            );

            $entrega = recursoParaEscritura(
                $pdo,
                "entregaDelDocente",
                $idEntrega,
                $idDocente,
                "Entrega no encontrada."
            );

            consultarDocente(
                $pdo,
                "
                    UPDATE ENTREGAS
                    SET
                        nota_obtenida = ?,
                        observaciones = ?,
                        estado = 'Calificada'
                    WHERE id_entrega = ?
                ",
                [
                    $nota,
                    $observaciones !== ""
                        ? $observaciones
                        : null,
                    $idEntrega
                ]
            );

            notificarEstudiante(
                $pdo,
                (int) $entrega["id_estudiante"],
                "Calificación disponible",
                "Se registró tu nota en: " .
                    $entrega["actividad"]
            );

            $pdo->commit();

            responder(
                200,
                true,
                "Calificación registrada."
            );

        // =====================================
        // 12.14 CONSULTAR CALIFICACIONES
        // =====================================

        case "GET:calificaciones":

            $idGrupo = entero(
                $_GET["id_grupo"] ?? null
            );

            exigirGrupoDocente(
                $pdo,
                $idGrupo,
                $idDocente
            );

            $actividades = consultarDocente(
                $pdo,
                "
                    SELECT
                        id_actividad,
                        titulo,
                        puntaje_maximo
                    FROM ACTIVIDADES
                    WHERE id_grupo = ?
                      AND activo = 1
                    ORDER BY fecha_limite ASC
                ",
                [$idGrupo]
            )->fetchAll();

            $estudiantes = consultarDocente(
                $pdo,
                "
                    SELECT
                        m.id_matricula,
                        CONCAT(
                            u.nombre,
                            ' ',
                            u.apellidos
                        ) AS estudiante,
                        u.correo,
                        cal.nota_final,
                        cal.observaciones,
                        cal.fecha_registro
                    FROM MATRICULAS m
                    INNER JOIN USUARIOS u
                        ON u.id_usuario = m.id_usuario
                    LEFT JOIN CALIFICACIONES cal
                        ON cal.id_matricula = m.id_matricula
                    WHERE m.id_grupo = ?
                      AND m.estado IN (
                          'Activa',
                          'Completada'
                      )
                    ORDER BY
                        u.apellidos ASC,
                        u.nombre ASC
                ",
                [$idGrupo]
            )->fetchAll();

            $filasNotas = consultarDocente(
                $pdo,
                "
                    SELECT
                        e.id_matricula,
                        e.id_actividad,
                        e.nota_obtenida
                    FROM ENTREGAS e
                    INNER JOIN ACTIVIDADES a
                        ON a.id_actividad = e.id_actividad
                    INNER JOIN MATRICULAS m
                        ON m.id_matricula = e.id_matricula
                       AND m.id_grupo = a.id_grupo
                    WHERE a.id_grupo = ?
                      AND a.activo = 1
                ",
                [$idGrupo]
            )->fetchAll();

            $notas = [];

            foreach ($filasNotas as $nota) {

                $notas[
                    $nota["id_matricula"]
                ][
                    $nota["id_actividad"]
                ] = $nota["nota_obtenida"];
            }

            // Calcular el acumulado ponderado
            // de cada estudiante.

            foreach ($estudiantes as &$estudiante) {

                $acumulado = 0;

                $estudiante["notas"] = [];

                foreach (
                    $actividades as $actividad
                ) {

                    $nota = $notas[
                        $estudiante["id_matricula"]
                    ][
                        $actividad["id_actividad"]
                    ] ?? null;

                    $estudiante["notas"][
                        $actividad["id_actividad"]
                    ] = $nota;

                    if ($nota !== null) {

                        $acumulado +=
                            (float) $nota *
                            (float)
                                $actividad["puntaje_maximo"]
                            / 100;
                    }
                }

                $estudiante["acumulado"] = round(
                    $acumulado,
                    2
                );
            }

            unset($estudiante);

            responder(
                200,
                true,
                "Calificaciones del curso.",
                [
                    "actividades" => $actividades,
                    "estudiantes" => $estudiantes
                ]
            );

        // =====================================
        // 12.15 REGISTRAR CALIFICACIÓN FINAL
        // =====================================

        case "PUT:calificacion_final":

            $datos = leerDatos();

            $idMatricula = entero(
                $datos["id_matricula"] ?? null
            );

            $notaFinal = decimalDocente(
                $datos["nota_final"] ?? null,
                0,
                NOTA_MAXIMA,
                "La nota final debe estar entre 0 y 100."
            );

            $observaciones = texto(
                $datos,
                "observaciones"
            );

            validarObservaciones(
                $observaciones
            );

            $matricula = recursoParaEscritura(
                $pdo,
                "matriculaDelDocente",
                $idMatricula,
                $idDocente,
                "Estudiante no encontrado en sus cursos."
            );

            if (
                !in_array(
                    $matricula["estado"],
                    [
                        "Activa",
                        "Completada"
                    ],
                    true
                )
            ) {

                errorDocente(
                    409,
                    "No se puede registrar una nota final para esta matrícula."
                );
            }

            $observacionesGuardar =
                $observaciones !== ""
                    ? $observaciones
                    : null;

            // Insertar la calificación final.
            //
            // Si ya existe para la matrícula,
            // actualizar el registro existente.
            //
            // Evitamos el uso obsoleto de
            // VALUES() en esta operación MySQL.

            consultarDocente(
                $pdo,
                "
                    INSERT INTO CALIFICACIONES
                        (
                            id_matricula,
                            nota_final,
                            observaciones
                        )
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        nota_final = ?,
                        observaciones = ?,
                        fecha_registro = NOW()
                ",
                [
                    $idMatricula,
                    $notaFinal,
                    $observacionesGuardar,
                    $notaFinal,
                    $observacionesGuardar
                ]
            );

            notificarEstudiante(
                $pdo,
                (int) $matricula["id_estudiante"],
                "Nota final registrada",
                "Ya puedes consultar tu nota final de " .
                    $matricula["curso"]
            );

            $pdo->commit();

            responder(
                200,
                true,
                "Nota final registrada."
            );

        // =====================================
        // ACCIÓN NO RECONOCIDA
        // =====================================

        default:

            errorDocente(
                404,
                "Acción no válida."
            );
    }

// =========================================
// 13. MANEJO CENTRALIZADO DE ERRORES
// =========================================

} catch (Throwable $error) {

    $limpiarArchivo = !$confirmandoArchivo;

    // Revertir operaciones incompletas
    // cuando exista una transacción activa.

    if (
        isset($pdo) &&
        $pdo instanceof PDO &&
        $pdo->inTransaction()
    ) {

        try {

            $limpiarArchivo =
                $pdo->rollBack();

        } catch (Throwable $errorRollback) {

            $limpiarArchivo = false;

            error_log(
                "Error al revertir transacción docente: " .
                $errorRollback->getMessage()
            );
        }
    }

    // Eliminar archivos nuevos cuando
    // la operación SQL no fue confirmada.
    //
    // Si el resultado del commit es incierto,
    // conservar el archivo para evitar borrar
    // un material posiblemente registrado.

    if (
        $archivoPendiente !== null &&
        $limpiarArchivo
    ) {

        campusMaterialBorrar(
            $archivoPendiente
        );
    }

    // Errores de validación conocidos.

    if (
        $error instanceof CampusDocenteException ||
        $error instanceof CampusArchivoException
    ) {

        $codigo = (int) $error->getCode();

        if ($codigo >= 400 && $codigo <= 499) {

            responder(
                $codigo,
                false,
                $error->getMessage()
            );
        }

        error_log(
            "Error interno del módulo docente: " .
            $error->getMessage()
        );

        responder(
            $codigo === 503 ? 503 : 500,
            false,
            "No fue posible completar la operación."
        );
    }

    // Registrar errores técnicos solamente
    // en los registros del servidor.

    error_log(
        "Error en API docente: " .
        $error->getMessage()
    );

    // Conflictos de integridad MySQL.

    if ($error instanceof PDOException) {

        $codigoSQL = (string)
            $error->getCode();

        $codigoMySQL = (int) (
            $error->errorInfo[1] ?? 0
        );

        if (
            $codigoSQL === "23000" ||
            $codigoSQL === "40001" ||
            in_array(
                $codigoMySQL,
                [
                    1205,
                    1213,
                    3819,
                    4025
                ],
                true
            )
        ) {

            responder(
                409,
                false,
                "La operación entra en conflicto con los datos existentes. Intente nuevamente."
            );
        }
    }

    // No exponer consultas SQL,
    // credenciales ni rutas internas.

    responder(
        500,
        false,
        "Error interno del servidor."
    );
}