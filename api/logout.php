<?php

/* =========================================
   CAMPUS VIRTUAL - CIERRE DE SESIÓN
   ========================================= */

// =========================================
// 1. INICIAR LA SESIÓN
// =========================================

if (session_status() === PHP_SESSION_NONE) {

    if (!session_start()) {

        http_response_code(500);

        exit("No fue posible acceder a la sesión.");
    }
}

// Verificar que la sesión esté disponible.

if (session_status() !== PHP_SESSION_ACTIVE) {

    http_response_code(500);

    exit("El servicio de sesiones no está disponible.");
}

// =========================================
// 2. CONTROLAR LA CACHÉ DEL NAVEGADOR
// =========================================

header(
    "Cache-Control: no-store, no-cache, " .
    "must-revalidate, max-age=0"
);

header("Pragma: no-cache");

header("Expires: 0");

// =========================================
// 3. ELIMINAR VARIABLES DE SESIÓN
// =========================================

$_SESSION = [];

// =========================================
// 4. ELIMINAR COOKIE DE SESIÓN
// =========================================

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

// =========================================
// 5. DESTRUIR LA SESIÓN DEL SERVIDOR
// =========================================

if (!session_destroy()) {

    error_log(
        "Campus Virtual: no fue posible destruir la sesión."
    );

    http_response_code(500);

    exit("No fue posible cerrar la sesión correctamente.");
}

// =========================================
// 6. REGRESAR AL INICIO DE SESIÓN
// =========================================

// Ruta relativa compatible con proyectos
// alojados dentro de subcarpetas del servidor.

header("Location: ../HTML/index.html", true, 303);

exit();