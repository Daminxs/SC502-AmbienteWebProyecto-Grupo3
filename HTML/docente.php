<?php

/* =====================================================
   CAMPUS VIRTUAL UNIVERSITARIO
   PANEL DEL DOCENTE

   Basado en el módulo desarrollado por Nicole Delgado.

   Adaptado a:
   - Autenticación mediante sesiones PHP.
   - Protección por roles.
   - Protección CSRF.
   - Diseño institucional compartido.
   - API docente conectada a MySQL.
   ===================================================== */

// =====================================================
// 1. PROTECCIÓN DE LA PÁGINA
// =====================================================

$rolRequerido = "docente";

require_once __DIR__ . "/../api/proteger.php";

$nombreDocente = $_SESSION["nombre"] ?? "Docente";

// =====================================================
// 2. FUNCIONES AUXILIARES
// =====================================================

function escaparDocente(string $valor): string
{
    return htmlspecialchars(
        $valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

function obtenerIdentificadorDocente($valor): string
{
    if (
        !is_string($valor) &&
        !is_int($valor)
    ) {
        return "";
    }

    $id = filter_var(
        $valor,
        FILTER_VALIDATE_INT,
        [
            "options" => [
                "min_range" => 1
            ]
        ]
    );

    return $id === false
        ? ""
        : (string) $id;
}

// =====================================================
// 3. MÓDULOS PERMITIDOS
// =====================================================

$modulos = [

    "inicio" => "Panel principal",

    "cursos" => "Mis cursos asignados",

    "materiales" => "Contenidos y materiales",

    "actividades" => "Actividades",

    "entregas" => "Entregas de estudiantes",

    "calificaciones" => "Calificaciones"

];

$moduloActual = $_GET["modulo"] ?? "inicio";

if (
    !is_string($moduloActual) ||
    !array_key_exists(
        $moduloActual,
        $modulos
    )
) {
    $moduloActual = "inicio";
}

$tituloModulo = $modulos[$moduloActual];

$grupoActual = obtenerIdentificadorDocente(
    $_GET["grupo"] ?? null
);

$actividadActual = obtenerIdentificadorDocente(
    $_GET["actividad"] ?? null
);

$requiereCurso = in_array(
    $moduloActual,
    [
        "materiales",
        "actividades",
        "entregas",
        "calificaciones"
    ],
    true
);

// =====================================================
// 4. GENERAR ENLACES DEL MENÚ
// =====================================================

function enlaceModulo(
    string $modulo,
    string $texto,
    string $icono,
    string $actual
): void {

    $seleccionado = $modulo === $actual;

    $clase = "enlace-menu menu-link";

    if ($seleccionado) {
        $clase .= " active activo";
    }

    echo '<a class="' .
        escaparDocente($clase) .
        '" href="docente.php?modulo=' .
        rawurlencode($modulo) .
        '" data-modulo="' .
        escaparDocente($modulo) .
        '"';

    if ($seleccionado) {
        echo ' aria-current="page"';
    }

    echo '>';

    echo '<i class="bi ' .
        escaparDocente($icono) .
        '" aria-hidden="true"></i>';

    echo '<span>' .
        escaparDocente($texto) .
        '</span>';

    echo '</a>';
}

?>
<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <!-- Token utilizado por las solicitudes AJAX -->

    <meta
        name="csrf-token"
        content="<?= escaparDocente($csrfToken) ?>"
    >

    <title>
        <?= escaparDocente($tituloModulo) ?> |
        Campus Virtual
    </title>

    <!-- Bootstrap -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <!-- Diseño institucional compartido -->

    <link
        rel="stylesheet"
        href="../css/panel.css"
    >

    <!-- Estilos específicos del docente -->

    <link
        rel="stylesheet"
        href="../css/docente.css"
    >

</head>

<body
    class="pagina-docente"
    data-modulo="<?= escaparDocente($moduloActual) ?>"
    data-grupo="<?= escaparDocente($grupoActual) ?>"
    data-actividad="<?= escaparDocente($actividadActual) ?>"
>

    <!-- =========================================
         ESTRUCTURA GENERAL
         ========================================= -->

    <div class="contenedor-panel">

        <!-- =====================================
             MENÚ LATERAL
             ===================================== -->

        <aside
            class="menu-lateral"
            id="menuLateral"
        >

            <!-- Identidad institucional -->

            <div class="marca">

                <div class="marca-icono">

                    <i
                        class="bi bi-mortarboard-fill"
                        aria-hidden="true"
                    ></i>

                </div>

                <div class="marca-texto">

                    <strong>
                        Campus Virtual
                    </strong>

                    <span>
                        Panel docente
                    </span>

                </div>

            </div>

            <!-- Usuario autenticado -->

            <div class="informacion-usuario">

                <div class="avatar">

                    <i
                        class="bi bi-person-video3"
                        aria-hidden="true"
                    ></i>

                </div>

                <div>

                    <strong id="nombreDocente">
                        <?= escaparDocente($nombreDocente) ?>
                    </strong>

                    <span>
                        Docente
                    </span>

                </div>

            </div>

            <!-- Navegación -->

            <nav
                class="menu"
                aria-label="Navegación docente"
            >

                <div class="menu-titulo">
                    GENERAL
                </div>

                <?php

                enlaceModulo(
                    "inicio",
                    "Inicio",
                    "bi-grid-1x2-fill",
                    $moduloActual
                );

                enlaceModulo(
                    "cursos",
                    "Mis cursos",
                    "bi-book-fill",
                    $moduloActual
                );

                ?>

                <div class="menu-titulo">
                    GESTIÓN ACADÉMICA
                </div>

                <?php

                enlaceModulo(
                    "materiales",
                    "Contenidos y materiales",
                    "bi-folder2-open",
                    $moduloActual
                );

                enlaceModulo(
                    "actividades",
                    "Actividades",
                    "bi-list-check",
                    $moduloActual
                );

                enlaceModulo(
                    "entregas",
                    "Entregas",
                    "bi-inbox-fill",
                    $moduloActual
                );

                enlaceModulo(
                    "calificaciones",
                    "Calificaciones",
                    "bi-clipboard-data-fill",
                    $moduloActual
                );

                ?>

            </nav>

            <!-- Cierre de sesión real -->

            <div class="cerrar-sesion">

                <a
                    href="../api/logout.php"
                    id="btnCerrarSesion"
                    class="enlace-menu enlace-salir"
                >

                    <i
                        class="bi bi-box-arrow-left"
                        aria-hidden="true"
                    ></i>

                    <span>
                        Cerrar sesión
                    </span>

                </a>

            </div>

        </aside>

        <!-- =====================================
             ÁREA PRINCIPAL
             ===================================== -->

        <main class="area-principal">

            <!-- Barra superior -->

            <header class="barra-superior">

                <div class="d-flex align-items-center gap-3">

                    <button
                        type="button"
                        class="btn btn-outline-secondary boton-menu"
                        id="btnMenu"
                        aria-label="Abrir menú de navegación"
                        aria-controls="menuLateral"
                        aria-expanded="false"
                    >

                        <i
                            class="bi bi-list"
                            aria-hidden="true"
                        ></i>

                    </button>

                    <div>

                        <strong>
                            Campus Virtual Universitario
                        </strong>

                        <div class="small text-secondary">

                            Gestión académica docente

                        </div>

                    </div>

                </div>

                <div class="usuario-superior">

                    <div>

                        <strong>
                            <?= escaparDocente($nombreDocente) ?>
                        </strong>

                        <div class="small">

                            Docente

                        </div>

                    </div>

                    <div class="avatar-pequeno">

                        <i
                            class="bi bi-person-fill"
                            aria-hidden="true"
                        ></i>

                    </div>

                </div>

            </header>

            <!-- Contenido dinámico -->

            <div class="contenido-modulo">

                <div class="encabezado-pagina">

                    <h1>

                        <?= escaparDocente($tituloModulo) ?>

                    </h1>

                    <p>

                        Campus Virtual Universitario

                    </p>

                </div>

                <!-- Mensajes del sistema -->

                <div
                    id="mensaje"
                    role="status"
                    aria-live="polite"
                    aria-atomic="true"
                ></div>

                <noscript>

                    <div class="alert alert-warning">

                        Debe habilitar JavaScript para utilizar
                        las funciones del módulo docente.

                    </div>

                </noscript>

                <!-- Selector de curso -->

                <?php if ($requiereCurso): ?>

                    <div class="selector-curso panel-docente">

                        <label
                            class="form-label mb-0"
                            for="selectorGrupo"
                        >

                            <i
                                class="bi bi-book"
                                aria-hidden="true"
                            ></i>

                            Curso

                        </label>

                        <select
                            class="form-select"
                            id="selectorGrupo"
                        >

                            <option value="">
                                Cargando cursos...
                            </option>

                        </select>

                    </div>

                <?php endif; ?>

                <!-- =================================
                     MÓDULO 1: INICIO
                     ================================= -->

                <?php if ($moduloActual === "inicio"): ?>

                    <section class="bienvenida">

                        <div>

                            <span class="etiqueta-bienvenida">

                                PANEL DEL DOCENTE

                            </span>

                            <h2 id="saludoDocente">

                                Bienvenido,
                                <?= escaparDocente($nombreDocente) ?>.

                            </h2>

                            <p>

                                Desde este espacio puedes
                                administrar tus cursos,
                                publicar materiales, crear
                                actividades, revisar entregas
                                y registrar calificaciones.

                            </p>

                        </div>

                        <div class="icono-bienvenida">

                            <i
                                class="bi bi-person-video3"
                                aria-hidden="true"
                            ></i>

                        </div>

                    </section>

                    <!-- Indicadores reales de MySQL -->

                    <section
                        class="estadisticas"
                        id="resumen"
                        aria-label="Resumen académico"
                        aria-live="polite"
                    ></section>

                    <div class="row g-4">

                        <!-- Entregas pendientes -->

                        <div class="col-xl-6">

                            <section class="panel-docente h-100">

                                <h3 class="titulo-panel">

                                    <i
                                        class="bi bi-inbox"
                                        aria-hidden="true"
                                    ></i>

                                    Entregas por calificar

                                </h3>

                                <ul
                                    class="lista-docente"
                                    id="listaPendientes"
                                ></ul>

                            </section>

                        </div>

                        <!-- Próximas fechas -->

                        <div class="col-xl-6">

                            <section class="panel-docente h-100">

                                <h3 class="titulo-panel">

                                    <i
                                        class="bi bi-calendar-event"
                                        aria-hidden="true"
                                    ></i>

                                    Próximas fechas

                                </h3>

                                <ul
                                    class="lista-docente"
                                    id="listaProximas"
                                ></ul>

                            </section>

                        </div>

                    </div>

                <!-- =================================
                     MÓDULO 2: MIS CURSOS
                     ================================= -->

                <?php elseif ($moduloActual === "cursos"): ?>

                    <div class="encabezado-modulo">

                        <div>

                            <h2>
                                Mis cursos asignados
                            </h2>

                            <p>

                                Consulta los grupos que
                                impartes en los períodos
                                académicos registrados.

                            </p>

                        </div>

                    </div>

                    <div
                        class="rejilla-cursos"
                        id="listaCursos"
                        aria-live="polite"
                    ></div>

                <!-- =================================
                     MÓDULO 3: MATERIALES
                     ================================= -->

                <?php elseif ($moduloActual === "materiales"): ?>

                    <div class="encabezado-modulo">

                        <div>

                            <h2>
                                Contenidos y materiales
                            </h2>

                            <p>

                                Publica documentos,
                                enlaces, instrucciones
                                y recursos complementarios.

                            </p>

                        </div>

                        <button
                            type="button"
                            class="btn btn-primary"
                            id="btnNuevoMaterial"
                            disabled
                        >

                            <i
                                class="bi bi-plus-circle"
                                aria-hidden="true"
                            ></i>

                            Publicar material

                        </button>

                    </div>

                    <section class="panel-docente">

                        <div class="table-responsive">

                            <table class="table align-middle">

                                <thead>

                                    <tr>

                                        <th scope="col">
                                            Material
                                        </th>

                                        <th scope="col">
                                            Recurso
                                        </th>

                                        <th scope="col">
                                            Publicación
                                        </th>

                                        <th scope="col">
                                            Estado
                                        </th>

                                        <th scope="col">
                                            Acciones
                                        </th>

                                    </tr>

                                </thead>

                                <tbody id="tablaMateriales">

                                    <tr>

                                        <td colspan="5">

                                            Cargando materiales...

                                        </td>

                                    </tr>

                                </tbody>

                            </table>

                        </div>

                    </section>

                <!-- =================================
                     MÓDULO 4: ACTIVIDADES
                     ================================= -->

                <?php elseif ($moduloActual === "actividades"): ?>

                    <div class="encabezado-modulo">

                        <div>

                            <h2>
                                Actividades
                            </h2>

                            <p>

                                Crea y administra las
                                actividades evaluadas
                                del curso.

                            </p>

                        </div>

                        <button
                            type="button"
                            class="btn btn-primary"
                            id="btnNuevaActividad"
                            disabled
                        >

                            <i
                                class="bi bi-plus-circle"
                                aria-hidden="true"
                            ></i>

                            Crear actividad

                        </button>

                    </div>

                    <!-- Peso porcentual del curso -->

                    <section class="panel-docente mb-3">

                        <div
                            class="d-flex justify-content-between small mb-2"
                        >

                            <span>

                                Valor asignado del curso

                            </span>

                            <strong id="valorTotal">

                                0 %

                            </strong>

                        </div>

                        <div
                            class="progress"
                            style="height: 8px;"
                        >

                            <div
                                class="progress-bar"
                                id="barraValor"
                                style="width: 0%;"
                                role="progressbar"
                                aria-label="Peso asignado del curso"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="0"
                            ></div>

                        </div>

                    </section>

                    <section class="panel-docente">

                        <div class="table-responsive">

                            <table class="table align-middle">

                                <thead>

                                    <tr>

                                        <th scope="col">
                                            Actividad
                                        </th>

                                        <th scope="col">
                                            Valor
                                        </th>

                                        <th scope="col">
                                            Fecha límite
                                        </th>

                                        <th scope="col">
                                            Entregas
                                        </th>

                                        <th scope="col">
                                            Estado
                                        </th>

                                        <th scope="col">
                                            Acciones
                                        </th>

                                    </tr>

                                </thead>

                                <tbody id="tablaActividades">

                                    <tr>

                                        <td colspan="6">

                                            Cargando actividades...

                                        </td>

                                    </tr>

                                </tbody>

                            </table>

                        </div>

                    </section>

                <!-- =================================
                     MÓDULO 5: ENTREGAS
                     ================================= -->

                <?php elseif ($moduloActual === "entregas"): ?>

                    <div class="encabezado-modulo">

                        <div>

                            <h2>
                                Entregas de estudiantes
                            </h2>

                            <p>

                                Revisa los trabajos
                                recibidos, califícalos
                                y proporciona retroalimentación.

                            </p>

                        </div>

                        <div>

                            <label
                                class="form-label"
                                for="selectorActividad"
                            >

                                Actividad

                            </label>

                            <select
                                class="form-select selector-actividad"
                                id="selectorActividad"
                            >

                                <option value="">

                                    Cargando actividades...

                                </option>

                            </select>

                        </div>

                    </div>

                    <section class="panel-docente">

                        <div
                            id="detalleActividad"
                            class="mb-3"
                        ></div>

                        <div class="table-responsive">

                            <table class="table align-middle">

                                <thead>

                                    <tr>

                                        <th scope="col">
                                            Estudiante
                                        </th>

                                        <th scope="col">
                                            Estado
                                        </th>

                                        <th scope="col">
                                            Fecha de entrega
                                        </th>

                                        <th scope="col">
                                            Contenido
                                        </th>

                                        <th scope="col">
                                            Nota
                                        </th>

                                        <th scope="col">
                                            Acciones
                                        </th>

                                    </tr>

                                </thead>

                                <tbody id="tablaEntregas">

                                    <tr>

                                        <td colspan="6">

                                            Seleccione una actividad.

                                        </td>

                                    </tr>

                                </tbody>

                            </table>

                        </div>

                    </section>

                <!-- =================================
                     MÓDULO 6: CALIFICACIONES
                     ================================= -->

                <?php elseif ($moduloActual === "calificaciones"): ?>

                    <div class="encabezado-modulo">

                        <div>

                            <h2>
                                Calificaciones
                            </h2>

                            <p>

                                Consulta las notas por
                                actividad, el acumulado
                                académico y registra la
                                calificación final.

                            </p>

                        </div>

                    </div>

                    <section class="panel-docente">

                        <div class="table-responsive">

                            <table class="table align-middle">

                                <thead
                                    id="encabezadoCalificaciones"
                                ></thead>

                                <tbody
                                    id="tablaCalificaciones"
                                ></tbody>

                            </table>

                        </div>

                        <p class="nota-informativa mt-3">

                            <i
                                class="bi bi-info-circle"
                                aria-hidden="true"
                            ></i>

                            El acumulado se calcula
                            multiplicando cada nota
                            de 0 a 100 por el peso
                            porcentual de su actividad.

                        </p>

                    </section>

                <?php endif; ?>

            </div>

            <!-- Pie de página -->

            <footer class="pie-pagina">

                Campus Virtual Universitario
                &copy; <?= date("Y") ?>

            </footer>

        </main>

    </div>

    <!-- =========================================
         MODAL 1: PUBLICAR O EDITAR MATERIAL
         ========================================= -->

    <div
        class="modal fade"
        id="modalMaterial"
        tabindex="-1"
        aria-labelledby="tituloModalMaterial"
        aria-hidden="true"
    >

        <div
            class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg"
        >

            <div class="modal-content">

                <form
                    id="formMaterial"
                    method="post"
                    enctype="multipart/form-data"
                >

                    <div class="modal-header">

                        <h5
                            class="modal-title"
                            id="tituloModalMaterial"
                        >

                            Publicar material

                        </h5>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Cerrar"
                        ></button>

                    </div>

                    <div class="modal-body">

                        <input
                            type="hidden"
                            id="idMaterial"
                        >

                        <div class="mb-3">

                            <label
                                class="form-label"
                                for="tituloMaterial"
                            >

                                Título

                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="tituloMaterial"
                                maxlength="150"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label
                                class="form-label"
                                for="descripcionMaterial"
                            >

                                Descripción o instrucciones

                            </label>

                            <textarea
                                class="form-control"
                                id="descripcionMaterial"
                                rows="4"
                            ></textarea>

                        </div>

                        <div class="row g-3">

                            <div class="col-md-6">

                                <label
                                    class="form-label"
                                    for="enlaceMaterial"
                                >

                                    Enlace externo (opcional)

                                </label>

                                <input
                                    type="url"
                                    class="form-control"
                                    id="enlaceMaterial"
                                    placeholder="https://..."
                                >

                            </div>

                            <div class="col-md-6">

                                <label
                                    class="form-label"
                                    for="archivoMaterial"
                                >

                                    Archivo (máximo 10 MB)

                                </label>

                                <input
                                    type="file"
                                    class="form-control"
                                    id="archivoMaterial"
                                    accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip,.png,.jpg,.jpeg"
                                >

                                <div
                                    class="form-text"
                                    id="archivoActual"
                                ></div>

                            </div>

                        </div>

                        <p class="nota-informativa mt-3">

                            <i
                                class="bi bi-info-circle"
                                aria-hidden="true"
                            ></i>

                            Puedes utilizar una descripción,
                            un enlace o un archivo. Si
                            proporcionas un enlace y un archivo,
                            se guardará el archivo.

                        </p>

                    </div>

                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                        >

                            Cancelar

                        </button>

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            Guardar material

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

    <!-- =========================================
         MODAL 2: CREAR O EDITAR ACTIVIDAD
         ========================================= -->

    <div
        class="modal fade"
        id="modalActividad"
        tabindex="-1"
        aria-labelledby="tituloModalActividad"
        aria-hidden="true"
    >

        <div
            class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg"
        >

            <div class="modal-content">

                <form
                    id="formActividad"
                    method="post"
                >

                    <div class="modal-header">

                        <h5
                            class="modal-title"
                            id="tituloModalActividad"
                        >

                            Crear actividad

                        </h5>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Cerrar"
                        ></button>

                    </div>

                    <div class="modal-body">

                        <input
                            type="hidden"
                            id="idActividad"
                        >

                        <div class="mb-3">

                            <label
                                class="form-label"
                                for="tituloActividad"
                            >

                                Título

                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="tituloActividad"
                                maxlength="150"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label
                                class="form-label"
                                for="instruccionesActividad"
                            >

                                Instrucciones

                            </label>

                            <textarea
                                class="form-control"
                                id="instruccionesActividad"
                                rows="5"
                                required
                            ></textarea>

                        </div>

                        <div class="row g-3">

                            <div class="col-md-6">

                                <label
                                    class="form-label"
                                    for="valorActividad"
                                >

                                    Valor en el curso (%)

                                </label>

                                <input
                                    type="number"
                                    class="form-control"
                                    id="valorActividad"
                                    min="0.01"
                                    max="100"
                                    step="0.01"
                                    required
                                >

                                <div
                                    class="form-text"
                                    id="valorDisponible"
                                ></div>

                            </div>

                            <div class="col-md-6">

                                <label
                                    class="form-label"
                                    for="limiteActividad"
                                >

                                    Fecha límite de entrega

                                </label>

                                <input
                                    type="datetime-local"
                                    class="form-control"
                                    id="limiteActividad"
                                    required
                                >

                            </div>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                        >

                            Cancelar

                        </button>

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            Guardar actividad

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

    <!-- =========================================
         MODAL 3: CALIFICAR ENTREGA
         ========================================= -->

    <div
        class="modal fade"
        id="modalCalificar"
        tabindex="-1"
        aria-labelledby="tituloModalCalificar"
        aria-hidden="true"
    >

        <div
            class="modal-dialog modal-dialog-centered modal-dialog-scrollable"
        >

            <div class="modal-content">

                <form
                    id="formCalificar"
                    method="post"
                >

                    <div class="modal-header">

                        <h5
                            class="modal-title"
                            id="tituloModalCalificar"
                        >

                            Calificar entrega

                        </h5>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Cerrar"
                        ></button>

                    </div>

                    <div class="modal-body">

                        <input
                            type="hidden"
                            id="idEntrega"
                        >

                        <p
                            class="mb-1 fw-bold"
                            id="calEstudiante"
                        ></p>

                        <p
                            class="small text-secondary mb-2"
                            id="calFecha"
                        ></p>

                        <div
                            class="contenido-entrega mb-3"
                            id="calContenido"
                        ></div>

                        <div class="mb-3">

                            <label
                                class="form-label"
                                for="notaEntrega"
                            >

                                Nota (0 a 100)

                            </label>

                            <input
                                type="number"
                                class="form-control"
                                id="notaEntrega"
                                min="0"
                                max="100"
                                step="0.01"
                                required
                            >

                        </div>

                        <div>

                            <label
                                class="form-label"
                                for="observacionesEntrega"
                            >

                                Retroalimentación

                            </label>

                            <textarea
                                class="form-control"
                                id="observacionesEntrega"
                                rows="5"
                                maxlength="2000"
                                placeholder="Observaciones sobre el trabajo y áreas de mejora"
                            ></textarea>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                        >

                            Cancelar

                        </button>

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            Guardar calificación

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

    <!-- =========================================
         MODAL 4: REGISTRAR NOTA FINAL
         ========================================= -->

    <div
        class="modal fade"
        id="modalNotaFinal"
        tabindex="-1"
        aria-labelledby="tituloModalNotaFinal"
        aria-hidden="true"
    >

        <div
            class="modal-dialog modal-dialog-centered modal-dialog-scrollable"
        >

            <div class="modal-content">

                <form
                    id="formNotaFinal"
                    method="post"
                >

                    <div class="modal-header">

                        <h5
                            class="modal-title"
                            id="tituloModalNotaFinal"
                        >

                            Registrar nota final

                        </h5>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Cerrar"
                        ></button>

                    </div>

                    <div class="modal-body">

                        <input
                            type="hidden"
                            id="idMatricula"
                        >

                        <p
                            class="mb-1 fw-bold"
                            id="finalEstudiante"
                        ></p>

                        <p
                            class="small text-secondary mb-3"
                            id="finalAcumulado"
                        ></p>

                        <div class="mb-3">

                            <label
                                class="form-label"
                                for="notaFinal"
                            >

                                Nota final (0 a 100)

                            </label>

                            <input
                                type="number"
                                class="form-control"
                                id="notaFinal"
                                min="0"
                                max="100"
                                step="0.01"
                                required
                            >

                        </div>

                        <div>

                            <label
                                class="form-label"
                                for="observacionesFinal"
                            >

                                Observaciones

                            </label>

                            <textarea
                                class="form-control"
                                id="observacionesFinal"
                                rows="4"
                                maxlength="2000"
                            ></textarea>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                        >

                            Cancelar

                        </button>

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            Guardar nota final

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

    <!-- =========================================
         JAVASCRIPT
         ========================================= -->

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
    ></script>

    <script src="../js/docente.js"></script>

</body>

</html>