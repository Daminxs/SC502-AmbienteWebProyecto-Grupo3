<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../app/config/sesion.php';
exigirRolVista('Docente');

$usuarioSesion = obtenerUsuarioSesion();
$nombreDocente = trim(($usuarioSesion['nombre'] ?? '') . ' ' . ($usuarioSesion['apellidos'] ?? '')) ?: 'Docente';
$correoDocente = $usuarioSesion['correo'] ?? 'docente@campusvirtual.edu';

$moduloActual = $_GET['modulo'] ?? 'inicio';
$modulos = [
    'inicio' => 'Panel del docente',
    'cursos' => 'Grupos y estudiantes',
    'materiales' => 'Materiales de estudio',
    'actividades' => 'Actividades académicas',
    'entregas' => 'Revisión de entregas',
    'calificaciones' => 'Calificaciones finales'
];

if (!array_key_exists($moduloActual, $modulos)) {
    $moduloActual = 'inicio';
}

$tituloModulo = $modulos[$moduloActual];

function enlaceModuloDocente($modulo, $texto, $icono, $actual)
{
    $clase = $modulo === $actual ? 'menu-link activo' : 'menu-link';
    echo '<a class="' . $clase . '" href="docente.php?modulo=' . $modulo . '">';
    echo '<i class="bi ' . $icono . '"></i><span>' . $texto . '</span></a>';
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php echo htmlspecialchars($tituloModulo); ?> | Campus Virtual
    </title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../public/css/administrador.css">
    <link rel="stylesheet" href="../public/css/docente.css">
</head>

<body>

    <div class="contenedor-administracion">
        <aside class="barra-lateral" id="sidebar">
            <div class="marca">
                <div class="marca-icono"><i class="bi bi-mortarboard-fill"></i></div>
                <div>
                    <h4>Campus Virtual</h4><span>Portal del docente</span>
                </div>
            </div>

            <div class="informacion-usuario">
                <div class="avatar"><i class="bi bi-person-video3"></i></div>
                <div>
                    <strong id="nombreDocenteSidebar">
                        <?php echo htmlspecialchars($nombreDocente); ?>
                    </strong>
                    <span id="correoDocenteSidebar">
                        <?php echo htmlspecialchars($correoDocente); ?>
                    </span>
                </div>
            </div>

            <nav class="menu">
                <span class="menu-titulo">GENERAL</span>
                <?php enlaceModuloDocente('inicio', 'Dashboard', 'bi-grid-1x2-fill', $moduloActual); ?>

                <span class="menu-titulo">GESTIÓN DOCENTE</span>
                <?php
                enlaceModuloDocente('cursos', 'Grupos y estudiantes', 'bi-people-fill', $moduloActual);
                enlaceModuloDocente('materiales', 'Materiales de estudio', 'bi-folder2-open', $moduloActual);
                enlaceModuloDocente('actividades', 'Actividades', 'bi-journal-plus', $moduloActual);
                enlaceModuloDocente('entregas', 'Entregas y notas', 'bi-check2-square', $moduloActual);
                enlaceModuloDocente('calificaciones', 'Calificaciones finales', 'bi-award-fill', $moduloActual);
                ?>
            </nav>

            <div class="cerrar-sesion">
                <a href="../app/usuarios/logout.php"><i class="bi bi-box-arrow-left"></i> Cerrar sesión</a>
            </div>
        </aside>

        <main class="contenido-principal">
            <header class="encabezado">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-light d-md-none" id="menuToggle" type="button" aria-label="Menú">
                        <i class="bi bi-list fs-4"></i>
                    </button>
                    <div>
                        <h1>
                            <?php echo htmlspecialchars($tituloModulo); ?>
                        </h1>
                        <p>Campus Virtual Universitario</p>
                    </div>
                </div>

                <div class="encabezado-derecha">
                    <span class="estado-administrador"><i class="bi bi-circle-fill"></i> Docente activo</span>
                    <div class="avatar-pequeno"><i class="bi bi-person-video3"></i></div>
                </div>
            </header>

            <div class="px-4 pt-3">
                <div id="mensajeDocente" class="alert d-none" role="alert"></div>
            </div>

            <?php if ($moduloActual === 'inicio'): ?>
                <section class="bienvenida">
                    <div>
                        <span class="etiqueta-bienvenida">ESPACIO DOCENTE</span>
                        <h2 id="saludoDocente">Bienvenido,
                            <?php echo htmlspecialchars($nombreDocente); ?>
                        </h2>
                        <p>Administra tus grupos, publica materiales, crea actividades y califica entregas.</p>
                    </div>
                    <div class="icono-bienvenida"><i class="bi bi-person-video3"></i></div>
                </section>

                <section class="estadisticas">
                    <article class="tarjeta-estadistica">
                        <div class="estadistica-icono azul"><i class="bi bi-collection-fill"></i></div>
                        <div><span>Grupos asignados</span>
                            <h3 id="kpiGruposDocente">0</h3>
                            <p>En el período actual</p>
                        </div>
                    </article>
                    <article class="tarjeta-estadistica">
                        <div class="estadistica-icono verde"><i class="bi bi-people-fill"></i></div>
                        <div><span>Estudiantes</span>
                            <h3 id="kpiEstudiantesDocente">0</h3>
                            <p>Matrículas activas</p>
                        </div>
                    </article>
                    <article class="tarjeta-estadistica">
                        <div class="estadistica-icono naranja"><i class="bi bi-inbox-fill"></i></div>
                        <div><span>Por calificar</span>
                            <h3 id="kpiEntregasPendientes">0</h3>
                            <p>Entregas pendientes</p>
                        </div>
                    </article>
                    <article class="tarjeta-estadistica">
                        <div class="estadistica-icono morado"><i class="bi bi-journal-check"></i></div>
                        <div><span>Actividades</span>
                            <h3 id="kpiActividadesActivas">0</h3>
                            <p>Asignaciones activas</p>
                        </div>
                    </article>
                </section>

                <section class="seccion-modulos">
                    <div class="encabezado-seccion-docente">
                        <div>
                            <h3 class="titulo-docente">Resumen de grupos</h3>
                            <p class="subtitulo-docente">Acceso rápido a revisiones por grupo</p>
                        </div>
                        <a href="docente.php?modulo=cursos" class="btn btn-sm btn-primary">Ver todos los grupos</a>
                    </div>
                    <div id="listaGruposResumen" class="row g-3"></div>
                </section>

            <?php elseif ($moduloActual === 'cursos'): ?>
                <section class="contenido-modulo">
                    <div class="encabezado-modulo">
                        <div>
                            <h2>Grupos asignados y matrícula</h2>
                            <p>Consulta horarios, cupos y estudiantes matriculados.</p>
                        </div>
                    </div>
                    <div id="gridGruposDocente" class="row g-3"></div>
                </section>

            <?php elseif ($moduloActual === 'materiales'): ?>
                <section class="contenido-modulo">
                    <div class="encabezado-modulo">
                        <div>
                            <h2>Materiales de estudio</h2>
                            <p>Publica guías, documentos o enlaces para tus grupos.</p>
                        </div>
                        <select class="form-select" id="filtroGrupoMaterial" style="max-width: 280px;">
                            <option value="">Todos mis grupos</option>
                        </select>
                    </div>
                    <div class="panel-docente mb-4">
                        <h4 class="titulo-docente mb-3">Publicar nuevo material</h4>
                        <form id="formMaterialDocente" class="row g-3">
                            <div class="col-md-4"><label class="form-label">Grupo *</label><select class="form-select"
                                    id="selectGrupoMaterial" required></select></div>
                            <div class="col-md-4"><label class="form-label">Título *</label><input type="text"
                                    class="form-control" id="tituloMaterial" required></div>
                            <div class="col-md-4"><label class="form-label">Enlace (URL)</label><input type="url"
                                    class="form-control" id="enlaceMaterial"></div>
                            <div class="col-12"><label class="form-label">Descripción</label><textarea class="form-control"
                                    id="descripcionMaterial" rows="2"></textarea></div>
                            <div class="col-12 text-end"><button type="submit" class="btn btn-primary"><i
                                        class="bi bi-plus-circle"></i> Publicar material</button></div>
                        </form>
                    </div>
                    <div id="listaMaterialesDocente" class="row g-3"></div>
                </section>

            <?php elseif ($moduloActual === 'actividades'): ?>
                <section class="contenido-modulo">
                    <div class="encabezado-modulo">
                        <div>
                            <h2>Actividades académicas</h2>
                            <p>Crea nuevas asignaciones y consulta las actividades de tus grupos.</p>
                        </div>
                        <select class="form-select" id="filtroGrupoActividad" style="max-width: 280px;">
                            <option value="">Todos mis grupos</option>
                        </select>
                    </div>
                    <div class="panel-docente mb-4">
                        <h4 class="titulo-docente mb-3">Crear nueva actividad</h4>
                        <form id="formActividadDocente" class="row g-3">
                            <div class="col-md-4"><label class="form-label">Grupo *</label><select class="form-select"
                                    id="selectGrupoActividad" required></select></div>
                            <div class="col-md-4"><label class="form-label">Título *</label><input type="text"
                                    class="form-control" id="tituloActividad" required></div>
                            <div class="col-md-2"><label class="form-label">Fecha límite *</label><input
                                    type="datetime-local" class="form-control" id="fechaLimiteActividad" required></div>
                            <div class="col-md-2"><label class="form-label">Puntaje máx. *</label><input type="number"
                                    class="form-control" id="puntajeActividad" min="1" max="100" step="0.5" value="25"
                                    required></div>
                            <div class="col-12"><label class="form-label">Instrucciones *</label><textarea
                                    class="form-control" id="instruccionesActividad" rows="3" required></textarea></div>
                            <div class="col-12 text-end"><button type="submit" class="btn btn-primary"><i
                                        class="bi bi-journal-plus"></i> Guardar actividad</button></div>
                        </form>
                    </div>
                    <div id="listaActividadesDocente" class="d-grid gap-3"></div>
                </section>

            <?php elseif ($moduloActual === 'entregas'): ?>
                <section class="contenido-modulo">
                    <div class="encabezado-modulo">
                        <div>
                            <h2>Revisión de entregas y calificación</h2>
                            <p>Revisa los envíos de los estudiantes y registra notas.</p>
                        </div>
                        <select class="form-select" id="filtroGrupoEntrega" style="max-width: 280px;">
                            <option value="">Todos mis grupos</option>
                        </select>
                    </div>
                    <div class="panel-docente">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Estudiante / Actividad</th>
                                        <th>Fecha de entrega</th>
                                        <th>Contenido / Enlace</th>
                                        <th>Estado / Nota</th>
                                        <th>Acción</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaEntregasDocente"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

            <?php elseif ($moduloActual === 'calificaciones'): ?>
                <section class="contenido-modulo">
                    <div class="encabezado-modulo">
                        <div>
                            <h2>Calificaciones finales por matrícula</h2>
                            <p>Consulta el acumulado y registra la nota final.</p>
                        </div>
                        <select class="form-select" id="filtroGrupoCalificacion" style="max-width: 280px;">
                            <option value="">Todos mis grupos</option>
                        </select>
                    </div>
                    <div class="panel-docente mb-4">
                        <h4 class="titulo-docente mb-2">Registrar / actualizar nota final</h4>
                        <p class="subtitulo-docente mb-3">Estudiante seleccionado: <strong id="finalEstudianteLabel">Ninguno
                                seleccionado</strong></p>
                        <form id="formNotaFinalDocente" class="row g-3">
                            <input type="hidden" id="finalIdMatricula">
                            <div class="col-md-3"><label class="form-label">Nota final (0 - 100) *</label><input
                                    type="number" class="form-control" id="notaFinalInput" min="0" max="100" step="0.01"
                                    required></div>
                            <div class="col-md-7"><label class="form-label">Observaciones de cierre</label><input
                                    type="text" class="form-control" id="observacionFinalInput"></div>
                            <div class="col-md-2 d-flex align-items-end"><button type="submit"
                                    class="btn btn-primary w-100">Guardar nota</button></div>
                        </form>
                    </div>
                    <div class="panel-docente">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Estudiante</th>
                                        <th>Grupo</th>
                                        <th>Prom. entregas</th>
                                        <th>Nota final</th>
                                        <th>Acción</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaCalificacionesDocente"></tbody>
                            </table>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <footer class="pie-pagina">Campus Virtual Universitario - 2026 | Módulo de Docente</footer>
        </main>
    </div>

    <div class="modal fade" id="modalEstudiantesGrupo" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Estudiantes matriculados en el grupo</h5><button type="button"
                        class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Estudiante</th>
                                    <th>Correo</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody id="tablaEstudiantesGrupo"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalCalificarEntrega" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form id="formCalificarEntrega">
                    <div class="modal-header">
                        <h5 class="modal-title">Calificar entrega de estudiante</h5><button type="button"
                            class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="calificarIdEntrega">
                        <p class="mb-1"><strong>Estudiante:</strong> <span id="calificarEstudianteNombre"></span></p>
                        <p class="mb-3 text-muted small" id="calificarActividadTitulo"></p>
                        <div class="mb-3"><label class="form-label">Contenido enviado por el estudiante</label>
                            <div class="caja-entrega-estudiante" id="calificarContenidoEntrega"></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4"><label for="notaEntregaInput" class="form-label">Nota obtenida
                                    *</label><input type="number" class="form-control" id="notaEntregaInput" min="0"
                                    max="100" step="0.01" required></div>
                            <div class="col-md-8"><label for="observacionesEntregaInput"
                                    class="form-label">Retroalimentación / observaciones</label><input type="text"
                                    class="form-control" id="observacionesEntregaInput"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> Guardar
                            calificación</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>const MODULO_DOCENTE = <?php echo json_encode($moduloActual); ?>;</script>
    <script src="../public/js/general.js"></script>
    <script src="../public/js/docente.js"></script>
</body>

</html>