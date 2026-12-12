<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../app/config/sesion.php';
exigirRolVista('Administrador');

$usuarioSesion = obtenerUsuarioSesion();
$nombreAdministrador = trim(($usuarioSesion['nombre'] ?? '') . ' ' . ($usuarioSesion['apellidos'] ?? '')) ?: 'Administrador';
$correoAdministrador = $usuarioSesion['correo'] ?? 'admin@campusvirtual.edu';

$moduloActual = $_GET['modulo'] ?? 'inicio';
$modulos = [
    'inicio' => 'Panel principal',
    'usuarios' => 'Gestión de usuarios',
    'roles' => 'Gestión de roles',
    'cursos' => 'Administración de cursos',
    'periodos' => 'Períodos académicos',
    'calendario' => 'Calendario académico',
    'notificaciones' => 'Notificaciones',
    'avisos' => 'Comunicación y avisos',
    'perfil' => 'Mi perfil'
];

if (!array_key_exists($moduloActual, $modulos)) {
    $moduloActual = 'inicio';
}

$tituloModulo = $modulos[$moduloActual];

function enlaceModulo($modulo, $texto, $icono, $actual)
{
    $clase = $modulo === $actual ? 'menu-link activo' : 'menu-link';
    echo '<a class="' . $clase . '" href="administrador.php?modulo=' . $modulo . '">';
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
    <link rel="stylesheet" href="../public/css/administrador.css">
</head>

<body>

    <div class="contenedor-administracion">
        <aside class="barra-lateral" id="sidebar">
            <div class="marca">
                <div class="marca-icono"><i class="bi bi-mortarboard-fill"></i></div>
                <div>
                    <h4>Campus Virtual</h4>
                    <span>Panel administrativo</span>
                </div>
            </div>

            <div class="informacion-usuario">
                <div class="avatar"><i class="bi bi-person-fill"></i></div>
                <div>
                    <strong
                        id="nombreAdministradorSidebar"><?php echo htmlspecialchars($nombreAdministrador); ?></strong>
                    <span id="correoAdministradorSidebar">Administrador</span>
                </div>
            </div>

            <nav class="menu">
                <span class="menu-titulo">GENERAL</span>
                <?php enlaceModulo('inicio', 'Inicio', 'bi-grid-1x2-fill', $moduloActual); ?>

                <span class="menu-titulo">ADMINISTRACIÓN</span>
                <?php
                enlaceModulo('usuarios', 'Usuarios', 'bi-people-fill', $moduloActual);
                enlaceModulo('roles', 'Roles', 'bi-shield-lock-fill', $moduloActual);
                enlaceModulo('cursos', 'Cursos', 'bi-book-fill', $moduloActual);
                enlaceModulo('periodos', 'Períodos académicos', 'bi-calendar-range', $moduloActual);
                ?>

                <span class="menu-titulo">MÓDULOS GENERALES</span>
                <?php
                enlaceModulo('calendario', 'Calendario', 'bi-calendar3', $moduloActual);
                enlaceModulo('notificaciones', 'Notificaciones', 'bi-bell-fill', $moduloActual);
                enlaceModulo('avisos', 'Comunicación y avisos', 'bi-megaphone-fill', $moduloActual);
                enlaceModulo('perfil', 'Mi perfil', 'bi-person-circle', $moduloActual);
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
                        <h1><?php echo htmlspecialchars($tituloModulo); ?></h1>
                        <p>Campus Virtual Universitario</p>
                    </div>
                </div>

                <div class="encabezado-derecha">
                    <span class="estado-administrador"><i class="bi bi-circle-fill"></i> Administrador</span>
                    <div class="avatar-pequeno"><i class="bi bi-person-fill"></i></div>
                </div>
            </header>

            <?php if ($moduloActual === 'inicio'): ?>
                <section class="bienvenida">
                    <div>
                        <span class="etiqueta-bienvenida">PANEL DE CONTROL</span>
                        <h2>Bienvenido al sistema administrativo</h2>
                        <p>Administra usuarios, roles, cursos, períodos y comunicación del campus universitario.</p>
                    </div>
                    <div class="icono-bienvenida"><i class="bi bi-mortarboard-fill"></i></div>
                </section>

                <section class="estadisticas">
                    <article class="tarjeta-estadistica">
                        <div class="estadistica-icono azul"><i class="bi bi-people-fill"></i></div>
                        <div><span>Usuarios</span>
                            <h3>Gestión</h3>
                            <p>Administrar usuarios</p>
                        </div>
                    </article>
                    <article class="tarjeta-estadistica">
                        <div class="estadistica-icono verde"><i class="bi bi-book-fill"></i></div>
                        <div><span>Cursos</span>
                            <h3>Gestión</h3>
                            <p>Administrar cursos</p>
                        </div>
                    </article>
                    <article class="tarjeta-estadistica">
                        <div class="estadistica-icono naranja"><i class="bi bi-calendar-range"></i></div>
                        <div><span>Períodos</span>
                            <h3>Gestión</h3>
                            <p>Administrar períodos</p>
                        </div>
                    </article>
                    <article class="tarjeta-estadistica">
                        <div class="estadistica-icono morado"><i class="bi bi-bell-fill"></i></div>
                        <div><span>Notificaciones</span>
                            <h3>Gestión</h3>
                            <p>Administrar notificaciones</p>
                        </div>
                    </article>
                </section>

                <section class="seccion-modulos">
                    <div class="titulo-seccion">
                        <div>
                            <h3>Accesos administrativos</h3>
                            <p>Selecciona el módulo que deseas administrar.</p>
                        </div>
                    </div>
                    <div class="rejilla-modulos">
                        <?php
                        $tarjetas = [
                            ['usuarios', 'Usuarios', 'bi-people-fill', 'Administración de estudiantes, docentes y usuarios.'],
                            ['roles', 'Roles', 'bi-shield-lock-fill', 'Consulta de roles y funciones del sistema.'],
                            ['cursos', 'Cursos', 'bi-book-fill', 'Administración de los cursos universitarios.'],
                            ['periodos', 'Períodos académicos', 'bi-calendar-range', 'Control de períodos y fechas académicas.'],
                            ['calendario', 'Calendario', 'bi-calendar3', 'Consulta de eventos académicos.'],
                            ['notificaciones', 'Notificaciones', 'bi-bell-fill', 'Consulta y registro de notificaciones.'],
                            ['avisos', 'Avisos y comunicación', 'bi-megaphone-fill', 'Publicación de avisos institucionales.'],
                            ['perfil', 'Mi perfil', 'bi-person-circle', 'Consulta y actualización de información personal.']
                        ];
                        foreach ($tarjetas as $t) {
                            echo '<a href="administrador.php?modulo=' . $t[0] . '" class="tarjeta-modulo">';
                            echo '<i class="bi ' . $t[2] . '"></i><h4>' . $t[1] . '</h4><p>' . $t[3] . '</p>';
                            echo '<span>Ingresar <i class="bi bi-arrow-right"></i></span></a>';
                        }
                        ?>
                    </div>
                </section>

            <?php elseif ($moduloActual === 'usuarios'): ?>
                <section class="panel-completo">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Gestión de usuarios</h2>
                            <p>Registra, consulta y administra las cuentas del campus.</p>
                        </div>
                        <button class="btn btn-primary" onclick="abrirFormulario()"><i class="bi bi-plus-circle"></i>
                            Registrar usuario</button>
                    </div>

                    <div class="resumen-modulo">
                        <div class="resumen-item"><span>Total de usuarios</span><strong id="totalRegistros">0</strong></div>
                        <div class="resumen-item"><span>Usuarios activos</span><strong id="totalActivos">0</strong></div>
                        <div class="resumen-item"><span>Usuarios inactivos</span><strong id="totalInactivos">0</strong>
                        </div>
                    </div>

                    <div class="panel-superficie">
                        <div class="panel-filtros">
                            <input class="form-control" id="buscarRegistro" placeholder="Buscar por nombre o correo...">
                            <select class="form-select" id="filtroEstado">
                                <option value="">Todos los estados</option>
                                <option>Activo</option>
                                <option>Inactivo</option>
                            </select>
                            <select class="form-select" id="filtroRol">
                                <option value="">Todos los roles</option>
                                <option>Administrador</option>
                                <option>Docente</option>
                                <option>Estudiante</option>
                            </select>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover panel-tabla">
                                <thead>
                                    <tr>
                                        <th>Nombre</th>
                                        <th>Correo</th>
                                        <th>Rol</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaRegistros"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

            <?php elseif ($moduloActual === 'roles'): ?>
                <section class="panel-completo">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Gestión de roles</h2>
                            <p>Consulta los tipos de usuario y las funciones de cada rol.</p>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <article class="tarjeta-rol"><i class="bi bi-shield-fill-check icono-rol"></i>
                                <h4>Administrador</h4>
                                <p>Gestiona y supervisa el campus virtual.</p>
                                <ul>
                                    <li>Administrar usuarios y roles.</li>
                                    <li>Gestionar cursos y períodos.</li>
                                    <li>Publicar avisos y eventos.</li>
                                </ul>
                            </article>
                        </div>
                        <div class="col-md-4">
                            <article class="tarjeta-rol"><i class="bi bi-person-video3 icono-rol"></i>
                                <h4>Docente</h4>
                                <p>Administra las actividades de sus cursos.</p>
                                <ul>
                                    <li>Publicar materiales.</li>
                                    <li>Crear actividades.</li>
                                    <li>Revisar entregas y calificar.</li>
                                </ul>
                            </article>
                        </div>
                        <div class="col-md-4">
                            <article class="tarjeta-rol"><i class="bi bi-mortarboard-fill icono-rol"></i>
                                <h4>Estudiante</h4>
                                <p>Participa en los cursos matriculados.</p>
                                <ul>
                                    <li>Consultar materiales del curso.</li>
                                    <li>Enviar asignaciones y tareas.</li>
                                    <li>Revisar notas y retroalimentación.</li>
                                </ul>
                            </article>
                        </div>
                    </div>
                </section>

            <?php elseif ($moduloActual === 'cursos'): ?>
                <section class="panel-completo">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Administración de cursos</h2>
                            <p>Consulta y organiza el catálogo de cursos del sistema.</p>
                        </div>
                        <button class="btn btn-primary" onclick="abrirFormulario()"><i class="bi bi-plus-circle"></i> Nuevo
                            curso</button>
                    </div>
                    <div class="panel-superficie">
                        <div class="panel-filtros">
                            <input class="form-control" id="buscarRegistro" placeholder="Buscar por código o nombre...">
                            <select class="form-select" id="filtroEstado">
                                <option value="">Todos los estados</option>
                                <option>Activo</option>
                                <option>Inactivo</option>
                            </select>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover panel-tabla">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Curso</th>
                                        <th>Créditos</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaRegistros"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

            <?php elseif ($moduloActual === 'periodos'): ?>
                <section class="panel-completo">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Períodos académicos</h2>
                            <p>Administra los períodos lectivos y sus fechas.</p>
                        </div>
                        <button class="btn btn-primary" onclick="abrirFormulario()"><i class="bi bi-plus-circle"></i> Nuevo
                            período</button>
                    </div>
                    <div class="panel-superficie">
                        <div class="panel-filtros">
                            <input class="form-control" id="buscarRegistro" placeholder="Buscar período...">
                            <select class="form-select" id="filtroEstado">
                                <option value="">Todos los estados</option>
                                <option>Activo</option>
                                <option>Inactivo</option>
                            </select>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover panel-tabla">
                                <thead>
                                    <tr>
                                        <th>Período</th>
                                        <th>Inicio</th>
                                        <th>Fin</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaRegistros"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

            <?php elseif ($moduloActual === 'calendario'): ?>
                <section class="panel-completo">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Calendario académico</h2>
                            <p>Registra y consulta actividades y fechas del campus.</p>
                        </div>
                        <button class="btn btn-primary" onclick="abrirFormulario()"><i class="bi bi-calendar-plus"></i>
                            Nuevo evento</button>
                    </div>
                    <div class="panel-superficie">
                        <div class="panel-filtros"><input class="form-control" id="buscarRegistro"
                                placeholder="Buscar evento o curso..."></div>
                        <div class="table-responsive">
                            <table class="table table-hover panel-tabla">
                                <thead>
                                    <tr>
                                        <th>Evento</th>
                                        <th>Curso</th>
                                        <th>Fecha</th>
                                        <th>Lugar</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaRegistros"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

            <?php elseif ($moduloActual === 'notificaciones'): ?>
                <section class="panel-completo">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Notificaciones</h2>
                            <p>Consulta y registra avisos y recordatorios del sistema.</p>
                        </div>
                        <button class="btn btn-primary" onclick="abrirFormulario()"><i class="bi bi-bell-plus"></i> Nueva
                            notificación</button>
                    </div>
                    <div class="panel-superficie">
                        <div class="panel-filtros">
                            <input class="form-control" id="buscarRegistro" placeholder="Buscar notificación...">
                            <select class="form-select" id="filtroEstado">
                                <option value="">Todos los estados</option>
                                <option>Pendiente</option>
                                <option>Leída</option>
                            </select>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover panel-tabla">
                                <thead>
                                    <tr>
                                        <th>Título</th>
                                        <th>Destinatario</th>
                                        <th>Fecha</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaRegistros"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

            <?php elseif ($moduloActual === 'avisos'): ?>
                <section class="panel-completo">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Comunicación y avisos</h2>
                            <p>Publica y administra los avisos dirigidos a la comunidad.</p>
                        </div>
                        <button class="btn btn-primary" onclick="abrirFormulario()"><i class="bi bi-megaphone"></i> Publicar
                            aviso</button>
                    </div>
                    <div id="listaAvisos" class="panel-completo"></div>
                </section>

            <?php elseif ($moduloActual === 'perfil'): ?>
                <section class="panel-completo perfil-contenedor">
                    <div class="panel-cabecera">
                        <div>
                            <h2>Mi perfil</h2>
                            <p>Consulta la información de la cuenta administrativa en sesión.</p>
                        </div>
                    </div>
                    <div class="panel-superficie">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="perfil-avatar"><i class="bi bi-person-fill"></i></div>
                            <div>
                                <h4 class="mb-1"><?php echo htmlspecialchars($nombreAdministrador); ?></h4>
                                <span class="estado-etiqueta">Rol: Administrador</span>
                            </div>
                        </div>
                        <form id="formularioPerfil" class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nombre completo</label>
                                <input class="form-control" value="<?php echo htmlspecialchars($nombreAdministrador); ?>"
                                    required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Correo electrónico</label>
                                <input class="form-control" type="email"
                                    value="<?php echo htmlspecialchars($correoAdministrador); ?>" required>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Guardar
                                    cambios</button>
                            </div>
                        </form>
                    </div>
                </section>
            <?php endif; ?>

            <footer class="pie-pagina">Campus Virtual Universitario - 2026 | Panel Administrativo</footer>
        </main>
    </div>

    <div class="modal fade" id="modalRegistro" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="formularioRegistro">
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloModalRegistro">Registro</h5>
                    <button class="btn-close" data-bs-dismiss="modal" type="button"></button>
                </div>
                <div class="modal-body" id="camposModalRegistro"></div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancelar</button>
                    <button class="btn btn-primary" type="submit">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>const MODULO_ADMIN = <?php echo json_encode($moduloActual); ?>;</script>
    <script src="../public/js/general.js"></script>
    <script src="../public/js/administrador.js"></script>
</body>

</html>