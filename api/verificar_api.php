<?php

/* =========================================
   CAMPUS VIRTUAL
   PROTECCIÓN COMPARTIDA DE API
   ========================================= */

// =========================================
// 1. CONFIGURACIÓN GENERAL
// =========================================

header("Content-Type: application/json; charset=utf-8");

header(
    "Cache-Control: no-store, no-cache, " .
    "must-revalidate, max-age=0"
);

header("Pragma: no-cache");
header("X-Content-Type-Options: nosniff");

// Roles reconocidos por el sistema.

$rolesSistemaApi = [
    "administrador",
    "docente",
    "estudiante"
];

// =========================================
// 2. DESTRUIR SESIÓN INVÁLIDA
// =========================================

function destruirSesionApiCampus(): void
{
    $_SESSION = [];

    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    if (ini_get("session.use_cookies")) {

        $parametros = session_get_cookie_params();

        setcookie(
            session_name(),
            "",
            [
                "expires" => time() - 3600,
                "path" => $parametros["path"],
                "domain" => $parametros["domain"],
                "secure" => $parametros["secure"],
                "httponly" => $parametros["httponly"],
                "samesite" => $parametros["samesite"] ?? "Lax"
            ]
        );
    }

    session_destroy();
}

// =========================================
// 3. RESPUESTAS DE ERROR
// =========================================

function rechazarAccesoApiCampus(
    int $codigo,
    string $mensaje,
    bool $cerrarSesion = false
): void {

    if ($cerrarSesion) {
        destruirSesionApiCampus();
    }

    http_response_code($codigo);

    echo json_encode(
        [
            "success" => false,
            "mensaje" => $mensaje,
            "message" => $mensaje
        ],
        JSON_UNESCAPED_UNICODE |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// =========================================
// 4. VALIDAR CONFIGURACIÓN DEL ENDPOINT
// =========================================

// Cada endpoint protegido debe definir
// los roles autorizados.
//
// Ejemplo:
// $rolesRequeridosApi = ["docente"];

if (
    !isset($rolesRequeridosApi) ||
    !is_array($rolesRequeridosApi) ||
    empty($rolesRequeridosApi)
) {

    rechazarAccesoApiCampus(
        500,
        "Error de configuración de permisos."
    );
}

$rolesNormalizadosApi = [];

foreach ($rolesRequeridosApi as $rolPermitidoApi) {

    if (!is_string($rolPermitidoApi)) {

        rechazarAccesoApiCampus(
            500,
            "Configuración de roles inválida."
        );
    }

    $rolPermitidoApi = strtolower(
        trim($rolPermitidoApi)
    );

    if (!in_array(
        $rolPermitidoApi,
        $rolesSistemaApi,
        true
    )) {

        rechazarAccesoApiCampus(
            500,
            "El endpoint contiene un rol no válido."
        );
    }

    $rolesNormalizadosApi[] = $rolPermitidoApi;
}

$rolesNormalizadosApi = array_unique(
    $rolesNormalizadosApi
);

// =========================================
// 5. INICIAR SESIÓN PHP
// =========================================

if (session_status() === PHP_SESSION_NONE) {

    if (!session_start()) {

        rechazarAccesoApiCampus(
            500,
            "No fue posible iniciar la sesión."
        );
    }
}

if (session_status() !== PHP_SESSION_ACTIVE) {

    rechazarAccesoApiCampus(
        503,
        "El servicio de sesiones no está disponible."
    );
}

// =========================================
// 6. VALIDAR IDENTIFICADOR DE SESIÓN
// =========================================

$idSesionApi = $_SESSION["id_usuario"] ?? null;

if (
    !is_int($idSesionApi) &&
    !is_string($idSesionApi)
) {

    rechazarAccesoApiCampus(
        401,
        "Debe iniciar sesión.",
        true
    );
}

$idUsuarioApi = filter_var(
    $idSesionApi,
    FILTER_VALIDATE_INT,
    [
        "options" => [
            "min_range" => 1
        ]
    ]
);

if (
    $idUsuarioApi === false ||
    $idUsuarioApi === null
) {

    rechazarAccesoApiCampus(
        401,
        "La sesión no es válida.",
        true
    );
}

// =========================================
// 7. CONSULTAR USUARIO EN MYSQL
// =========================================

try {

    require_once __DIR__ . "/conexion.php";

    $sqlApi = "
        SELECT
            u.id_usuario,
            u.nombre,
            u.apellidos,
            u.correo,
            u.estado,
            r.descripcion AS rol
        FROM USUARIOS u
        INNER JOIN ROLES r
            ON u.id_rol = r.id_rol
        WHERE u.id_usuario = :id_usuario
        LIMIT 1
    ";

    $consultaApi = $pdo->prepare($sqlApi);

    $consultaApi->execute([
        ":id_usuario" => $idUsuarioApi
    ]);

    $usuarioActualApi = $consultaApi->fetch(
        PDO::FETCH_ASSOC
    );

} catch (Throwable $error) {

    error_log(
        "Error de autorización API Campus: " .
        $error->getMessage()
    );

    rechazarAccesoApiCampus(
        503,
        "No fue posible verificar los permisos."
    );
}

// =========================================
// 8. VERIFICAR EXISTENCIA DEL USUARIO
// =========================================

if (!$usuarioActualApi) {

    rechazarAccesoApiCampus(
        401,
        "La cuenta ya no existe.",
        true
    );
}

// =========================================
// 9. VERIFICAR ESTADO DE LA CUENTA
// =========================================

if ((int) $usuarioActualApi["estado"] !== 1) {

    rechazarAccesoApiCampus(
        401,
        "Su cuenta está desactivada.",
        true
    );
}

// =========================================
// 10. VALIDAR ROL ACTUAL
// =========================================

$rolActualApi = strtolower(
    trim((string) $usuarioActualApi["rol"])
);

if (!in_array(
    $rolActualApi,
    $rolesSistemaApi,
    true
)) {

    rechazarAccesoApiCampus(
        403,
        "El usuario no tiene un rol válido.",
        true
    );
}

// =========================================
// 11. ACTUALIZAR DATOS DE LA SESIÓN
// =========================================

$_SESSION["id_usuario"] =
    (int) $usuarioActualApi["id_usuario"];

$_SESSION["usuario"] =
    $usuarioActualApi["correo"];

$_SESSION["nombre"] = trim(
    $usuarioActualApi["nombre"] . " " .
    $usuarioActualApi["apellidos"]
);

$_SESSION["rol"] = $rolActualApi;

// =========================================
// 12. VERIFICAR PERMISOS DEL ENDPOINT
// =========================================

if (!in_array(
    $rolActualApi,
    $rolesNormalizadosApi,
    true
)) {

    rechazarAccesoApiCampus(
        403,
        "No tiene permisos para realizar esta operación."
    );
}

// =========================================
// 13. VALIDAR MÉTODO HTTP
// =========================================

$metodoApi = $_SERVER["REQUEST_METHOD"] ?? "";

$metodosPermitidosApi = [
    "GET",
    "HEAD",
    "POST",
    "PUT",
    "PATCH",
    "DELETE"
];

if (!in_array(
    $metodoApi,
    $metodosPermitidosApi,
    true
)) {

    header(
        "Allow: GET, HEAD, POST, PUT, PATCH, DELETE"
    );

    rechazarAccesoApiCampus(
        405,
        "Método HTTP no permitido."
    );
}

// =========================================
// 14. PROTECCIÓN CSRF
// =========================================

// Las operaciones que modifican información
// requieren un token válido de la sesión.

$metodosEscrituraApi = [
    "POST",
    "PUT",
    "PATCH",
    "DELETE"
];

if (in_array(
    $metodoApi,
    $metodosEscrituraApi,
    true
)) {

    $tokenSesionApi =
        $_SESSION["csrf_token"] ?? "";

    $tokenSolicitudApi =
        $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

    if (
        !is_string($tokenSesionApi) ||
        !is_string($tokenSolicitudApi) ||
        $tokenSesionApi === "" ||
        $tokenSolicitudApi === "" ||
        !hash_equals(
            $tokenSesionApi,
            $tokenSolicitudApi
        )
    ) {

        rechazarAccesoApiCampus(
            403,
            "Token de seguridad inválido. " .
            "Actualice la página e intente nuevamente."
        );
    }
}

// =========================================
// 15. ACCESO AUTORIZADO
// =========================================

// Variables disponibles para el endpoint:
//
// $pdo
// $idUsuarioApi
// $usuarioActualApi
// $rolActualApi
//
// El usuario:
//
// - Tiene una sesión válida.
// - Existe en MySQL.
// - Tiene una cuenta activa.
// - Posee un rol autorizado.
// - Presentó un token CSRF válido si la
//   operación modifica información.
//
// El endpoint debe comprobar adicionalmente
// los permisos sobre cada recurso solicitado.
