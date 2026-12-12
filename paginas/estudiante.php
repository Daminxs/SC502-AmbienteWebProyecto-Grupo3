<?php

require_once __DIR__ . '/../app/config/sesion.php';
exigirRolVista('Estudiante');

session_start();

$moduloActual = $_GET['modulo'] ?? 'inicio';
$modulos = [
    'inicio'         => 'Panel del estudiante',
    'cursos'         => 'Mis cursos matriculados',
    'materiales'     => 'Contenidos y materiales',
    'actividades'    => 'Actividades y entregas',
    'calificaciones' => 'Calificaciones y progreso'
];

if (!array_key_exists($moduloActual, $modulos)) {
    $moduloActual = 'inicio';
}

$tituloModulo = $modulos[$moduloActual];

function enlaceModuloEstudiante($modulo, $texto, $icono, $actual) {
    $clase = $modulo === $actual ? 'menu-link activo' : 'menu-link';
    echo '<a class="' . $clase . '" href="estudiante.php?modulo=' . $modulo . '">';
    echo '<i class="bi ' . $icono . '"></i><span>' . $texto . '</span></a>';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($tituloModulo); ?> | Campus Virtual</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/administrador.css">
    <link rel="stylesheet" href="../css/estudiante.css">
</head>
<body>

<div class="contenedor-administracion">

    <!-- Barra lateral -->
    <aside class="barra-lateral" id="sidebar">
        <div class="marca">
            <div class="marca-icono">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <div>
                <h4>Campus Virtual</h4>
                <span>Portal del estudiante</span>
            </div>
        </div>

        <div class="informacion-usuario">
            <div class="avatar">
                <i class="bi bi-person-fill"></i>
            </div>
            <div>
                <strong id="nombreEstudianteSidebar">Estudiante</strong>
                <span id="programaEstudianteSidebar">Cargando programa...</span>
            </div>
        </div>

        <nav class="menu">
            <span class="menu-titulo">GENERAL</span>
            <?php enlaceModuloEstudiante('inicio', 'Dashboard', 'bi-grid-1x2-fill', $moduloActual); ?>

            <span class="menu-titulo">ESPACIO ACADÉMICO</span>
            <?php
            enlaceModuloEstudiante('cursos', 'Mis cursos', 'bi-book-fill', $moduloActual);
            enlaceModuloEstudiante('materiales', 'Materiales de estudio', 'bi-folder2-open', $moduloActual);
            enlaceModuloEstudiante('actividades', 'Actividades y entregas', 'bi-journal-check', $moduloActual);
            enlaceModuloEstudiante('calificaciones', 'Calificaciones y progreso', 'bi-bar-chart-line-fill', $moduloActual);
            ?>
        </nav>

        <div class="cerrar-sesion">
            <a href="../index.html">
                <i class="bi bi-box-arrow-left"></i> Cerrar sesión
            </a>
        </div>
    </aside>

    <!-- Contenido principal -->
    <main class="contenido-principal">

        <header class="encabezado">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-md-none" id="menuToggle" type="button" aria-label="Menú">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <h1><?php echo htmlspecialchars($tituloModulo); ?></h1>
                    <p>Campus Virtual Universitario</p>
                </div>
            </div>

            <div class="encabezado-derecha">
                <span class="estado-administrador">
                    <i class="bi bi-circle-fill"></i> Estudiante activo
                </span>
                <div class="avatar-pequeno">
                    <i class="bi bi-person-fill"></i>
                </div>
            </div>
        </header>

        <!-- Alerta global de estado de conexión -->
        <div id="alertaGlobal" class="alert alert-danger mx-4 mt-3 d-none" role="alert"></div>

        <?php if ($moduloActual === 'inicio'): ?>

            <section class="bienvenida">
                <div>
                    <span class="etiqueta-bienvenida">ESPACIO ACADÉMICO</span>
                    <h2 id="saludoEstudiante">Bienvenido a tu Campus Virtual</h2>
                    <p>
                        Consulta tus cursos matriculados, descarga materiales de estudio,
                        entrega tus asignaciones a tiempo y da seguimiento a tu progreso académico.
                    </p>
                </div>
                <div class="icono-bienvenida">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
            </section>

            <!-- KPIs -->
            <section class="estadisticas">
                <article class="tarjeta-estadistica">
                    <div class="estadistica-icono azul">
                        <i class="bi bi-book-fill"></i>
                    </div>
                    <div>
                        <span>Cursos activos</span>
                        <h3 id="kpiCursos">0</h3>
                        <p>Matriculados este período</p>
                    </div>
                </article>

                <article class="tarjeta-estadistica">
                    <div class="estadistica-icono naranja">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <span>Pendientes</span>
                        <h3 id="kpiPendientes">0</h3>
                        <p>Actividades por entregar</p>
                    </div>
                </article>

                <article class="tarjeta-estadistica">
                    <div class="estadistica-icono verde">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div>
                        <span>Completadas</span>
                        <h3 id="kpiCompletadas">0</h3>
                        <p>Asignaciones enviadas</p>
                    </div>
                </article>

                <article class="tarjeta-estadistica">
                    <div class="estadistica-icono morado">
                        <i class="bi bi-award-fill"></i>
                    </div>
                    <div>
                        <span>Promedio general</span>
                        <h3 id="kpiPromedio">--</h3>
                        <p>Actividades calificadas</p>
                    </div>
                </article>
            </section>

            <!-- Priorización de actividades y progreso por curso -->
            <section class="seccion-modulos">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="panel-superficie h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h4 class="titulo-tarjeta mb-1">Actividades próximas (Priorizadas)</h4>
                                    <p class="subtitulo-tarjeta mb-0">Ordenadas por cercanía de fecha límite</p>
                                </div>
                                <a href="estudiante.php?modulo=actividades" class="btn btn-sm btn-secondary">Ver todas</a>
                            </div>
                            <div id="listaProximasActividades" class="d-grid gap-3">
                                <p class="text-muted small">Cargando actividades...</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="panel-superficie h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h4 class="titulo-tarjeta mb-1">Progreso por curso</h4>
                                    <p class="subtitulo-tarjeta mb-0">Avance de entregas</p>
                                </div>
                                <a href="estudiante.php?modulo=calificaciones" class="btn btn-sm btn-secondary">Detalles</a>
                            </div>
                            <div id="listaProgresoDashboard" class="d-grid gap-3">
                                <p class="text-muted small">Cargando progreso...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        <?php elseif ($moduloActual === 'cursos'): ?>

            <section class="contenido-modulo">
                <div class="encabezado-modulo">
                    <div>
                        <h2>Cursos matriculados</h2>
                        <p>Consulta la información de tus asignaturas activas, docentes y horarios.</p>
                    </div>
                    <div class="buscador-usuario" style="min-width: 260px;">
                        <i class="bi bi-search"></i>
                        <input type="text" id="buscarCurso" placeholder="Buscar por código o curso...">
                    </div>
                </div>

                <div id="gridCursos" class="row g-3">
                    <div class="col-12"><p class="text-muted">Cargando cursos matriculados...</p></div>
                </div>
            </section>

        <?php elseif ($moduloActual === 'materiales'): ?>

            <section class="contenido-modulo">
                <div class="encabezado-modulo">
                    <div>
                        <h2>Contenidos y materiales</h2>
                        <p>Recursos didácticos, guías y enlaces compartidos por tus docentes.</p>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <select class="form-select" id="filtroCursoMaterial" style="min-width: 240px;">
                            <option value="">Todos los cursos</option>
                        </select>
                        <input type="text" class="form-control" id="buscarMaterial" placeholder="Buscar material..." style="max-width: 240px;">
                    </div>
                </div>

                <div id="listaMateriales" class="row g-3">
                    <div class="col-12"><p class="text-muted">Cargando materiales...</p></div>
                </div>
            </section>

        <?php elseif ($moduloActual === 'actividades'): ?>

            <section class="contenido-modulo">
                <div class="encabezado-modulo">
                    <div>
                        <h2>Actividades y entrega de asignaciones</h2>
                        <p>Gestiona tus tareas pendientes, revisa instrucciones y envía tus entregas.</p>
                    </div>
                    <select class="form-select" id="filtroCursoActividad" style="max-width: 270px;">
                        <option value="">Todos los cursos</option>
                    </select>
                </div>

                <ul class="nav nav-pills mb-3" id="tabsActividades" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-pendientes" data-bs-toggle="pill" data-bs-target="#panel-pendientes" type="button">
                            Pendientes <span class="badge bg-warning text-dark ms-1" id="badgePendientes">0</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-completadas" data-bs-toggle="pill" data-bs-target="#panel-completadas" type="button">
                            Completadas <span class="badge bg-success ms-1" id="badgeCompletadas">0</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="panel-pendientes">
                        <div id="contenedorPendientes" class="d-grid gap-3"></div>
                    </div>
                    <div class="tab-pane fade" id="panel-completadas">
                        <div id="contenedorCompletadas" class="d-grid gap-3"></div>
                    </div>
                </div>
            </section>

        <?php elseif ($moduloActual === 'calificaciones'): ?>

            <section class="contenido-modulo">
                <div class="encabezado-modulo">
                    <div>
                        <h2>Calificaciones, retroalimentación y progreso</h2>
                        <p>Revisa tu rendimiento acumulado por curso y las observaciones de tus docentes.</p>
                    </div>
                    <select class="form-select" id="filtroCursoNotas" style="max-width: 270px;">
                        <option value="">Todos los cursos</option>
                    </select>
                </div>

                <!-- Tarjetas de resumen por curso -->
                <div id="resumenProgresoCursos" class="row g-3 mb-4"></div>

                <!-- Tabla detallada de calificaciones -->
                <div class="tabla-usuarios">
                    <h4 class="titulo-tarjeta mb-3">Desglose de actividades evaluadas</h4>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Curso</th>
                                    <th>Actividad</th>
                                    <th>Estado</th>
                                    <th>Puntaje Máx.</th>
                                    <th>Nota Obtenida</th>
                                    <th>Retroalimentación</th>
                                </tr>
                            </thead>
                            <tbody id="tablaCalificaciones"></tbody>
                        </table>
                    </div>
                </div>
            </section>

        <?php endif; ?>

        <footer class="pie-pagina">
            Campus Virtual Universitario - 2026 | Módulo de Estudiante
        </footer>
    </main>
</div>

<!-- Modal para entregar / editar asignación -->
<div class="modal fade" id="modalEntrega" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="formEntrega">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEntregaTitulo">Entregar asignación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="entregaIdActividad">

                    <div class="alert alert-light border mb-3">
                        <strong id="entregaCursoLabel" class="d-block text-primary small"></strong>
                        <span id="entregaFechaLimiteLabel" class="text-muted small"></span>
                        <p id="entregaInstruccionesLabel" class="mt-2 mb-0 small"></p>
                    </div>

                    <div class="mb-3">
                        <label for="entregaContenido" class="form-label">Respuesta o enlace del documento / repositorio *</label>
                        <textarea class="form-control" id="entregaContenido" rows="5" required
                            placeholder="Escribe aquí tu respuesta o pega el enlace (Google Drive, GitHub, OneDrive, etc.) de tu entrega..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btnGuardarEntrega">
                        <i class="bi bi-send-fill"></i> Confirmar entrega
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal detalle de curso -->
<div class="modal fade" id="modalDetalleCurso" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detalleCursoTitulo">Detalle del curso</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detalleCursoCuerpo"></div>
            <div class="modal-footer">
                <a href="estudiante.php?modulo=materiales" id="btnIrMaterialesCurso" class="btn btn-secondary">
                    <i class="bi bi-folder2-open"></i> Ver materiales
                </a>
                <a href="estudiante.php?modulo=actividades" id="btnIrActividadesCurso" class="btn btn-primary">
                    <i class="bi bi-journal-check"></i> Ver actividades
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const MODULO_ESTUDIANTE = <?php echo json_encode($moduloActual); ?>;
</script>
<script src="../js/estudiante.js"></script>
</body>
</html>