<?php

/* =========================================
   CAMPUS VIRTUAL UNIVERSITARIO
   INICIO DE SESIÓN CON MYSQL

   Roles habilitados:
   - Administrador
   - Docente
   - Estudiante
   ========================================= */

// =========================================
// 1. CABECERAS DE SEGURIDAD
// =========================================

header("Content-Type: application/json; charset=UTF-8");

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

header("Pragma: no-cache");

header("Expires: 0");

header("X-Content-Type-Options: nosniff");

// =========================================
// 2. RESPUESTAS JSON
// =========================================

function responderLogin(
    int $codigo,
    bool $exito,
    string $mensaje,
    array $datosAdicionales = []
): void {

    http_response_code($codigo);

    $respuesta = array_merge(
        [
            "exito" => $exito,
            "success" => $exito,
            "mensaje" => $mensaje
        ],
        $datosAdicionales
    );

    echo json_encode(
        $respuesta,
        JSON_UNESCAPED_UNICODE |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit();
}

// =========================================
// 3. VALIDAR MÉTODO HTTP
// =========================================

$metodo = $_SERVER["REQUEST_METHOD"] ?? "";

if ($metodo !== "POST") {

    header("Allow: POST");

    responderLogin(
        405,
        false,
        "Método no permitido."
    );
}

// =========================================
// 4. VALIDAR FORMATO DE LA SOLICITUD
// =========================================

$tipoContenido = strtolower(
    trim(
        explode(
            ";",
            $_SERVER["CONTENT_TYPE"] ?? ""
        )[0]
    )
);

if ($tipoContenido !== "application/json") {

    responderLogin(
        415,
        false,
        "Formato de solicitud no permitido."
    );
}

// =========================================
// 5. RECIBIR DATOS DEL FORMULARIO
// =========================================

$contenido = file_get_contents(
    "php://input"
);

if (
    $contenido === false ||
    $contenido === ""
) {

    responderLogin(
        400,
        false,
        "No se recibieron las credenciales."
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

    responderLogin(
        400,
        false,
        "Los datos enviados no son válidos."
    );
}

// =========================================
// 6. VALIDAR CAMPOS
// =========================================

$correoRecibido =
    $datos["correoLogin"] ?? null;

$contrasenaRecibida =
    $datos["passwordLogin"] ?? null;

if (
    !is_string($correoRecibido) ||
    !is_string($contrasenaRecibida)
) {

    responderLogin(
        400,
        false,
        "Debe ingresar credenciales válidas."
    );
}

$correo = trim(
    $correoRecibido
);

// No eliminar espacios de la contraseña.

$contrasena = $contrasenaRecibida;

if (
    $correo === "" ||
    $contrasena === ""
) {

    responderLogin(
        400,
        false,
        "Debe ingresar el correo y la contraseña."
    );
}

// =========================================
// 7. AUTENTICACIÓN CON MYSQL
// =========================================

try {

    require_once __DIR__ . "/conexion.php";

    // =====================================
    // 8. CONSULTAR USUARIO Y ROL
    // =====================================

    $sql = "
        SELECT
            u.id_usuario,
            u.id_rol,
            u.nombre,
            u.apellidos,
            u.correo,
            u.contrasena_hash,
            u.estado,
            r.descripcion AS rol
        FROM USUARIOS u
        INNER JOIN ROLES r
            ON u.id_rol = r.id_rol
        WHERE u.correo = :correo
        LIMIT 1
    ";

    $consulta = $pdo->prepare(
        $sql
    );

    $consulta->execute([
        "correo" => $correo
    ]);

    $usuario = $consulta->fetch(
        PDO::FETCH_ASSOC
    );

    // =====================================
    // 9. VALIDAR CREDENCIALES
    // =====================================

    if (
        !$usuario ||
        !password_verify(
            $contrasena,
            $usuario["contrasena_hash"]
        )
    ) {

        responderLogin(
            401,
            false,
            "Correo o contraseña incorrectos."
        );
    }

    // =====================================
    // 10. VALIDAR ESTADO DEL USUARIO
    // =====================================

    if ((int) $usuario["estado"] !== 1) {

        responderLogin(
            403,
            false,
            "La cuenta se encuentra desactivada."
        );
    }

    // =====================================
    // 11. NORMALIZAR ROL
    // =====================================

    $rol = mb_strtolower(
        trim(
            (string) $usuario["rol"]
        ),
        "UTF-8"
    );

    // =====================================
    // 12. ROLES HABILITADOS
    // =====================================

    $rolesHabilitados = [

        "administrador",

        "docente",

        "estudiante"

    ];

    if (
        !in_array(
            $rol,
            $rolesHabilitados,
            true
        )
    ) {

        responderLogin(
            403,
            false,
            "El usuario no tiene un rol autorizado."
        );
    }

    // =====================================
    // 13. GENERAR TOKEN CSRF
    // =====================================

    $tokenCsrf = bin2hex(
        random_bytes(32)
    );

    // =====================================
    // 14. INICIAR SESIÓN PHP
    // =====================================

    if (
        session_status() === PHP_SESSION_NONE
    ) {

        if (!session_start()) {

            throw new RuntimeException(
                "No fue posible iniciar la sesión."
            );
        }
    }

    if (
        session_status() !== PHP_SESSION_ACTIVE
    ) {

        throw new RuntimeException(
            "La sesión PHP no se encuentra activa."
        );
    }

    // =====================================
    // 15. REGENERAR IDENTIFICADOR DE SESIÓN
    // =====================================

    if (!session_regenerate_id(true)) {

        throw new RuntimeException(
            "No fue posible regenerar la sesión."
        );
    }

    // Eliminar información de sesiones
    // anteriores antes de guardar
    // la identidad del usuario autenticado.

    $_SESSION = [];

    // =====================================
    // 16. GUARDAR DATOS DE AUTENTICACIÓN
    // =====================================

    $_SESSION["id_usuario"] =
        (int) $usuario["id_usuario"];

    $_SESSION["usuario"] =
        $usuario["correo"];

    $_SESSION["nombre"] = trim(
        $usuario["nombre"] .
        " " .
        $usuario["apellidos"]
    );

    $_SESSION["rol"] =
        $rol;

    $_SESSION["csrf_token"] =
        $tokenCsrf;

    // =====================================
    // 17. RESPUESTA EXITOSA
    // =====================================

    responderLogin(
        200,
        true,
        "Inicio de sesión correcto.",
        [
            "rol" => $rol,
            "nombre" => $_SESSION["nombre"]
        ]
    );

    // =====================================
    // 18. MANEJO DE ERRORES
    // =====================================

} catch (Throwable $error) {

    // Registrar información técnica
    // únicamente en el servidor.

    error_log(
        "Error de autenticación Campus Virtual: " .
        $error->getMessage()
    );

    responderLogin(
        500,
        false,
        "Ocurrió un error al iniciar sesión."
    );
}