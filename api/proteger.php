<?php

/* =========================================
   CAMPUS VIRTUAL - PROTECCIÓN DE SESIONES
   ========================================= */

// =========================================
// 1. INICIAR SESIÓN
// =========================================

if (session_status() === PHP_SESSION_NONE) {

    if (!session_start()) {

        http_response_code(500);

        exit("No fue posible iniciar la sesión.");
    }
}

// Verificar que la sesión esté disponible.

if (session_status() !== PHP_SESSION_ACTIVE) {

    http_response_code(500);

    exit("El servicio de sesiones no está disponible.");
}

// Evitar el almacenamiento en caché de
// las respuestas de páginas protegidas.

header(
    "Cache-Control: no-store, no-cache, " .
    "must-revalidate, max-age=0"
);

header("Pragma: no-cache");
header("X-Content-Type-Options: nosniff");

// =========================================
// 2. CONFIGURACIÓN GENERAL
// =========================================

// Roles permitidos dentro del sistema.

$rolesPermitidos = [
    "administrador",
    "docente",
    "estudiante"
];

// Ruta de acceso al inicio de sesión.
// Funciona desde las carpetas HTML y paginas.

$rutaLogin = "../HTML/index.html";

// =========================================
// 3. FUNCIÓN PARA DESTRUIR LA SESIÓN
// =========================================

function destruirSesionCampus(): void
{
    // Eliminar los datos de la sesión.

    $_SESSION = [];

    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    // Eliminar la cookie de sesión.

    if (ini_get("session.use_cookies")) {

        $parametros = session_get_cookie_params();

        setcookie(
            session_name(),
            "",
            [
                "expires" => time() - 42000,
                "path" => $parametros["path"],
                "domain" => $parametros["domain"],
                "secure" => $parametros["secure"],
                "httponly" => $parametros["httponly"],
                "samesite" => $parametros["samesite"] ?? "Lax"
            ]
        );
    }

    // Destruir la sesión del servidor.

    session_destroy();
}

// =========================================
// 4. VALIDAR CONFIGURACIÓN DE LA PÁGINA
// =========================================

// Cada página protegida debe definir
// la variable $rolRequerido.

if (
    !isset($rolRequerido) ||
    !is_string($rolRequerido) ||
    trim($rolRequerido) === ""
) {

    http_response_code(500);

    exit("Error de configuración del sistema.");
}

// Normalizar el rol requerido.

$rolRequerido = strtolower(
    trim($rolRequerido)
);

// Verificar que el rol requerido sea válido.

if (!in_array(
    $rolRequerido,
    $rolesPermitidos,
    true
)) {

    http_response_code(500);

    exit(
        "El rol configurado para esta página no es válido."
    );
}

// =========================================
// 5. VERIFICAR SESIÓN ACTIVA
// =========================================

if (
    empty($_SESSION["id_usuario"]) ||
    empty($_SESSION["usuario"]) ||
    empty($_SESSION["rol"])
) {

    destruirSesionCampus();

    header("Location: " . $rutaLogin, true, 302);

    exit();
}

// Obtener el identificador almacenado
// en la sesión del servidor.

$idSesion = $_SESSION["id_usuario"];

// Verificar el tipo de dato.

if (
    !is_int($idSesion) &&
    !is_string($idSesion)
) {

    destruirSesionCampus();

    header("Location: " . $rutaLogin, true, 302);

    exit();
}

// Validar el identificador del usuario.

$idUsuario = filter_var(
    $idSesion,
    FILTER_VALIDATE_INT,
    [
        "options" => [
            "min_range" => 1
        ]
    ]
);

if (
    $idUsuario === false ||
    $idUsuario === null
) {

    destruirSesionCampus();

    header("Location: " . $rutaLogin, true, 302);

    exit();
}

// =========================================
// 6. CONSULTAR EL USUARIO EN MYSQL
// =========================================

try {

    require_once __DIR__ . "/conexion.php";

    $sql = "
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

    // Preparar la consulta.

    $consulta = $pdo->prepare($sql);

    // Ejecutar la consulta.

    $consulta->execute([
        ":id_usuario" => $idUsuario
    ]);

    // Obtener los datos del usuario.

    $usuario = $consulta->fetch(PDO::FETCH_ASSOC);

} catch (Throwable $error) {

    // Registrar el error técnico.

    error_log(
        "Error al verificar sesión: " .
        $error->getMessage()
    );

    // No permitir acceso si MySQL falla.

    http_response_code(503);

    exit(
        "No fue posible verificar la sesión. " .
        "Intente nuevamente."
    );
}

// =========================================
// 7. VERIFICAR QUE EL USUARIO EXISTA
// =========================================

if (!$usuario) {

    destruirSesionCampus();

    http_response_code(401);

    exit(
        "La cuenta ya no existe. " .
        "Debe iniciar sesión nuevamente."
    );
}

// =========================================
// 8. VERIFICAR ESTADO DEL USUARIO
// =========================================

// estado = 1 -> Activo
// estado = 0 -> Inactivo

if ((int) $usuario["estado"] !== 1) {

    destruirSesionCampus();

    http_response_code(403);

    exit(
        "Acceso denegado. " .
        "Su cuenta ha sido desactivada. " .
        "Contacte al administrador."
    );
}

// =========================================
// 9. CONSULTAR EL ROL ACTUAL
// =========================================

// Obtener el rol vigente desde MySQL.

$rolActual = strtolower(
    trim((string) $usuario["rol"])
);

// Verificar que el usuario tenga un rol válido.

if (!in_array(
    $rolActual,
    $rolesPermitidos,
    true
)) {

    destruirSesionCampus();

    http_response_code(403);

    exit(
        "Acceso denegado. " .
        "El usuario no tiene un rol válido."
    );
}

// =========================================
// 10. ACTUALIZAR DATOS DE LA SESIÓN
// =========================================

$_SESSION["id_usuario"] =
    (int) $usuario["id_usuario"];

$_SESSION["usuario"] =
    $usuario["correo"];

$_SESSION["nombre"] = trim(
    $usuario["nombre"] . " " .
    $usuario["apellidos"]
);

$_SESSION["rol"] = $rolActual;

// =========================================
// 11. VERIFICAR PERMISOS DEL USUARIO
// =========================================

if ($rolActual !== $rolRequerido) {

    http_response_code(403);

    exit(
        "Acceso denegado. " .
        "No tiene permisos para ingresar a esta página."
    );
}

// =========================================
// 12. GENERAR TOKEN DE SEGURIDAD CSRF
// =========================================

// Generar un token criptográficamente seguro
// si la sesión todavía no dispone de uno válido.
//
// random_bytes(32) genera 256 bits aleatorios.
// bin2hex() convierte el resultado en una
// cadena hexadecimal de 64 caracteres.

if (
    !isset($_SESSION["csrf_token"]) ||
    !is_string($_SESSION["csrf_token"]) ||
    preg_match(
        '/\A[a-f0-9]{64}\z/',
        $_SESSION["csrf_token"]
    ) !== 1
) {

    try {

        $_SESSION["csrf_token"] = bin2hex(
            random_bytes(32)
        );

    } catch (Throwable $error) {

        error_log(
            "Error al generar token CSRF: " .
            $error->getMessage()
        );

        http_response_code(500);

        exit(
            "No fue posible inicializar " .
            "la seguridad de la sesión."
        );
    }
}

// Token disponible para la página protegida.

$csrfToken = $_SESSION["csrf_token"];

// =========================================
// 13. AUTORIZAR ACCESO
// =========================================

// Si llega hasta aquí:
//
// - La sesión existe.
// - El identificador del usuario es válido.
// - El usuario existe en MySQL.
// - La cuenta está activa.
// - El rol es válido.
// - El usuario tiene los permisos necesarios.
// - La sesión dispone de un token CSRF.
//
// La página protegida puede continuar.
//
// Las operaciones de escritura de las API
// deben validar adicionalmente el token CSRF
// y los permisos sobre cada recurso.
//
// Variables disponibles:
//
// $pdo
// $idUsuario
// $usuario
// $rolActual
// $csrfToken
