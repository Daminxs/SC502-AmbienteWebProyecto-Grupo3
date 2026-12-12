"use strict";

/* =====================================================
   CAMPUS VIRTUAL UNIVERSITARIO
   INICIO DE SESIÓN

   Autenticación mediante PHP y MySQL.

   Roles admitidos:
   - Administrador
   - Docente
   - Estudiante
   ===================================================== */

document.addEventListener("DOMContentLoaded", () => {

    // =====================================================
    // 1. ELEMENTOS DEL FORMULARIO
    // =====================================================

    const formulario = document.getElementById(
        "formLogin"
    );

    const correo = document.getElementById(
        "correoLogin"
    );

    const password = document.getElementById(
        "passwordLogin"
    );

    const btnIniciarSesion = document.getElementById(
        "btnIniciarSesion"
    );

    const btnMostrarPassword = document.getElementById(
        "btnMostrarPassword"
    );

    const mensajeLogin = document.getElementById(
        "mensajeLogin"
    );

    // Verificar que el formulario exista.

    if (
        !formulario ||
        !correo ||
        !password ||
        !btnIniciarSesion ||
        !mensajeLogin
    ) {

        return;
    }

    // =====================================================
    // 2. CONFIGURACIÓN GENERAL
    // =====================================================

    const API_LOGIN = "../api/login.php";

    const rutasPorRol = Object.freeze({

        administrador: "./administrador.php",

        docente: "./docente.php",

        estudiante: "./estudiante.php"

    });

    let iniciandoSesion = false;

    const contenidoOriginalBoton =
        btnIniciarSesion.innerHTML;

    // =====================================================
    // 3. MENSAJES DEL FORMULARIO
    // =====================================================

    function mostrarMensaje(
        mensaje,
        tipo = "danger"
    ) {

        const tiposPermitidos = [
            "success",
            "danger",
            "warning",
            "info"
        ];

        if (!tiposPermitidos.includes(tipo)) {

            tipo = "danger";
        }

        mensajeLogin.className =
            `alert alert-${tipo}`;

        mensajeLogin.textContent =
            String(mensaje ?? "");

        mensajeLogin.setAttribute(
            "role",
            "alert"
        );
    }

    function limpiarMensaje() {

        mensajeLogin.className =
            "alert d-none";

        mensajeLogin.textContent = "";
    }

    // =====================================================
    // 4. MOSTRAR U OCULTAR CONTRASEÑA
    // =====================================================

    if (btnMostrarPassword) {

        btnMostrarPassword.setAttribute(
            "aria-pressed",
            "false"
        );

        btnMostrarPassword.addEventListener(
            "click",
            () => {

                const mostrar =
                    password.type === "password";

                password.type = mostrar

                    ? "text"

                    : "password";

                const icono =
                    btnMostrarPassword.querySelector("i");

                if (icono) {

                    icono.classList.toggle(
                        "bi-eye",
                        !mostrar
                    );

                    icono.classList.toggle(
                        "bi-eye-slash",
                        mostrar
                    );
                }

                btnMostrarPassword.setAttribute(
                    "aria-label",

                    mostrar
                        ? "Ocultar contraseña"
                        : "Mostrar contraseña"
                );

                btnMostrarPassword.setAttribute(
                    "aria-pressed",
                    String(mostrar)
                );
            }
        );
    }

    // =====================================================
    // 5. ESTADO DEL BOTÓN DE ACCESO
    // =====================================================

    function establecerEstadoCarga(cargando) {

        iniciandoSesion = cargando;

        btnIniciarSesion.disabled = cargando;

        correo.readOnly = cargando;

        password.readOnly = cargando;

        if (btnMostrarPassword) {

            btnMostrarPassword.disabled = cargando;
        }

        formulario.setAttribute(
            "aria-busy",
            String(cargando)
        );

        if (cargando) {

            btnIniciarSesion.innerHTML = `

                <span
                    class="spinner-border spinner-border-sm me-2"
                    aria-hidden="true"
                ></span>

                Iniciando sesión...

            `;

        } else {

            btnIniciarSesion.innerHTML =
                contenidoOriginalBoton;
        }
    }

    // =====================================================
    // 6. REDIRECCIÓN SEGÚN EL ROL AUTENTICADO
    // =====================================================

    function redirigirPorRol(rolRecibido) {

        if (typeof rolRecibido !== "string") {

            mostrarMensaje(
                "El servidor no devolvió un rol válido."
            );

            return false;
        }

        const rol = rolRecibido
            .trim()
            .toLowerCase();

        // Solo aceptar rutas predefinidas.
        // Nunca utilizar una URL arbitraria enviada
        // por el servidor o por el navegador.

        if (
            !Object.hasOwn(
                rutasPorRol,
                rol
            )
        ) {

            mostrarMensaje(
                "El usuario no tiene un rol autorizado."
            );

            return false;
        }

        window.location.replace(
            rutasPorRol[rol]
        );

        return true;
    }

    // =====================================================
    // 7. PROCESAR INICIO DE SESIÓN
    // =====================================================

    formulario.addEventListener(
        "submit",
        async evento => {

            evento.preventDefault();

            // Evitar solicitudes duplicadas.

            if (iniciandoSesion) {

                return;
            }

            limpiarMensaje();

            const correoIngresado =
                correo.value.trim();

            // No aplicar trim a la contraseña.
            // Los espacios pueden formar parte de ella.

            const passwordIngresado =
                password.value;

            // Validar campos obligatorios.

            if (
                correoIngresado === "" ||
                passwordIngresado === ""
            ) {

                mostrarMensaje(
                    "Debe ingresar el correo y la contraseña."
                );

                return;
            }

            if (!formulario.checkValidity()) {

                formulario.reportValidity();

                return;
            }

            establecerEstadoCarga(true);

            let redireccionando = false;

            try {

                // =========================================
                // 8. ENVIAR CREDENCIALES A PHP
                // =========================================

                const respuesta = await fetch(
                    API_LOGIN,
                    {

                        method: "POST",

                        credentials: "same-origin",

                        cache: "no-store",

                        headers: {

                            "Content-Type":
                                "application/json",

                            "Accept":
                                "application/json"
                        },

                        body: JSON.stringify({

                            correoLogin:
                                correoIngresado,

                            passwordLogin:
                                passwordIngresado

                        })
                    }
                );

                // =========================================
                // 9. VALIDAR RESPUESTA DEL SERVIDOR
                // =========================================

                const tipoContenido =
                    respuesta.headers.get(
                        "Content-Type"
                    ) || "";

                if (
                    !tipoContenido.toLowerCase()
                        .includes("application/json")
                ) {

                    mostrarMensaje(
                        "El servidor devolvió una respuesta inesperada."
                    );

                    return;
                }

                let resultado;

                try {

                    resultado =
                        await respuesta.json();

                } catch (error) {

                    mostrarMensaje(
                        "No fue posible interpretar la respuesta del servidor."
                    );

                    return;
                }

                // =========================================
                // 10. COMPROBAR AUTENTICACIÓN
                // =========================================

                if (
                    !respuesta.ok ||
                    resultado?.success !== true ||
                    resultado?.exito !== true
                ) {

                    const mensaje =

                        typeof resultado?.mensaje === "string"

                            ? resultado.mensaje

                            : "No fue posible iniciar sesión.";

                    mostrarMensaje(
                        mensaje
                    );

                    return;
                }

                // =========================================
                // 11. AUTENTICACIÓN EXITOSA
                // =========================================

                mostrarMensaje(

                    "Inicio de sesión correcto.",

                    "success"
                );

                // Limpiar la contraseña después
                // de una autenticación exitosa.

                password.value = "";

                // La identidad y los permisos se
                // administran mediante sesiones PHP.
                //
                // No almacenar credenciales, roles
                // ni identificadores en localStorage
                // o sessionStorage.

                redireccionando =
                    redirigirPorRol(
                        resultado.rol
                    );

            } catch (error) {

                // No mostrar información técnica
                // ni datos sensibles del servidor.

                mostrarMensaje(
                    "No fue posible comunicarse con el servidor. Intente nuevamente."
                );

            } finally {

                if (!redireccionando) {

                    establecerEstadoCarga(false);
                }
            }
        }
    );

    // =====================================================
    // 12. LIMPIAR MENSAJES AL EDITAR CREDENCIALES
    // =====================================================

    correo.addEventListener(
        "input",
        limpiarMensaje
    );

    password.addEventListener(
        "input",
        limpiarMensaje
    );

    // Restaurar controles si el navegador recupera
    // la página desde su historial.

    window.addEventListener(
        "pageshow",
        evento => {

            if (evento.persisted) {

                establecerEstadoCarga(false);

                limpiarMensaje();

                password.value = "";
            }
        }
    );

});