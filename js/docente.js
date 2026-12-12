"use strict";

/* =====================================================
   CAMPUS VIRTUAL UNIVERSITARIO
   MÓDULO JAVASCRIPT DEL DOCENTE

   Basado en el trabajo de Nicole Delgado.

   Integración:
   - API PHP y MySQL.
   - Sesiones autenticadas.
   - Protección CSRF.
   - Descargas autorizadas.
   - Gestión de cursos y materiales.
   - Actividades y entregas.
   - Calificaciones académicas.
   ===================================================== */

// =====================================================
// 1. CONFIGURACIÓN GENERAL
// =====================================================

const API_DOCENTE = "../api/docente.php";

const API_DESCARGA = "../api/descargar_material.php";

const URL_LOGIN = "./index.html";

const pagina = document.body.dataset;

const moduloActual = pagina.modulo;

const mensaje = document.getElementById("mensaje");

const csrfToken =
    document.querySelector('meta[name="csrf-token"]')
        ?.content || "";

const DIAS = [
    "",
    "Lunes",
    "Martes",
    "Miércoles",
    "Jueves",
    "Viernes",
    "Sábado",
    "Domingo"
];

const MODULOS_CON_CURSO = [
    "materiales",
    "actividades",
    "entregas",
    "calificaciones"
];

let cursosDocente = [];

let grupoActual = null;

let materiales = [];

let actividades = [];

let entregas = [];

let actividadSeleccionada = null;

let valorTotal = 0;

let operacionEnCurso = false;

let temporizadorMensaje = null;

// =====================================================
// 2. COMUNICACIÓN CON LA API
// =====================================================

class CampusApiError extends Error {

    constructor(mensaje, estado = 0) {

        super(mensaje);

        this.name = "CampusApiError";

        this.estado = estado;
    }
}

async function api(
    accion,
    {
        metodo = "GET",
        parametros = {},
        datos = null
    } = {}
) {

    metodo = metodo.toUpperCase();

    const query = new URLSearchParams({
        ...parametros,
        accion
    });

    const opciones = {

        method: metodo,

        credentials: "same-origin",

        cache: "no-store",

        headers: {
            "Accept": "application/json"
        }
    };

    // Protección CSRF para operaciones
    // que modifican información.

    if (
        ["POST", "PUT", "PATCH", "DELETE"]
            .includes(metodo)
    ) {

        if (!/^[a-f0-9]{64}$/.test(csrfToken)) {

            throw new CampusApiError(
                "La sesión de seguridad no es válida. Recarga la página.",
                403
            );
        }

        opciones.headers["X-CSRF-Token"] = csrfToken;
    }

    // Formularios que contienen archivos.

    if (datos instanceof FormData) {

        opciones.body = datos;

        // No establecer manualmente Content-Type.
        // El navegador genera el multipart boundary.

    } else if (datos !== null) {

        opciones.headers["Content-Type"] =
            "application/json";

        opciones.body = JSON.stringify(datos);
    }

    let respuesta;

    try {

        respuesta = await fetch(
            `${API_DOCENTE}?${query.toString()}`,
            opciones
        );

    } catch (error) {

        throw new CampusApiError(
            "No fue posible comunicarse con el servidor."
        );
    }

    // Sesión vencida o inexistente.

    if (respuesta.status === 401) {

        window.location.replace(URL_LOGIN);

        throw new CampusApiError(
            "La sesión ha finalizado.",
            401
        );
    }

    const tipoContenido =
        respuesta.headers.get("Content-Type") || "";

    if (
        !tipoContenido.toLowerCase()
            .includes("application/json")
    ) {

        throw new CampusApiError(
            "El servidor devolvió una respuesta inesperada.",
            respuesta.status
        );
    }

    let resultado;

    try {

        resultado = await respuesta.json();

    } catch (error) {

        throw new CampusApiError(
            "La respuesta del servidor no contiene JSON válido.",
            respuesta.status
        );
    }

    if (
        !respuesta.ok ||
        resultado?.success !== true
    ) {

        throw new CampusApiError(

            resultado?.message ||
            resultado?.mensaje ||
            "No fue posible completar la operación.",

            respuesta.status
        );
    }

    return resultado;
}

// =====================================================
// 3. FUNCIONES AUXILIARES
// =====================================================

function elemento(id) {

    return document.getElementById(id);
}

function esc(valor) {

    return String(valor ?? "")

        .replace(/&/g, "&amp;")

        .replace(/</g, "&lt;")

        .replace(/>/g, "&gt;")

        .replace(/"/g, "&quot;")

        .replace(/'/g, "&#39;");
}

function numero(valor) {

    if (
        valor === null ||
        valor === undefined ||
        valor === ""
    ) {

        return "—";
    }

    const resultado = Number(valor);

    return Number.isFinite(resultado)

        ? resultado.toLocaleString("es-CR", {
            maximumFractionDigits: 2
        })

        : "—";
}

function esActivo(valor) {

    return Number(valor) === 1;
}

function formatoFecha(fecha) {

    if (!fecha) {
        return "—";
    }

    // Conservar la fecha académica recibida
    // desde MySQL sin conversiones implícitas
    // de zona horaria del navegador.

    const coincidencia = String(fecha).match(
        /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::\d{2})?$/
    );

    if (coincidencia) {

        const [
            ,
            anio,
            mes,
            dia,
            hora,
            minuto
        ] = coincidencia;

        return `${dia}/${mes}/${anio} ${hora}:${minuto}`;
    }

    const soloFecha = String(fecha).match(
        /^(\d{4})-(\d{2})-(\d{2})$/
    );

    if (soloFecha) {

        return `${soloFecha[3]}/${soloFecha[2]}/${soloFecha[1]}`;
    }

    return "Fecha no disponible";
}

function aInputFecha(fecha) {

    return fecha

        ? String(fecha)
            .replace(" ", "T")
            .slice(0, 16)

        : "";
}

function fechaAcademicaActual() {

    // Zona horaria académica provisional:
    // Costa Rica.

    const partes = new Intl.DateTimeFormat(
        "en-GB",
        {
            timeZone: "America/Costa_Rica",
            year: "numeric",
            month: "2-digit",
            day: "2-digit",
            hour: "2-digit",
            minute: "2-digit",
            second: "2-digit",
            hourCycle: "h23"
        }
    ).formatToParts(new Date());

    const valores = {};

    partes.forEach(parte => {

        valores[parte.type] = parte.value;
    });

    return (
        `${valores.year}-${valores.month}-${valores.day} ` +
        `${valores.hour}:${valores.minute}:${valores.second}`
    );
}

function urlExterna(valor) {

    const texto = String(valor ?? "").trim();

    if (
        !texto ||
        /[\s\u0000-\u001f\u007f]/.test(texto)
    ) {

        return null;
    }

    try {

        const url = new URL(texto);

        if (
            !["http:", "https:"].includes(url.protocol) ||
            url.username ||
            url.password
        ) {

            return null;
        }

        return url.href;

    } catch (error) {

        return null;
    }
}

function esArchivoPrivado(referencia) {

    return (
        typeof referencia === "string" &&

        /^privado\/materiales\/[a-f0-9]{48}\.(pdf|doc|docx|xls|xlsx|ppt|pptx|txt|zip|png|jpg|jpeg)$/
            .test(referencia)
    );
}

function urlDescarga(idMaterial) {

    return `${API_DESCARGA}?${new URLSearchParams({
        id_material: idMaterial
    }).toString()}`;
}

function urlModulo(modulo, parametros = {}) {

    return `docente.php?${new URLSearchParams({
        ...parametros,
        modulo
    }).toString()}`;
}

function filaVacia(columnas, texto) {

    return `
        <tr>
            <td
                colspan="${Number(columnas)}"
                class="mensaje-sin-usuarios text-center py-4"
            >
                ${esc(texto)}
            </td>
        </tr>
    `;
}

function textoConEnlaces(texto) {

    // Utilizar nodos DOM para evitar interpretar
    // contenido de estudiantes como código HTML.

    const contenedor = document.createElement("div");

    const contenido = String(texto ?? "");

    const expresion = /https?:\/\/[^\s<>"']+/gi;

    let posicion = 0;

    for (const coincidencia of contenido.matchAll(expresion)) {

        contenedor.append(
            document.createTextNode(
                contenido.slice(
                    posicion,
                    coincidencia.index
                )
            )
        );

        const valor = coincidencia[0];

        const enlaceSeguro = urlExterna(valor);

        if (enlaceSeguro) {

            const enlace = document.createElement("a");

            enlace.href = enlaceSeguro;

            enlace.target = "_blank";

            enlace.rel = "noopener noreferrer";

            enlace.textContent = valor;

            contenedor.append(enlace);

        } else {

            contenedor.append(
                document.createTextNode(valor)
            );
        }

        posicion =
            coincidencia.index + valor.length;
    }

    contenedor.append(
        document.createTextNode(
            contenido.slice(posicion)
        )
    );

    return contenedor;
}

// =====================================================
// 4. MENSAJES Y ERRORES
// =====================================================

function limpiarMensaje() {

    clearTimeout(temporizadorMensaje);

    mensaje.className = "";

    mensaje.replaceChildren();
}

function mostrarMensaje(
    texto,
    tipo = "success"
) {

    clearTimeout(temporizadorMensaje);

    const tiposPermitidos = [
        "success",
        "danger",
        "warning",
        "info"
    ];

    if (!tiposPermitidos.includes(tipo)) {
        tipo = "info";
    }

    mensaje.className =
        `alert alert-${tipo} alert-dismissible fade show`;

    mensaje.replaceChildren();

    const contenido = document.createElement("span");

    contenido.textContent = String(texto ?? "");

    const cerrar = document.createElement("button");

    cerrar.type = "button";

    cerrar.className = "btn-close";

    cerrar.setAttribute(
        "aria-label",
        "Cerrar mensaje"
    );

    // No utilizar data-bs-dismiss="alert".
    // Bootstrap eliminaría el contenedor permanente.

    cerrar.addEventListener(
        "click",
        limpiarMensaje
    );

    mensaje.append(
        contenido,
        cerrar
    );

    mensaje.scrollIntoView({
        behavior: "smooth",
        block: "nearest"
    });

    if (tipo === "success") {

        temporizadorMensaje = setTimeout(
            limpiarMensaje,
            5000
        );
    }
}

function manejarError(error) {

    if (
        error instanceof CampusApiError &&
        error.estado === 401
    ) {

        return;
    }

    const texto = error instanceof CampusApiError

        ? error.message

        : "Ocurrió un error inesperado en el módulo docente.";

    mostrarMensaje(
        texto,
        "danger"
    );
}

function marcarErrorCarga() {

    const tablas = [
        ["tablaMateriales", 5],
        ["tablaActividades", 6],
        ["tablaEntregas", 6],
        ["tablaCalificaciones", 5]
    ];

    tablas.forEach(([id, columnas]) => {

        const tabla = elemento(id);

        if (tabla) {

            const encabezados =
                tabla.closest("table")
                    ?.querySelectorAll("thead th").length;

            tabla.innerHTML = filaVacia(
                encabezados || columnas,
                "No fue posible cargar la información."
            );
        }
    });

    const resumen = elemento("resumen");

    if (resumen && !resumen.children.length) {

        resumen.textContent =
            "No fue posible cargar el resumen académico.";
    }

    const listaCursos = elemento("listaCursos");

    if (listaCursos && !listaCursos.children.length) {

        listaCursos.textContent =
            "No fue posible cargar los cursos.";
    }

    [
        "selectorGrupo",
        "selectorActividad",
        "btnNuevoMaterial",
        "btnNuevaActividad"
    ].forEach(id => {

        const control = elemento(id);

        if (control) {
            control.disabled = true;
        }
    });
}

// =====================================================
// 5. CONTROL DE OPERACIONES SIMULTÁNEAS
// =====================================================

async function ejecutarOperacion(
    control,
    operacion,
    recargar
) {

    if (operacionEnCurso) {
        return;
    }

    operacionEnCurso = true;

    const controles = [
        control,
        elemento("selectorGrupo"),
        elemento("selectorActividad"),
        elemento("btnNuevoMaterial"),
        elemento("btnNuevaActividad")
    ].filter(Boolean);

    const estados = new Map();

    controles.forEach(item => {

        if (!estados.has(item)) {

            estados.set(
                item,
                item.disabled
            );

            item.disabled = true;
        }
    });

    let resultado;

    try {

        resultado = await operacion();

        if (recargar) {

            try {

                await recargar();

            } catch (error) {

                if (error.estado !== 401) {

                    mostrarMensaje(
                        "La operación fue confirmada, pero no se pudo actualizar la vista. Recarga la página.",
                        "warning"
                    );
                }

                return;
            }
        }

        mostrarMensaje(
            resultado.message ||
            resultado.mensaje ||
            "Operación realizada correctamente."
        );

    } catch (error) {

        manejarError(error);

    } finally {

        estados.forEach(
            (estadoAnterior, item) => {

                item.disabled = estadoAnterior;
            }
        );

        operacionEnCurso = false;
    }
}

// =====================================================
// 6. MENÚ RESPONSIVO
// =====================================================

function iniciarMenu() {

    const boton = elemento("btnMenu");

    const menu = elemento("menuLateral");

    if (!boton || !menu) {
        return;
    }

    function cerrarMenu() {

        menu.classList.remove("abierto");

        boton.setAttribute(
            "aria-expanded",
            "false"
        );
    }

    boton.addEventListener("click", () => {

        const abierto = menu.classList.toggle(
            "abierto"
        );

        boton.setAttribute(
            "aria-expanded",
            String(abierto)
        );
    });

    document.addEventListener(
        "keydown",
        event => {

            if (event.key === "Escape") {

                cerrarMenu();
            }
        }
    );

    document.addEventListener(
        "click",
        event => {

            if (
                menu.classList.contains("abierto") &&
                !menu.contains(event.target) &&
                !boton.contains(event.target)
            ) {

                cerrarMenu();
            }
        }
    );

    menu.querySelectorAll("a").forEach(enlace => {

        enlace.addEventListener(
            "click",
            cerrarMenu
        );
    });
}

// =====================================================
// 7. CARGAR CURSOS DEL DOCENTE
// =====================================================

async function cargarCursos() {

    const resultado = await api("cursos");

    if (!Array.isArray(resultado.data)) {

        throw new CampusApiError(
            "La información de cursos no es válida."
        );
    }

    cursosDocente = resultado.data;

    return cursosDocente;
}

function mostrarSinCursos() {

    const selector = elemento("selectorGrupo");

    if (selector) {

        selector.replaceChildren(
            new Option(
                "No tiene cursos asignados",
                ""
            )
        );

        selector.disabled = true;
    }

    const selectorActividad =
        elemento("selectorActividad");

    if (selectorActividad) {

        selectorActividad.replaceChildren(
            new Option(
                "Sin actividades disponibles",
                ""
            )
        );

        selectorActividad.disabled = true;
    }

    [
        ["tablaMateriales", 5],
        ["tablaActividades", 6],
        ["tablaEntregas", 6],
        ["tablaCalificaciones", 5]

    ].forEach(([id, columnas]) => {

        const tabla = elemento(id);

        if (tabla) {

            tabla.innerHTML = filaVacia(
                columnas,
                "No tiene cursos asignados."
            );
        }
    });
}

async function prepararSelectorCurso() {

    const selector = elemento("selectorGrupo");

    if (!selector) {
        return null;
    }

    selector.disabled = true;

    await cargarCursos();

    if (cursosDocente.length === 0) {

        mostrarSinCursos();

        return null;
    }

    selector.replaceChildren();

    cursosDocente.forEach(curso => {

        const nombre =

            `${curso.codigo} · ${curso.nombre} · ` +

            `Grupo ${curso.numero_grupo} (${curso.periodo})`;

        selector.add(
            new Option(
                nombre,
                String(curso.id_grupo)
            )
        );
    });

    const solicitado = cursosDocente.find(

        curso =>
            String(curso.id_grupo) ===
            pagina.grupo
    );

    grupoActual = solicitado || cursosDocente[0];

    selector.value = String(
        grupoActual.id_grupo
    );

    selector.disabled = false;

    if (!solicitado) {

        history.replaceState(

            null,

            "",

            urlModulo(
                moduloActual,
                {
                    grupo: grupoActual.id_grupo
                }
            )
        );
    }

    selector.addEventListener(
        "change",
        () => {

            if (operacionEnCurso) {
                return;
            }

            window.location.href = urlModulo(

                moduloActual,

                {
                    grupo: selector.value
                }
            );
        }
    );

    // Mantener el curso seleccionado al cambiar
    // entre módulos académicos.

    document.querySelectorAll(
        ".menu-link[data-modulo]"

    ).forEach(enlace => {

        if (
            MODULOS_CON_CURSO.includes(
                enlace.dataset.modulo
            )
        ) {

            enlace.href = urlModulo(

                enlace.dataset.modulo,

                {
                    grupo: grupoActual.id_grupo
                }
            );
        }
    });

    return grupoActual;
}

// =====================================================
// 8. MÓDULO DE INICIO
// =====================================================

async function iniciarInicio() {

    const resultado = await api("dashboard");

    const datos = resultado.data;

    elemento("saludoDocente").textContent =

        `Bienvenido, ${datos.docente.nombre}.`;

    const tarjetas = [

        {
            titulo: "Cursos activos",
            valor: datos.resumen.grupos_activos,
            texto: "Grupos a cargo",
            icono: "bi-book-fill",
            color: "azul"
        },

        {
            titulo: "Estudiantes",
            valor: datos.resumen.estudiantes,
            texto: "Estudiantes con matrícula activa",
            icono: "bi-people-fill",
            color: "verde"
        },

        {
            titulo: "Por calificar",
            valor: datos.resumen.por_calificar,
            texto: "Entregas pendientes",
            icono: "bi-inbox-fill",
            color: "naranja"
        },

        {
            titulo: "Actividades abiertas",
            valor: datos.resumen.actividades_abiertas,
            texto: "Con fecha vigente",
            icono: "bi-hourglass-split",
            color: "morado"
        }
    ];

    elemento("resumen").innerHTML =

        tarjetas.map(tarjeta => `

            <article class="tarjeta-estadistica">

                <div class="estadistica-icono ${tarjeta.color}">

                    <i
                        class="bi ${tarjeta.icono}"
                        aria-hidden="true"
                    ></i>

                </div>

                <div>

                    <span>
                        ${esc(tarjeta.titulo)}
                    </span>

                    <h3>
                        ${numero(tarjeta.valor)}
                    </h3>

                    <p>
                        ${esc(tarjeta.texto)}
                    </p>

                </div>

            </article>

        `).join("");

    // Entregas pendientes de calificar.

    const pendientes = datos.entregas_pendientes;

    elemento("listaPendientes").innerHTML =

        pendientes.length === 0

            ? `
                <li class="lista-vacia">
                    No hay entregas pendientes de calificar.
                </li>
            `

            : pendientes.map(entrega => `

                <li>

                    <a href="${esc(urlModulo(
                        "entregas",
                        {
                            grupo: entrega.id_grupo,
                            actividad: entrega.id_actividad
                        }
                    ))}">

                        ${esc(entrega.estudiante)}

                    </a>

                    ${Number(entrega.tardia) === 1

                        ? `
                            <span class="estado pendiente ms-1">
                                Tardía
                            </span>
                        `

                        : ""
                    }

                    <small>

                        ${esc(entrega.actividad)} ·

                        ${esc(entrega.curso)} ·

                        ${formatoFecha(entrega.fecha_entrega)}

                    </small>

                </li>

            `).join("");

    // Unificar actividades y eventos próximos.

    const proximas = [

        ...datos.proximas_actividades.map(actividad => ({

            fecha: actividad.fecha_limite,

            titulo: actividad.titulo,

            detalle: `Fecha límite · ${actividad.curso}`,

            enlace: urlModulo(
                "entregas",
                {
                    grupo: actividad.id_grupo,
                    actividad: actividad.id_actividad
                }
            )
        })),

        ...datos.proximos_eventos.map(evento => ({

            fecha: evento.fecha_inicio,

            titulo: evento.titulo,

            detalle:

                `Evento · ${evento.curso}` +

                (evento.lugar
                    ? ` · ${evento.lugar}`
                    : ""),

            enlace: null
        }))

    ].sort(
        (a, b) => String(a.fecha).localeCompare(
            String(b.fecha)
        )
    );

    elemento("listaProximas").innerHTML =

        proximas.length === 0

            ? `
                <li class="lista-vacia">
                    No hay fechas próximas.
                </li>
            `

            : proximas.map(item => `

                <li>

                    ${item.enlace

                        ? `
                            <a href="${esc(item.enlace)}">
                                ${esc(item.titulo)}
                            </a>
                        `

                        : `
                            <strong>
                                ${esc(item.titulo)}
                            </strong>
                        `
                    }

                    <small>

                        ${esc(item.detalle)} ·

                        ${formatoFecha(item.fecha)}

                    </small>

                </li>

            `).join("");
}

// =====================================================
// 9. MÓDULO DE CURSOS
// =====================================================

async function iniciarCursos() {

    await cargarCursos();

    const contenedor = elemento("listaCursos");

    if (cursosDocente.length === 0) {

        contenedor.innerHTML = `
            <div class="panel-docente lista-vacia">
                No tiene cursos asignados.
            </div>
        `;

        return;
    }

    contenedor.innerHTML =

        cursosDocente.map(curso => {

            const horarios = Array.isArray(
                curso.horarios

            ) ? curso.horarios : [];

            const horario = horarios.map(h => {

                const dia =
                    DIAS[Number(h.dia_semana)] ||
                    "Día no definido";

                const inicio = String(
                    h.hora_inicio ?? ""
                ).slice(0, 5);

                const fin = String(
                    h.hora_fin ?? ""
                ).slice(0, 5);

                return (

                    `${dia} ${inicio}-${fin}` +

                    (h.aula
                        ? ` (${h.aula})`
                        : "")
                );

            }).join(", ");

            const grupo = {
                grupo: curso.id_grupo
            };

            const activo = esActivo(
                curso.activo
            );

            return `

                <article class="tarjeta-curso">

                    <div class="d-flex justify-content-between align-items-center gap-2">

                        <span class="codigo">

                            ${esc(curso.codigo)} ·

                            Grupo ${esc(curso.numero_grupo)}

                        </span>

                        <span class="estado ${activo ? "activo" : "inactivo"}">

                            ${activo ? "Activo" : "Inactivo"}

                        </span>

                    </div>

                    <h4>
                        ${esc(curso.nombre)}
                    </h4>

                    <p>

                        ${esc(curso.periodo)} ·

                        ${numero(curso.creditos)} créditos

                    </p>

                    ${curso.descripcion

                        ? `<p>${esc(curso.descripcion)}</p>`

                        : ""
                    }

                    <p>

                        <i class="bi bi-clock"></i>

                        ${horario

                            ? esc(horario)

                            : "Horario no registrado"
                        }

                    </p>

                    <div class="datos-curso">

                        <span>

                            <i class="bi bi-people"></i>

                            ${numero(curso.estudiantes)}/

                            ${numero(curso.cupo_maximo)} estudiantes

                        </span>

                        <span>

                            <i class="bi bi-list-check"></i>

                            ${numero(curso.actividades)} actividades

                        </span>

                        <span>

                            <i class="bi bi-inbox"></i>

                            ${numero(curso.por_calificar)} por calificar

                        </span>

                    </div>

                    <div class="accesos-curso">

                        <a
                            class="btn btn-secondary"
                            href="${esc(urlModulo("materiales", grupo))}"
                        >

                            <i class="bi bi-folder2-open"></i>

                            Materiales

                        </a>

                        <a
                            class="btn btn-secondary"
                            href="${esc(urlModulo("actividades", grupo))}"
                        >

                            <i class="bi bi-list-check"></i>

                            Actividades

                        </a>

                        <a
                            class="btn btn-secondary"
                            href="${esc(urlModulo("entregas", grupo))}"
                        >

                            <i class="bi bi-inbox"></i>

                            Entregas

                        </a>

                        <a
                            class="btn btn-secondary"
                            href="${esc(urlModulo("calificaciones", grupo))}"
                        >

                            <i class="bi bi-clipboard-data"></i>

                            Notas

                        </a>

                    </div>

                </article>
            `;

        }).join("");
}

// =====================================================
// 10. MÓDULO DE MATERIALES
// =====================================================

async function iniciarMateriales() {

    if (!await prepararSelectorCurso()) {
        return;
    }

    const modal = bootstrap.Modal.getOrCreateInstance(
        elemento("modalMaterial")
    );

    const formulario = elemento("formMaterial");

    const tabla = elemento("tablaMateriales");

    const botonNuevo = elemento("btnNuevoMaterial");

    async function cargar() {

        const resultado = await api(
            "materiales",
            {
                parametros: {
                    id_grupo: grupoActual.id_grupo
                }
            }
        );

        materiales = resultado.data;

        pintar();
    }

    function recursoMaterial(material) {

        if (
            esArchivoPrivado(
                material.enlace
            )
        ) {

            return `

                <a href="${esc(urlDescarga(material.id_material))}">

                    <i class="bi bi-file-earmark-arrow-down"></i>

                    Descargar archivo

                </a>
            `;
        }

        const enlace = urlExterna(
            material.enlace
        );

        if (enlace) {

            return `

                <a
                    href="${esc(enlace)}"
                    target="_blank"
                    rel="noopener noreferrer"
                >

                    <i class="bi bi-link-45deg"></i>

                    Abrir enlace

                </a>
            `;
        }

        if (material.enlace) {

            return `
                <span class="text-secondary">
                    Recurso no disponible
                </span>
            `;
        }

        return `
            <span class="text-secondary">
                Solo texto
            </span>
        `;
    }

    function pintar() {

        if (materiales.length === 0) {

            tabla.innerHTML = filaVacia(
                5,
                "Aún no hay materiales publicados en este curso."
            );

            return;
        }

        tabla.innerHTML = materiales.map(material => {

            const activo = esActivo(
                material.activo
            );

            return `

                <tr>

                    <td>

                        <strong>
                            ${esc(material.titulo)}
                        </strong>

                        ${material.descripcion

                            ? `
                                <div
                                    class="small text-secondary texto-corto"
                                    title="${esc(material.descripcion)}"
                                >
                                    ${esc(material.descripcion)}
                                </div>
                            `

                            : ""
                        }

                    </td>

                    <td>
                        ${recursoMaterial(material)}
                    </td>

                    <td>
                        ${formatoFecha(material.fecha_publicacion)}
                    </td>

                    <td>

                        <span class="estado ${activo ? "activo" : "inactivo"}">

                            ${activo ? "Visible" : "Oculto"}

                        </span>

                    </td>

                    <td class="text-nowrap">

                        <button
                            type="button"
                            class="accion editar"
                            data-accion="editar"
                            data-id="${esc(material.id_material)}"
                            title="Editar"
                            aria-label="Editar material"
                        >

                            <i class="bi bi-pencil"></i>

                        </button>

                        <button
                            type="button"
                            class="accion ${activo ? "desactivar" : "activar"}"
                            data-accion="estado"
                            data-id="${esc(material.id_material)}"
                            title="${activo ? "Ocultar" : "Mostrar"}"
                            aria-label="${activo ? "Ocultar material" : "Mostrar material"}"
                        >

                            <i class="bi ${activo ? "bi-eye-slash" : "bi-eye"}"></i>

                        </button>

                        <button
                            type="button"
                            class="accion desactivar"
                            data-accion="eliminar"
                            data-id="${esc(material.id_material)}"
                            title="Eliminar"
                            aria-label="Eliminar material"
                        >

                            <i class="bi bi-trash"></i>

                        </button>

                    </td>

                </tr>
            `;

        }).join("");
    }

    function abrirModal(material = null) {

        if (operacionEnCurso) {
            return;
        }

        formulario.reset();

        const archivoPropio =
            material &&
            esArchivoPrivado(material.enlace);

        elemento("tituloModalMaterial").textContent =

            material
                ? "Editar material"
                : "Publicar material";

        elemento("idMaterial").value =
            material?.id_material ?? "";

        elemento("tituloMaterial").value =
            material?.titulo ?? "";

        elemento("descripcionMaterial").value =
            material?.descripcion ?? "";

        elemento("enlaceMaterial").value =

            material && !archivoPropio

                ? urlExterna(material.enlace) || ""

                : "";

        elemento("archivoActual").innerHTML =

            archivoPropio

                ? `
                    Archivo actual:

                    <a href="${esc(urlDescarga(material.id_material))}">
                        Descargar
                    </a>.

                    Seleccione otro archivo solo si desea reemplazarlo.
                `

                : "";

        modal.show();
    }

    botonNuevo.addEventListener(
        "click",
        () => abrirModal()
    );

    tabla.addEventListener(
        "click",
        async event => {

            if (operacionEnCurso) {
                return;
            }

            const boton = event.target.closest(
                "button[data-accion]"
            );

            if (!boton) {
                return;
            }

            const material = materiales.find(

                item =>
                    String(item.id_material) ===
                    boton.dataset.id
            );

            if (!material) {
                return;
            }

            const accion = boton.dataset.accion;

            if (accion === "editar") {

                abrirModal(material);

                return;
            }

            if (accion === "estado") {

                await ejecutarOperacion(

                    boton,

                    () => api(
                        "material_estado",
                        {
                            metodo: "PUT",

                            datos: {
                                id_material: material.id_material,
                                activo: !esActivo(material.activo)
                            }
                        }
                    ),

                    cargar
                );

                return;
            }

            if (accion === "eliminar") {

                const confirmado = confirm(
                    `¿Eliminar el material "${material.titulo}"?`
                );

                if (!confirmado) {
                    return;
                }

                await ejecutarOperacion(

                    boton,

                    () => api(
                        "material_eliminar",
                        {
                            metodo: "DELETE",

                            parametros: {
                                id_material: material.id_material
                            }
                        }
                    ),

                    cargar
                );
            }
        }
    );

    formulario.addEventListener(
        "submit",
        async event => {

            event.preventDefault();

            if (operacionEnCurso) {
                return;
            }

            const archivo =
                elemento("archivoMaterial").files[0];

            const idMaterial =
                elemento("idMaterial").value;

            const titulo =
                elemento("tituloMaterial").value.trim();

            const descripcion =
                elemento("descripcionMaterial").value.trim();

            const enlace =
                elemento("enlaceMaterial").value.trim();

            const materialAnterior = materiales.find(

                item =>
                    String(item.id_material) === idMaterial
            );

            if (!titulo) {

                mostrarMensaje(
                    "Debe indicar el título del material.",
                    "danger"
                );

                return;
            }

            if (
                archivo &&
                archivo.size > 10 * 1024 * 1024
            ) {

                mostrarMensaje(
                    "El archivo supera el máximo permitido de 10 MB.",
                    "danger"
                );

                return;
            }

            if (
                !archivo &&
                enlace &&
                !urlExterna(enlace)
            ) {

                mostrarMensaje(
                    "Indique un enlace HTTP o HTTPS válido.",
                    "danger"
                );

                return;
            }

            if (
                !descripcion &&
                !enlace &&
                !archivo &&
                !esArchivoPrivado(materialAnterior?.enlace)
            ) {

                mostrarMensaje(
                    "Agregue una descripción, un enlace o un archivo.",
                    "danger"
                );

                return;
            }

            const datos = new FormData();

            if (idMaterial) {

                datos.append(
                    "id_material",
                    idMaterial
                );
            }

            datos.append(
                "id_grupo",
                grupoActual.id_grupo
            );

            datos.append(
                "titulo",
                titulo
            );

            datos.append(
                "descripcion",
                descripcion
            );

            datos.append(
                "enlace",
                archivo ? "" : enlace
            );

            if (archivo) {

                datos.append(
                    "archivo",
                    archivo
                );
            }

            await ejecutarOperacion(

                formulario.querySelector(
                    'button[type="submit"]'
                ),

                async () => {

                    const resultado = await api(
                        "material_guardar",
                        {
                            metodo: "POST",
                            datos
                        }
                    );

                    modal.hide();

                    return resultado;
                },

                cargar
            );
        }
    );

    await cargar();

    botonNuevo.disabled = false;
}

// =====================================================
// 11. MÓDULO DE ACTIVIDADES
// =====================================================

async function iniciarActividades() {

    if (!await prepararSelectorCurso()) {
        return;
    }

    const modal = bootstrap.Modal.getOrCreateInstance(
        elemento("modalActividad")
    );

    const formulario = elemento("formActividad");

    const tabla = elemento("tablaActividades");

    const botonNuevo = elemento("btnNuevaActividad");

    async function cargar() {

        const resultado = await api(
            "actividades",
            {
                parametros: {
                    id_grupo: grupoActual.id_grupo
                }
            }
        );

        actividades = resultado.data.actividades;

        valorTotal = Number(
            resultado.data.valor_total
        );

        pintar();
    }

    function pintar() {

        elemento("valorTotal").textContent =

            `${numero(valorTotal)} % de 100 %`;

        const barra = elemento("barraValor");

        const porcentaje = Math.max(
            0,
            Math.min(valorTotal, 100)
        );

        barra.style.width = `${porcentaje}%`;

        barra.setAttribute(
            "aria-valuenow",
            String(porcentaje)
        );

        barra.classList.toggle(
            "completo",
            valorTotal >= 100
        );

        if (actividades.length === 0) {

            tabla.innerHTML = filaVacia(
                6,
                "Aún no hay actividades en este curso."
            );

            return;
        }

        const ahora = fechaAcademicaActual();

        tabla.innerHTML = actividades.map(actividad => {

            const activa = esActivo(
                actividad.activo
            );

            const cerrada = String(
                actividad.fecha_limite
            ).replace("T", " ") < ahora;

            const entregadas = Number(
                actividad.entregadas
            );

            const porCalificar = Number(
                actividad.por_calificar
            );

            return `

                <tr>

                    <td>

                        <strong>
                            ${esc(actividad.titulo)}
                        </strong>

                        <div
                            class="small text-secondary texto-corto"
                            title="${esc(actividad.instrucciones)}"
                        >

                            ${esc(actividad.instrucciones)}

                        </div>

                    </td>

                    <td>

                        ${numero(actividad.puntaje_maximo)} %

                    </td>

                    <td>

                        ${formatoFecha(actividad.fecha_limite)}

                        <div>

                            <span class="estado ${cerrada || !activa ? "neutro" : "entregada"}">

                                ${!activa
                                    ? "No disponible"
                                    : cerrada
                                        ? "Cerrada"
                                        : "Abierta"
                                }

                            </span>

                        </div>

                    </td>

                    <td>

                        ${numero(entregadas)}

                        ${porCalificar > 0

                            ? `
                                <span class="estado pendiente ms-1">

                                    ${numero(porCalificar)} por calificar

                                </span>
                            `

                            : ""
                        }

                    </td>

                    <td>

                        <span class="estado ${activa ? "activo" : "inactivo"}">

                            ${activa ? "Activa" : "Inactiva"}

                        </span>

                    </td>

                    <td class="text-nowrap">

                        <a
                            class="accion ver"
                            title="Ver entregas"
                            aria-label="Ver entregas"
                            href="${esc(urlModulo(
                                "entregas",
                                {
                                    grupo: grupoActual.id_grupo,
                                    actividad: actividad.id_actividad
                                }
                            ))}"
                        >

                            <i class="bi bi-inbox"></i>

                        </a>

                        <button
                            type="button"
                            class="accion editar"
                            data-accion="editar"
                            data-id="${esc(actividad.id_actividad)}"
                            title="Editar"
                            aria-label="Editar actividad"
                        >

                            <i class="bi bi-pencil"></i>

                        </button>

                        <button
                            type="button"
                            class="accion ${activa ? "desactivar" : "activar"}"
                            data-accion="estado"
                            data-id="${esc(actividad.id_actividad)}"
                            title="${activa ? "Desactivar" : "Activar"}"
                            aria-label="${activa ? "Desactivar actividad" : "Activar actividad"}"
                        >

                            <i class="bi ${activa ? "bi-toggle-on" : "bi-toggle-off"}"></i>

                        </button>

                        <button
                            type="button"
                            class="accion desactivar"
                            data-accion="eliminar"
                            data-id="${esc(actividad.id_actividad)}"
                            title="Eliminar"
                            aria-label="Eliminar actividad"
                            ${entregadas > 0 ? "disabled" : ""}
                        >

                            <i class="bi bi-trash"></i>

                        </button>

                    </td>

                </tr>
            `;

        }).join("");
    }

    function abrirModal(actividad = null) {

        if (operacionEnCurso) {
            return;
        }

        formulario.reset();

        elemento("tituloModalActividad").textContent =

            actividad
                ? "Editar actividad"
                : "Crear actividad";

        elemento("idActividad").value =
            actividad?.id_actividad ?? "";

        elemento("tituloActividad").value =
            actividad?.titulo ?? "";

        elemento("instruccionesActividad").value =
            actividad?.instrucciones ?? "";

        elemento("valorActividad").value =
            actividad?.puntaje_maximo ?? "";

        elemento("limiteActividad").value =
            aInputFecha(actividad?.fecha_limite);

        const propio =

            actividad && esActivo(actividad.activo)

                ? Number(actividad.puntaje_maximo)

                : 0;

        const disponible = Math.max(

            0,

            Math.round(
                (100 - valorTotal + propio) * 100
            ) / 100
        );

        elemento("valorDisponible").textContent =

            actividad && !esActivo(actividad.activo)

                ? "El peso se comprobará al activar la actividad."

                : `Disponible en el curso: ${numero(disponible)} %`;

        modal.show();
    }

    botonNuevo.addEventListener(
        "click",
        () => abrirModal()
    );

    tabla.addEventListener(
        "click",
        async event => {

            if (operacionEnCurso) {
                return;
            }

            const boton = event.target.closest(
                "button[data-accion]"
            );

            if (!boton || boton.disabled) {
                return;
            }

            const actividad = actividades.find(

                item =>
                    String(item.id_actividad) ===
                    boton.dataset.id
            );

            if (!actividad) {
                return;
            }

            const accion = boton.dataset.accion;

            if (accion === "editar") {

                abrirModal(actividad);

                return;
            }

            if (accion === "estado") {

                await ejecutarOperacion(

                    boton,

                    () => api(
                        "actividad_estado",
                        {
                            metodo: "PUT",

                            datos: {

                                id_actividad:
                                    actividad.id_actividad,

                                activo:
                                    !esActivo(actividad.activo)
                            }
                        }
                    ),

                    cargar
                );

                return;
            }

            if (accion === "eliminar") {

                if (Number(actividad.entregadas) > 0) {

                    mostrarMensaje(
                        "No se pueden eliminar actividades que tienen entregas.",
                        "warning"
                    );

                    return;
                }

                if (!confirm(
                    `¿Eliminar la actividad "${actividad.titulo}"?`
                )) {

                    return;
                }

                await ejecutarOperacion(

                    boton,

                    () => api(
                        "actividad_eliminar",
                        {
                            metodo: "DELETE",

                            parametros: {
                                id_actividad: actividad.id_actividad
                            }
                        }
                    ),

                    cargar
                );
            }
        }
    );

    formulario.addEventListener(
        "submit",
        async event => {

            event.preventDefault();

            if (operacionEnCurso) {
                return;
            }

            const idActividad =
                elemento("idActividad").value;

            const titulo =
                elemento("tituloActividad").value.trim();

            const instrucciones =
                elemento("instruccionesActividad").value.trim();

            const puntaje =
                elemento("valorActividad").value;

            const fechaLimite =
                elemento("limiteActividad").value;

            const valor = Number(puntaje);

            if (
                !titulo ||
                !instrucciones ||
                !fechaLimite ||
                !puntaje ||
                !Number.isFinite(valor) ||
                valor < 0.01 ||
                valor > 100
            ) {

                mostrarMensaje(
                    "Complete los campos de la actividad correctamente.",
                    "danger"
                );

                return;
            }

            const anterior = actividades.find(

                actividad =>
                    String(actividad.id_actividad) === idActividad
            );

            const propia =

                anterior && esActivo(anterior.activo)

                    ? Number(anterior.puntaje_maximo)

                    : 0;

            const cuentaParaTotal =
                !anterior || esActivo(anterior.activo);

            if (cuentaParaTotal) {

                const usado = Math.round(
                    valorTotal * 100
                );

                const nuevo = Math.round(
                    valor * 100
                );

                const anteriorCentavos = Math.round(
                    propia * 100
                );

                if (
                    usado -
                    anteriorCentavos +
                    nuevo > 10000
                ) {

                    mostrarMensaje(
                        "El valor total de las actividades activas no puede superar el 100 %.",
                        "danger"
                    );

                    return;
                }
            }

            const datos = {

                titulo,

                instrucciones,

                puntaje_maximo: puntaje,

                fecha_limite: fechaLimite
            };

            const accion =

                idActividad

                    ? "actividad_editar"

                    : "actividad_crear";

            const metodo =

                idActividad

                    ? "PUT"

                    : "POST";

            if (idActividad) {

                datos.id_actividad = idActividad;

            } else {

                datos.id_grupo =
                    grupoActual.id_grupo;
            }

            await ejecutarOperacion(

                formulario.querySelector(
                    'button[type="submit"]'
                ),

                async () => {

                    const resultado = await api(
                        accion,
                        {
                            metodo,
                            datos
                        }
                    );

                    modal.hide();

                    return resultado;
                },

                cargar
            );
        }
    );

    await cargar();

    botonNuevo.disabled = false;
}

// =====================================================
// 12. MÓDULO DE ENTREGAS
// =====================================================

const CLASES_ESTADO = new Map([

    ["Sin entregar", "neutro"],

    ["Entregada", "entregada"],

    ["Entrega tardía", "pendiente"],

    ["Calificada", "activo"]
]);

async function iniciarEntregas() {

    if (!await prepararSelectorCurso()) {
        return;
    }

    const modal = bootstrap.Modal.getOrCreateInstance(
        elemento("modalCalificar")
    );

    const selector = elemento("selectorActividad");

    const tabla = elemento("tablaEntregas");

    const formulario = elemento("formCalificar");

    selector.disabled = true;

    const resultadoActividades = await api(
        "actividades",
        {
            parametros: {
                id_grupo: grupoActual.id_grupo
            }
        }
    );

    const lista =
        resultadoActividades.data.actividades;

    if (lista.length === 0) {

        selector.replaceChildren(
            new Option(
                "Sin actividades",
                ""
            )
        );

        tabla.innerHTML = filaVacia(
            6,
            "Este curso no tiene actividades."
        );

        return;
    }

    selector.replaceChildren();

    lista.forEach(actividad => {

        const titulo =

            actividad.titulo +

            (!esActivo(actividad.activo)
                ? " (inactiva)"
                : "") +

            (Number(actividad.por_calificar) > 0
                ? ` · ${actividad.por_calificar} por calificar`
                : "");

        selector.add(

            new Option(
                titulo,
                String(actividad.id_actividad)
            )
        );
    });

    const solicitada = lista.find(

        actividad =>
            String(actividad.id_actividad) ===
            pagina.actividad
    );

    selector.value = String(

        (solicitada || lista[0]).id_actividad
    );

    selector.disabled = false;

    history.replaceState(

        null,

        "",

        urlModulo(
            "entregas",
            {
                grupo: grupoActual.id_grupo,
                actividad: selector.value
            }
        )
    );

    selector.addEventListener(
        "change",
        () => {

            if (operacionEnCurso) {
                return;
            }

            // Navegación completa para evitar
            // respuestas de actividades simultáneas.

            window.location.href = urlModulo(

                "entregas",

                {
                    grupo: grupoActual.id_grupo,
                    actividad: selector.value
                }
            );
        }
    );

    async function cargar() {

        const resultado = await api(
            "entregas",
            {
                parametros: {
                    id_actividad: selector.value
                }
            }
        );

        actividadSeleccionada =
            resultado.data.actividad;

        entregas =
            resultado.data.entregas;

        pintar();
    }

    function pintar() {

        const actividad =
            actividadSeleccionada;

        const cantidadEntregas = entregas.filter(

            entrega =>
                entrega.id_entrega !== null

        ).length;

        const cantidadCalificadas = entregas.filter(

            entrega =>
                entrega.nota_obtenida !== null

        ).length;

        elemento("detalleActividad").innerHTML = `

            <h3 class="titulo-panel mb-2">

                ${esc(actividad.titulo)}

            </h3>

            <div class="small text-secondary">

                Fecha límite:

                ${formatoFecha(actividad.fecha_limite)}

                · Valor:

                ${numero(actividad.puntaje_maximo)} %

                · Entregadas:

                ${cantidadEntregas}/${entregas.length}

                · Calificadas:

                ${cantidadCalificadas}

            </div>
        `;

        if (entregas.length === 0) {

            tabla.innerHTML = filaVacia(
                6,
                "No hay estudiantes matriculados en este curso."
            );

            return;
        }

        tabla.innerHTML = entregas.map(entrega => {

            const tieneEntrega =
                entrega.id_entrega !== null;

            const tieneNota =
                entrega.nota_obtenida !== null;

            const enlace = urlExterna(
                entrega.contenido
            );

            const claseEstado =

                CLASES_ESTADO.get(
                    entrega.estado_mostrar
                ) || "neutro";

            return `

                <tr>

                    <td>

                        <strong>
                            ${esc(entrega.estudiante)}
                        </strong>

                        <div class="small text-secondary">
                            ${esc(entrega.correo)}
                        </div>

                    </td>

                    <td>

                        <span class="estado ${claseEstado}">

                            ${esc(entrega.estado_mostrar)}

                        </span>

                    </td>

                    <td>

                        ${formatoFecha(entrega.fecha_entrega)}

                    </td>

                    <td>

                        ${!tieneEntrega

                            ? "—"

                            : enlace

                                ? `
                                    <a
                                        href="${esc(enlace)}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >

                                        <i class="bi bi-box-arrow-up-right"></i>

                                        Abrir

                                    </a>
                                `

                                : `
                                    <div
                                        class="texto-corto"
                                        title="${esc(entrega.contenido)}"
                                    >

                                        ${esc(entrega.contenido)}

                                    </div>
                                `
                        }

                    </td>

                    <td>

                        ${tieneNota

                            ? `
                                <span class="nota-celda">

                                    ${numero(entrega.nota_obtenida)}

                                </span>
                            `

                            : "—"
                        }

                        ${entrega.observaciones

                            ? `
                                <i
                                    class="bi bi-chat-left-text text-secondary ms-1"
                                    title="Tiene retroalimentación"
                                ></i>
                            `

                            : ""
                        }

                    </td>

                    <td class="text-nowrap">

                        ${tieneEntrega

                            ? `
                                <button
                                    type="button"
                                    class="btn ${tieneNota ? "btn-secondary" : "btn-primary"} btn-sm"
                                    data-entrega="${esc(entrega.id_entrega)}"
                                >

                                    <i class="bi bi-pencil-square"></i>

                                    ${tieneNota ? "Editar nota" : "Calificar"}

                                </button>
                            `

                            : ""
                        }

                    </td>

                </tr>
            `;

        }).join("");
    }

    tabla.addEventListener(
        "click",
        event => {

            if (operacionEnCurso) {
                return;
            }

            const boton = event.target.closest(
                "button[data-entrega]"
            );

            if (!boton) {
                return;
            }

            const entrega = entregas.find(

                item =>
                    String(item.id_entrega) ===
                    boton.dataset.entrega
            );

            if (!entrega) {
                return;
            }

            formulario.reset();

            elemento("idEntrega").value =
                entrega.id_entrega;

            elemento("calEstudiante").textContent =
                entrega.estudiante;

            elemento("calFecha").textContent =

                `Entregado: ${formatoFecha(entrega.fecha_entrega)}` +

                (Number(entrega.tardia) === 1
                    ? " (entrega tardía)"
                    : "");

            const contenido = elemento("calContenido");

            contenido.replaceChildren(

                textoConEnlaces(
                    entrega.contenido
                )
            );

            elemento("notaEntrega").value =
                entrega.nota_obtenida ?? "";

            elemento("observacionesEntrega").value =
                entrega.observaciones ?? "";

            modal.show();
        }
    );

    formulario.addEventListener(
        "submit",
        async event => {

            event.preventDefault();

            if (operacionEnCurso) {
                return;
            }

            const idEntrega =
                elemento("idEntrega").value;

            const nota =
                elemento("notaEntrega").value;

            const observaciones =
                elemento("observacionesEntrega").value.trim();

            const valor = Number(nota);

            if (
                !idEntrega ||
                nota === "" ||
                !Number.isFinite(valor) ||
                valor < 0 ||
                valor > 100
            ) {

                mostrarMensaje(
                    "Debe indicar una nota válida entre 0 y 100.",
                    "danger"
                );

                return;
            }

            if (observaciones.length > 2000) {

                mostrarMensaje(
                    "La retroalimentación no puede superar 2000 caracteres.",
                    "danger"
                );

                return;
            }

            await ejecutarOperacion(

                formulario.querySelector(
                    'button[type="submit"]'
                ),

                async () => {

                    const resultado = await api(
                        "calificar",
                        {
                            metodo: "PUT",

                            datos: {

                                id_entrega: idEntrega,

                                nota_obtenida: nota,

                                observaciones
                            }
                        }
                    );

                    modal.hide();

                    return resultado;
                },

                cargar
            );
        }
    );

    await cargar();
}

// =====================================================
// 13. MÓDULO DE CALIFICACIONES
// =====================================================

async function iniciarCalificaciones() {

    if (!await prepararSelectorCurso()) {
        return;
    }

    const modal = bootstrap.Modal.getOrCreateInstance(
        elemento("modalNotaFinal")
    );

    const formulario = elemento("formNotaFinal");

    const tabla = elemento("tablaCalificaciones");

    let datosCurso = null;

    async function cargar() {

        const resultado = await api(
            "calificaciones",
            {
                parametros: {
                    id_grupo: grupoActual.id_grupo
                }
            }
        );

        datosCurso = resultado.data;

        pintar();
    }

    function pintar() {

        const actividades =
            datosCurso.actividades;

        const estudiantes =
            datosCurso.estudiantes;

        const columnas =
            actividades.length + 5;

        elemento("encabezadoCalificaciones").innerHTML = `

            <tr>

                <th scope="col">
                    Estudiante
                </th>

                ${actividades.map(actividad => `

                    <th
                        scope="col"
                        title="${esc(actividad.titulo)}"
                    >

                        ${esc(

                            actividad.titulo.length > 18

                                ? actividad.titulo.slice(0, 18) + "…"

                                : actividad.titulo
                        )}

                        <br>

                        <small>

                            ${numero(actividad.puntaje_maximo)} %

                        </small>

                    </th>

                `).join("")}

                <th scope="col">
                    Acumulado
                </th>

                <th scope="col">
                    Nota final
                </th>

                <th scope="col">
                    Observaciones
                </th>

                <th scope="col">
                    Acciones
                </th>

            </tr>
        `;

        if (estudiantes.length === 0) {

            tabla.innerHTML = filaVacia(
                columnas,
                "No hay estudiantes matriculados en este curso."
            );

            return;
        }

        tabla.innerHTML = estudiantes.map(estudiante => {

            const tieneNota =
                estudiante.nota_final !== null;

            return `

                <tr>

                    <td>

                        <strong>
                            ${esc(estudiante.estudiante)}
                        </strong>

                        <div class="small text-secondary">
                            ${esc(estudiante.correo)}
                        </div>

                    </td>

                    ${actividades.map(actividad => {

                        const nota = estudiante.notas?.[
                            actividad.id_actividad
                        ];

                        return `

                            <td>

                                ${numero(nota)}

                            </td>
                        `;

                    }).join("")}

                    <td class="nota-celda">

                        ${numero(estudiante.acumulado)}

                    </td>

                    <td>

                        ${tieneNota

                            ? `
                                <span class="estado neutro">

                                    ${numero(estudiante.nota_final)}

                                </span>
                            `

                            : "—"
                        }

                    </td>

                    <td>

                        <div
                            class="texto-corto"
                            title="${esc(estudiante.observaciones)}"
                        >

                            ${esc(estudiante.observaciones) || "—"}

                        </div>

                    </td>

                    <td class="text-nowrap">

                        <button
                            type="button"
                            class="btn btn-sm ${tieneNota ? "btn-secondary" : "btn-primary"}"
                            data-matricula="${esc(estudiante.id_matricula)}"
                        >

                            <i class="bi bi-clipboard-check"></i>

                            ${tieneNota ? "Editar" : "Registrar"}

                        </button>

                    </td>

                </tr>
            `;

        }).join("");
    }

    tabla.addEventListener(
        "click",
        event => {

            if (
                operacionEnCurso ||
                !datosCurso
            ) {

                return;
            }

            const boton = event.target.closest(
                "button[data-matricula]"
            );

            if (!boton) {
                return;
            }

            const estudiante = datosCurso.estudiantes.find(

                item =>
                    String(item.id_matricula) ===
                    boton.dataset.matricula
            );

            if (!estudiante) {
                return;
            }

            formulario.reset();

            elemento("idMatricula").value =
                estudiante.id_matricula;

            elemento("finalEstudiante").textContent =
                estudiante.estudiante;

            elemento("finalAcumulado").textContent =

                "Acumulado según las actividades calificadas: " +

                numero(estudiante.acumulado);

            elemento("notaFinal").value =

                estudiante.nota_final ??

                estudiante.acumulado ??

                "";

            elemento("observacionesFinal").value =
                estudiante.observaciones ?? "";

            modal.show();
        }
    );

    formulario.addEventListener(
        "submit",
        async event => {

            event.preventDefault();

            if (operacionEnCurso) {
                return;
            }

            const idMatricula =
                elemento("idMatricula").value;

            const notaFinal =
                elemento("notaFinal").value;

            const observaciones =
                elemento("observacionesFinal").value.trim();

            const valor = Number(notaFinal);

            if (
                !idMatricula ||
                notaFinal === "" ||
                !Number.isFinite(valor) ||
                valor < 0 ||
                valor > 100
            ) {

                mostrarMensaje(
                    "La nota final debe estar entre 0 y 100.",
                    "danger"
                );

                return;
            }

            if (observaciones.length > 2000) {

                mostrarMensaje(
                    "Las observaciones no pueden superar 2000 caracteres.",
                    "danger"
                );

                return;
            }

            await ejecutarOperacion(

                formulario.querySelector(
                    'button[type="submit"]'
                ),

                async () => {

                    const resultado = await api(
                        "calificacion_final",
                        {
                            metodo: "PUT",

                            datos: {

                                id_matricula: idMatricula,

                                nota_final: notaFinal,

                                observaciones
                            }
                        }
                    );

                    modal.hide();

                    return resultado;
                },

                cargar
            );
        }
    );

    await cargar();
}

// =====================================================
// 14. INICIALIZADORES DE MÓDULOS
// =====================================================

const iniciadores = {

    inicio: iniciarInicio,

    cursos: iniciarCursos,

    materiales: iniciarMateriales,

    actividades: iniciarActividades,

    entregas: iniciarEntregas,

    calificaciones: iniciarCalificaciones
};

// =====================================================
// 15. INICIALIZACIÓN GENERAL
// =====================================================

async function iniciar() {

    iniciarMenu();

    try {

        // No se obtiene la identidad del docente
        // desde la URL ni desde sessionStorage.
        //
        // La identidad es validada por PHP
        // y la base de datos.

        if (!/^[a-f0-9]{64}$/.test(csrfToken)) {

            throw new CampusApiError(
                "La sesión de seguridad no es válida. Vuelve a iniciar sesión.",
                403
            );
        }

        if (!Object.hasOwn(
            iniciadores,
            moduloActual
        )) {

            throw new CampusApiError(
                "El módulo solicitado no está disponible."
            );
        }

        if (
            typeof window.bootstrap === "undefined"
        ) {

            throw new CampusApiError(
                "No fue posible cargar los componentes de la interfaz."
            );
        }

        await iniciadores[moduloActual]();

    } catch (error) {

        if (error.estado !== 401) {

            marcarErrorCarga();
        }

        manejarError(error);
    }
}

// El cierre de sesión se realiza mediante
// el enlace real a ../api/logout.php.
//
// No es necesario borrar sessionStorage,
// porque la sesión es administrada por PHP.

iniciar();