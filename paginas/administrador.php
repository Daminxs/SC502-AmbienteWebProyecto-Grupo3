<?php

/* =========================================
   CAMPUS VIRTUAL - PANEL ADMINISTRATIVO
   ========================================= */

// Solo administradores pueden ingresar.
$rolRequerido = "administrador";

// Verificar sesión, estado y permisos.
require_once __DIR__ . "/../api/proteger.php";

// Obtener el nombre del administrador autenticado.
$nombreAdministrador = $_SESSION["nombre"] ?? "Administrador";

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

function enlaceModulo($modulo, $texto, $icono, $actual) {
    $clase = $modulo === $actual
        ? 'menu-link activo'
        : 'menu-link';

    echo '<a class="' . $clase . '" href="administrador.php?modulo=' . $modulo . '">';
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

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../css/administrador.css">

    <style>

        .panel-completo {
            display: grid;
            gap: 22px;
        }

        .panel-cabecera {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .panel-cabecera h2 {
            font-size: 1.45rem;
            margin: 0 0 5px;
            color: #17365d;
        }

        .panel-cabecera p {
            margin: 0;
            color: #718096;
        }

        .panel-superficie {
            background: #fff;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 3px 15px rgba(20,45,75,.07);
        }

        .panel-filtros {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .panel-filtros input,
        .panel-filtros select {
            max-width: 280px;
        }

        .panel-tabla {
            width: 100%;
            vertical-align: middle;
        }

        .panel-tabla thead th {
            background: #f3f6fa;
            color: #42536a;
            font-size: .83rem;
            white-space: nowrap;
        }

        .panel-tabla td {
            font-size: .9rem;
        }

        .estado-etiqueta {
            display: inline-block;
            padding: 5px 11px;
            border-radius: 20px;
            font-size: .78rem;
            font-weight: 600;
            background: #e5f5eb;
            color: #237447;
        }

        .estado-etiqueta.inactivo {
            background: #fff0e8;
            color: #a84b20;
        }

        .estado-etiqueta.pendiente {
            background: #fff5d9;
            color: #886400;
        }

        .acciones-tabla {
            display: flex;
            gap: 6px;
        }

        .acciones-tabla button {
            border: 0;
            border-radius: 7px;
            padding: 7px 9px;
            background: #edf2f8;
            color: #17365d;
        }

        .acciones-tabla button:hover {
            background: #dce7f4;
        }

        .nota-demo {
            font-size: .82rem;
            color: #6c7786;
            margin: 16px 0 0;
        }

        .nota-demo i {
            margin-right: 5px;
        }

        .resumen-modulo {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 15px;
        }

        .resumen-item {
            background: #fff;
            border-radius: 12px;
            padding: 17px;
            box-shadow: 0 3px 12px rgba(20,45,75,.06);
        }

        .resumen-item span {
            display: block;
            color: #718096;
            font-size: .85rem;
        }

        .resumen-item strong {
            display: block;
            color: #17365d;
            font-size: 1.65rem;
            margin-top: 4px;
        }

        .form-label {
            font-weight: 600;
            color: #34445a;
        }

        .perfil-contenedor {
            max-width: 760px;
        }

        .perfil-avatar {
            width: 76px;
            height: 76px;
            border-radius: 50%;
            background: #e8eef7;
            color: #17365d;
            display: grid;
            place-items: center;
            font-size: 2rem;
        }

        .tarjeta-rol {
            height: 100%;
            border: 1px solid #e7edf4;
            border-radius: 12px;
            padding: 20px;
            background: #fff;
        }

        .tarjeta-rol .icono-rol {
            font-size: 1.8rem;
            color: #17365d;
        }

        .tarjeta-rol h4 {
            font-size: 1.05rem;
            color: #17365d;
            margin: 12px 0 7px;
        }

        .tarjeta-rol p {
            font-size: .9rem;
            color: #687789;
        }

        .tarjeta-rol ul {
            padding-left: 20px;
            font-size: .86rem;
            color: #48576a;
        }

        .aviso-card {
            border-left: 4px solid #17365d;
            background: #fff;
            padding: 17px;
            border-radius: 9px;
            box-shadow: 0 2px 10px rgba(20,45,75,.06);
        }

        .aviso-card h4 {
            font-size: 1rem;
            color: #17365d;
        }

        .aviso-card p {
            margin-bottom: 8px;
            color: #59697b;
        }

        .calendario-ayuda {
            font-size: .85rem;
            color: #718096;
        }

        @media (max-width: 700px) {

            .panel-superficie {
                padding: 14px;
            }

            .panel-cabecera .btn {
                width: 100%;
            }

        }

    </style>

</head>

<body>

<div class="contenedor-administracion">

    <!-- =====================================
         MENÚ LATERAL
         ===================================== -->

    <aside class="barra-lateral">

        <div class="marca">

            <div class="marca-icono">
                <i class="bi bi-mortarboard-fill"></i>
            </div>

            <div>
                <h4>Campus Virtual</h4>
                <span>Panel administrativo</span>
            </div>

        </div>

        <div class="informacion-usuario">

            <div class="avatar">
                <i class="bi bi-person-fill"></i>
            </div>

            <div>
                <strong>
                    <?php echo htmlspecialchars($nombreAdministrador); ?>
                </strong>

                <span>Administrador</span>
            </div>

        </div>

        <nav class="menu">

            <span class="menu-titulo">GENERAL</span>

            <?php
                enlaceModulo(
                    'inicio',
                    'Inicio',
                    'bi-grid-1x2-fill',
                    $moduloActual
                );
            ?>

            <span class="menu-titulo">ADMINISTRACIÓN</span>

            <?php

                enlaceModulo(
                    'usuarios',
                    'Usuarios',
                    'bi-people-fill',
                    $moduloActual
                );

                enlaceModulo(
                    'roles',
                    'Roles',
                    'bi-shield-lock-fill',
                    $moduloActual
                );

                enlaceModulo(
                    'cursos',
                    'Cursos',
                    'bi-book-fill',
                    $moduloActual
                );

                enlaceModulo(
                    'periodos',
                    'Períodos académicos',
                    'bi-calendar-range',
                    $moduloActual
                );

            ?>

            <span class="menu-titulo">MÓDULOS GENERALES</span>

            <?php

                enlaceModulo(
                    'calendario',
                    'Calendario',
                    'bi-calendar3',
                    $moduloActual
                );

                enlaceModulo(
                    'notificaciones',
                    'Notificaciones',
                    'bi-bell-fill',
                    $moduloActual
                );

                enlaceModulo(
                    'avisos',
                    'Comunicación y avisos',
                    'bi-megaphone-fill',
                    $moduloActual
                );

                enlaceModulo(
                    'perfil',
                    'Mi perfil',
                    'bi-person-circle',
                    $moduloActual
                );

            ?>

        </nav>

        <div class="cerrar-sesion">

            <a href="../api/logout.php">
                <i class="bi bi-box-arrow-left"></i>
                Cerrar sesión
            </a>

        </div>

    </aside>

    <!-- =====================================
         CONTENIDO PRINCIPAL
         ===================================== -->

    <main class="contenido-principal">

        <header class="encabezado">

            <div>

                <h1>
                    <?php echo htmlspecialchars($tituloModulo); ?>
                </h1>

                <p>Campus Virtual Universitario</p>

            </div>

            <div class="encabezado-derecha">

                <span class="estado-administrador">
                    <i class="bi bi-circle-fill"></i>
                    Administrador
                </span>

                <div class="avatar-pequeno">
                    <i class="bi bi-person-fill"></i>
                </div>

            </div>

        </header>

        <!-- =====================================
             PANEL PRINCIPAL
             ===================================== -->

        <?php if ($moduloActual === 'inicio'): ?>

            <section class="bienvenida">

                <div>

                    <span class="etiqueta-bienvenida">
                        PANEL DE CONTROL
                    </span>

                    <h2>Bienvenido al sistema administrativo</h2>

                    <p>
                        Desde este espacio puedes administrar los usuarios,
                        roles, cursos y diferentes actividades del campus universitario.
                    </p>

                </div>

                <div class="icono-bienvenida">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>

            </section>

            <section class="estadisticas">

                <article class="tarjeta-estadistica">

                    <div class="estadistica-icono azul">
                        <i class="bi bi-people-fill"></i>
                    </div>

                    <div>
                        <span>Usuarios</span>
                        <h3>Gestión</h3>
                        <p>Administrar usuarios</p>
                    </div>

                </article>

                <article class="tarjeta-estadistica">

                    <div class="estadistica-icono verde">
                        <i class="bi bi-book-fill"></i>
                    </div>

                    <div>
                        <span>Cursos</span>
                        <h3>Gestión</h3>
                        <p>Administrar cursos</p>
                    </div>

                </article>

                <article class="tarjeta-estadistica">

                    <div class="estadistica-icono naranja">
                        <i class="bi bi-calendar-range"></i>
                    </div>

                    <div>
                        <span>Períodos</span>
                        <h3>Gestión</h3>
                        <p>Administrar períodos</p>
                    </div>

                </article>

                <article class="tarjeta-estadistica">

                    <div class="estadistica-icono morado">
                        <i class="bi bi-bell-fill"></i>
                    </div>

                    <div>
                        <span>Notificaciones</span>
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

                        [
                            'usuarios',
                            'Usuarios',
                            'bi-people-fill',
                            'Administración de estudiantes, docentes y usuarios.'
                        ],

                        [
                            'roles',
                            'Roles',
                            'bi-shield-lock-fill',
                            'Consulta de roles y funciones del sistema.'
                        ],

                        [
                            'cursos',
                            'Cursos',
                            'bi-book-fill',
                            'Administración de los cursos universitarios.'
                        ],

                        [
                            'periodos',
                            'Períodos académicos',
                            'bi-calendar-range',
                            'Control de períodos y fechas académicas.'
                        ],

                        [
                            'calendario',
                            'Calendario',
                            'bi-calendar3',
                            'Consulta de eventos académicos.'
                        ],

                        [
                            'notificaciones',
                            'Notificaciones',
                            'bi-bell-fill',
                            'Consulta y registro de notificaciones.'
                        ],

                        [
                            'avisos',
                            'Avisos y comunicación',
                            'bi-megaphone-fill',
                            'Publicación de avisos institucionales.'
                        ],

                        [
                            'perfil',
                            'Mi perfil',
                            'bi-person-circle',
                            'Consulta y actualización de información personal.'
                        ]

                    ];

                    foreach ($tarjetas as $t) {

                        echo '<a href="administrador.php?modulo='.$t[0].'" class="tarjeta-modulo">';

                        echo '<i class="bi '.$t[2].'"></i>';

                        echo '<h4>'.$t[1].'</h4>';

                        echo '<p>'.$t[3].'</p>';

                        echo '<span>Ingresar <i class="bi bi-arrow-right"></i></span>';

                        echo '</a>';

                    }

                    ?>

                </div>

            </section>

        <!-- =====================================
             GESTIÓN DE USUARIOS
             ===================================== -->

        <?php elseif ($moduloActual === 'usuarios'): ?>

            <section class="panel-completo">

                <div class="panel-cabecera">

                    <div>
                        <h2>Gestión de usuarios</h2>
                        <p>Registra, consulta y administra las cuentas del campus.</p>
                    </div>

                    <button class="btn btn-primary"
                            onclick="abrirFormulario('usuarios')">

                        <i class="bi bi-plus-circle"></i>
                        Registrar usuario

                    </button>

                </div>

                <div class="resumen-modulo">

                    <div class="resumen-item">
                        <span>Total de usuarios</span>
                        <strong id="totalRegistros">4</strong>
                    </div>

                    <div class="resumen-item">
                        <span>Usuarios activos</span>
                        <strong id="totalActivos">3</strong>
                    </div>

                    <div class="resumen-item">
                        <span>Usuarios inactivos</span>
                        <strong id="totalInactivos">1</strong>
                    </div>

                </div>

                <div class="panel-superficie">

                    <div class="panel-filtros">

                        <input class="form-control"
                               id="buscarRegistro"
                               placeholder="Buscar por nombre o correo...">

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

                    <p class="nota-demo">

                        <i class="bi bi-info-circle"></i>

                        Datos de demostración. La conexión y el guardado
                        definitivo serán integrados con el backend.

                    </p>

                </div>

            </section>

        <!-- =====================================
             GESTIÓN DE ROLES
             ===================================== -->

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

                        <article class="tarjeta-rol">

                            <i class="bi bi-shield-fill-check icono-rol"></i>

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

                        <article class="tarjeta-rol">

                            <i class="bi bi-person-video3 icono-rol"></i>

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

                        <article class="tarjeta-rol">

                            <i class="bi bi-mortarboard-fill icono-rol"></i>

                            <h4>Estudiante</h4>

                            <p>Participa en los cursos matriculados.</p>

                            <ul>
                                <li>Consultar materiales.</li>
                                <li>Entregar actividades.</li>
                                <li>Consultar notas y avisos.</li>
                            </ul>

                        </article>

                    </div>

                </div>

                <div class="panel-superficie">

                    <strong>Importante:</strong>

                    Los roles existentes en la base de datos son Administrador,
                    Docente y Estudiante. La aplicación de permisos reales corresponde
                    al sistema de autenticación y autorización del backend.

                </div>

            </section>

        <!-- =====================================
             ADMINISTRACIÓN DE CURSOS
             ===================================== -->

        <?php elseif ($moduloActual === 'cursos'): ?>

            <section class="panel-completo">

                <div class="panel-cabecera">

                    <div>
                        <h2>Administración de cursos</h2>
                        <p>Registra y administra los cursos disponibles.</p>
                    </div>

                    <button class="btn btn-primary"
                            onclick="abrirFormulario('cursos')">

                        <i class="bi bi-plus-circle"></i>
                        Registrar curso

                    </button>

                </div>

                <div class="resumen-modulo">

                    <div class="resumen-item">
                        <span>Total de cursos</span>
                        <strong id="totalRegistros">4</strong>
                    </div>

                    <div class="resumen-item">
                        <span>Cursos activos</span>
                        <strong id="totalActivos">3</strong>
                    </div>

                    <div class="resumen-item">
                        <span>Cursos inactivos</span>
                        <strong id="totalInactivos">1</strong>
                    </div>

                </div>

                <div class="panel-superficie">

                    <div class="panel-filtros">

                        <input class="form-control"
                               id="buscarRegistro"
                               placeholder="Buscar por código o nombre...">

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
                                    <th>Nombre</th>
                                    <th>Descripción</th>
                                    <th>Créditos</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>

                            </thead>

                            <tbody id="tablaRegistros"></tbody>

                        </table>

                    </div>

                    <p class="nota-demo">

                        <i class="bi bi-info-circle"></i>

                        Datos de demostración. No se guardan todavía en MySQL.

                    </p>

                </div>

            </section>

        <!-- =====================================
             PERÍODOS ACADÉMICOS
             ===================================== -->

        <?php elseif ($moduloActual === 'periodos'): ?>

            <section class="panel-completo">

                <div class="panel-cabecera">

                    <div>
                        <h2>Períodos académicos</h2>
                        <p>Organiza los períodos lectivos y sus fechas.</p>
                    </div>

                    <button class="btn btn-primary"
                            onclick="abrirFormulario('periodos')">

                        <i class="bi bi-plus-circle"></i>
                        Registrar período

                    </button>

                </div>

                <div class="resumen-modulo">

                    <div class="resumen-item">
                        <span>Total de períodos</span>
                        <strong id="totalRegistros">3</strong>
                    </div>

                    <div class="resumen-item">
                        <span>Períodos activos</span>
                        <strong id="totalActivos">1</strong>
                    </div>

                    <div class="resumen-item">
                        <span>Períodos inactivos</span>
                        <strong id="totalInactivos">2</strong>
                    </div>

                </div>

                <div class="panel-superficie">

                    <div class="panel-filtros">

                        <input class="form-control"
                               id="buscarRegistro"
                               placeholder="Buscar período...">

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
                                    <th>Nombre</th>
                                    <th>Fecha de inicio</th>
                                    <th>Fecha de finalización</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>

                            </thead>

                            <tbody id="tablaRegistros"></tbody>

                        </table>

                    </div>

                    <p class="nota-demo">

                        <i class="bi bi-info-circle"></i>

                        Verifica que la fecha final sea igual o posterior
                        a la fecha inicial.

                    </p>

                </div>

            </section>

        <!-- =====================================
             CALENDARIO ACADÉMICO
             ===================================== -->

        <?php elseif ($moduloActual === 'calendario'): ?>

            <section class="panel-completo">

                <div class="panel-cabecera">

                    <div>
                        <h2>Calendario académico</h2>
                        <p>Registra y consulta eventos importantes del campus.</p>
                    </div>

                    <button class="btn btn-primary"
                            onclick="abrirFormulario('calendario')">

                        <i class="bi bi-plus-circle"></i>
                        Registrar evento

                    </button>

                </div>

                <div class="panel-superficie">

                    <div class="panel-filtros">

                        <input class="form-control"
                               id="buscarRegistro"
                               placeholder="Buscar evento...">

                    </div>

                    <div class="table-responsive">

                        <table class="table table-hover panel-tabla">

                            <thead>

                                <tr>
                                    <th>Evento</th>
                                    <th>Descripción</th>
                                    <th>Fecha de inicio</th>
                                    <th>Fecha de finalización</th>
                                    <th>Lugar</th>
                                    <th>Acciones</th>
                                </tr>

                            </thead>

                            <tbody id="tablaRegistros"></tbody>

                        </table>

                    </div>

                    <p class="nota-demo">

                        <i class="bi bi-info-circle"></i>

                        Los eventos son de demostración y aún no se almacenan
                        en la base de datos.

                    </p>

                </div>

            </section>

        <!-- =====================================
             NOTIFICACIONES
             ===================================== -->

        <?php elseif ($moduloActual === 'notificaciones'): ?>

            <section class="panel-completo">

                <div class="panel-cabecera">

                    <div>
                        <h2>Notificaciones</h2>
                        <p>Consulta y registra mensajes informativos para usuarios.</p>
                    </div>

                    <button class="btn btn-primary"
                            onclick="abrirFormulario('notificaciones')">

                        <i class="bi bi-plus-circle"></i>
                        Crear notificación

                    </button>

                </div>

                <div class="panel-superficie">

                    <div class="panel-filtros">

                        <input class="form-control"
                               id="buscarRegistro"
                               placeholder="Buscar notificación...">

                        <select class="form-select" id="filtroEstado">
                            <option value="">Todas</option>
                            <option>Leída</option>
                            <option>Pendiente</option>
                        </select>

                    </div>

                    <div class="table-responsive">

                        <table class="table table-hover panel-tabla">

                            <thead>

                                <tr>
                                    <th>Destinatario</th>
                                    <th>Título</th>
                                    <th>Mensaje</th>
                                    <th>Fecha</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>

                            </thead>

                            <tbody id="tablaRegistros"></tbody>

                        </table>

                    </div>

                    <p class="nota-demo">

                        <i class="bi bi-info-circle"></i>

                        Datos de demostración. El envío real de notificaciones
                        se integrará con el backend.

                    </p>

                </div>

            </section>

        <!-- =====================================
             COMUNICACIÓN Y AVISOS
             ===================================== -->

        <?php elseif ($moduloActual === 'avisos'): ?>

            <section class="panel-completo">

                <div class="panel-cabecera">

                    <div>
                        <h2>Comunicación y avisos</h2>
                        <p>Publica información y comunicados para la comunidad universitaria.</p>
                    </div>

                    <button class="btn btn-primary"
                            onclick="abrirFormulario('avisos')">

                        <i class="bi bi-plus-circle"></i>
                        Publicar aviso

                    </button>

                </div>

                <div class="panel-superficie">

                    <div class="panel-filtros">

                        <input class="form-control"
                               id="buscarRegistro"
                               placeholder="Buscar aviso...">

                        <select class="form-select" id="filtroEstado">
                            <option value="">Todos los estados</option>
                            <option>Activo</option>
                            <option>Inactivo</option>
                        </select>

                    </div>

                    <div id="listaAvisos" class="d-grid gap-3"></div>

                    <p class="nota-demo">

                        <i class="bi bi-info-circle"></i>

                        Los avisos son de demostración. La publicación definitiva
                        se conectará con la tabla AVISOS.

                    </p>

                </div>

            </section>

        <!-- =====================================
             PERFIL DEL ADMINISTRADOR
             ===================================== -->

        <?php elseif ($moduloActual === 'perfil'): ?>

            <section class="panel-completo perfil-contenedor">

                <div class="panel-cabecera">

                    <div>
                        <h2>Mi perfil</h2>
                        <p>Consulta y actualiza la información del administrador.</p>
                    </div>

                </div>

                <div class="panel-superficie">

                    <div class="d-flex align-items-center gap-3 mb-4">

                        <div class="perfil-avatar">
                            <i class="bi bi-person-fill"></i>
                        </div>

                        <div>
                            <h4 class="mb-1">Administrador</h4>
                            <span class="text-secondary">
                                Administrador del sistema
                            </span>
                        </div>

                    </div>

                    <form id="formularioPerfil">

                        <div class="mb-3">

                            <label class="form-label" for="perfilNombre">
                                Nombre
                            </label>

                            <input class="form-control"
                                   id="perfilNombre"
                                   value="Administrador"
                                   required>

                        </div>

                        <div class="mb-3">

                            <label class="form-label" for="perfilApellidos">
                                Apellidos
                            </label>

                            <input class="form-control"
                                   id="perfilApellidos"
                                   value="Campus Virtual"
                                   required>

                        </div>

                        <div class="mb-3">

                            <label class="form-label" for="perfilCorreo">
                                Correo electrónico
                            </label>

                            <input class="form-control"
                                   type="email"
                                   id="perfilCorreo"
                                   value="admin@campus.com"
                                   required>

                        </div>

                        <button class="btn btn-primary" type="submit">

                            <i class="bi bi-save"></i>
                            Guardar cambios

                        </button>

                    </form>

                    <p class="nota-demo">

                        <i class="bi bi-info-circle"></i>

                        La información del perfil es demostrativa y no modifica
                        todavía la cuenta almacenada en MySQL.

                    </p>

                </div>

            </section>

        <?php endif; ?>

        <footer class="pie-pagina">
            Campus Virtual Universitario - 2026
        </footer>

    </main>

</div>

<!-- =====================================
     VENTANA MODAL
     ===================================== -->

<div class="modal fade"
     id="modalRegistro"
     tabindex="-1"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-lg">

        <div class="modal-content">

            <form id="formularioRegistro">

                <div class="modal-header">

                    <h5 class="modal-title" id="tituloModal">
                        Registrar
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body" id="camposFormulario"></div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                        Cancelar

                    </button>

                    <button type="submit" class="btn btn-primary">
                        Guardar
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

<script>

/* =========================================
   CONFIGURACIÓN DEL MÓDULO
   ========================================= */

const moduloActual = <?php echo json_encode($moduloActual); ?>;

/* =========================================
   DATOS TEMPORALES DE DEMOSTRACIÓN
   ========================================= */

const datos = {

    usuarios: [

        {
            nombre: 'María Rodríguez',
            correo: 'maria@campus.com',
            rol: 'Estudiante',
            estado: 'Activo'
        },

        {
            nombre: 'Juan Pérez',
            correo: 'juan@campus.com',
            rol: 'Docente',
            estado: 'Activo'
        },

        {
            nombre: 'Laura Gómez',
            correo: 'laura@campus.com',
            rol: 'Estudiante',
            estado: 'Inactivo'
        },

        {
            nombre: 'Carlos Méndez',
            correo: 'carlos@campus.com',
            rol: 'Administrador',
            estado: 'Activo'
        }

    ],

    cursos: [

        {
            codigo: 'SC-101',
            nombre: 'Introducción a la programación',
            descripcion: 'Fundamentos de programación.',
            creditos: 3,
            estado: 'Activo'
        },

        {
            codigo: 'SC-202',
            nombre: 'Programación Cliente Servidor',
            descripcion: 'Desarrollo de aplicaciones cliente servidor.',
            creditos: 4,
            estado: 'Activo'
        },

        {
            codigo: 'SC-301',
            nombre: 'Bases de datos',
            descripcion: 'Diseño y administración de bases de datos.',
            creditos: 4,
            estado: 'Activo'
        },

        {
            codigo: 'SC-401',
            nombre: 'Redes de computadoras',
            descripcion: 'Conceptos básicos de redes y conectividad.',
            creditos: 3,
            estado: 'Inactivo'
        }

    ],

    periodos: [

        {
            nombre: 'I Cuatrimestre 2026',
            fecha_inicio: '2026-01-05',
            fecha_fin: '2026-04-25',
            estado: 'Inactivo'
        },

        {
            nombre: 'II Cuatrimestre 2026',
            fecha_inicio: '2026-05-04',
            fecha_fin: '2026-08-22',
            estado: 'Activo'
        },

        {
            nombre: 'III Cuatrimestre 2026',
            fecha_inicio: '2026-08-31',
            fecha_fin: '2026-12-19',
            estado: 'Inactivo'
        }

    ],

    calendario: [

        {
            titulo: 'Inicio de lecciones',
            descripcion: 'Inicio del período lectivo.',
            fecha_inicio: '2026-08-31',
            fecha_fin: '2026-08-31',
            lugar: 'Campus universitario'
        },

        {
            titulo: 'Semana de evaluaciones',
            descripcion: 'Evaluaciones del período académico.',
            fecha_inicio: '2026-11-16',
            fecha_fin: '2026-11-21',
            lugar: 'Aulas universitarias'
        },

        {
            titulo: 'Cierre de cuatrimestre',
            descripcion: 'Finalización de actividades académicas.',
            fecha_inicio: '2026-12-19',
            fecha_fin: '2026-12-19',
            lugar: 'Campus universitario'
        }

    ],

    notificaciones: [

        {
            destinatario: 'Todos los usuarios',
            titulo: 'Bienvenida al campus',
            mensaje: 'Ya se encuentra disponible el campus virtual.',
            fecha: '2026-08-31',
            estado: 'Leída'
        },

        {
            destinatario: 'Estudiantes',
            titulo: 'Recordatorio académico',
            mensaje: 'Revisar las fechas de las próximas evaluaciones.',
            fecha: '2026-09-10',
            estado: 'Pendiente'
        }

    ],

    avisos: [

        {
            titulo: 'Mantenimiento del campus',
            contenido: 'Se informa que se realizarán labores de mantenimiento de la plataforma.',
            fecha: '2026-09-15',
            estado: 'Activo'
        },

        {
            titulo: 'Información académica',
            contenido: 'Consultar el calendario para conocer las fechas importantes del período.',
            fecha: '2026-09-18',
            estado: 'Activo'
        }

    ]

};

/* =========================================
   CONFIGURACIÓN DE FORMULARIOS
   ========================================= */

const configuracion = {

    usuarios: {

        campos: [
            ['nombre', 'Nombre completo', 'text', true],
            ['correo', 'Correo electrónico', 'email', true],
            [
                'rol',
                'Rol',
                'select',
                true,
                ['Administrador', 'Docente', 'Estudiante']
            ]
        ],

        columnas: ['nombre', 'correo', 'rol', 'estado'],

        buscar: ['nombre', 'correo']

    },

    cursos: {

        campos: [
            ['codigo', 'Código del curso', 'text', true],
            ['nombre', 'Nombre del curso', 'text', true],
            ['descripcion', 'Descripción', 'textarea', true],
            ['creditos', 'Créditos', 'number', true]
        ],

        columnas: [
            'codigo',
            'nombre',
            'descripcion',
            'creditos',
            'estado'
        ],

        buscar: ['codigo', 'nombre']

    },

    periodos: {

        campos: [
            ['nombre', 'Nombre del período', 'text', true],
            ['fecha_inicio', 'Fecha de inicio', 'date', true],
            ['fecha_fin', 'Fecha de finalización', 'date', true]
        ],

        columnas: [
            'nombre',
            'fecha_inicio',
            'fecha_fin',
            'estado'
        ],

        buscar: ['nombre']

    },

    calendario: {

        campos: [
            ['titulo', 'Nombre del evento', 'text', true],
            ['descripcion', 'Descripción', 'textarea', true],
            ['fecha_inicio', 'Fecha de inicio', 'date', true],
            ['fecha_fin', 'Fecha de finalización', 'date', true],
            ['lugar', 'Lugar', 'text', true]
        ],

        columnas: [
            'titulo',
            'descripcion',
            'fecha_inicio',
            'fecha_fin',
            'lugar'
        ],

        buscar: ['titulo', 'descripcion', 'lugar']

    },

    notificaciones: {

        campos: [

            [
                'destinatario',
                'Destinatario',
                'select',
                true,
                [
                    'Todos los usuarios',
                    'Estudiantes',
                    'Docentes',
                    'Administradores'
                ]
            ],

            ['titulo', 'Título', 'text', true],
            ['mensaje', 'Mensaje', 'textarea', true],
            ['fecha', 'Fecha', 'date', true]

        ],

        columnas: [
            'destinatario',
            'titulo',
            'mensaje',
            'fecha',
            'estado'
        ],

        buscar: ['destinatario', 'titulo', 'mensaje']

    },

    avisos: {

        campos: [
            ['titulo', 'Título del aviso', 'text', true],
            ['contenido', 'Contenido', 'textarea', true],
            ['fecha', 'Fecha de publicación', 'date', true]
        ],

        columnas: ['titulo', 'contenido', 'fecha', 'estado'],

        buscar: ['titulo', 'contenido']

    }

};

let indiceEdicion = null;

const modalRegistro = document.getElementById('modalRegistro');

const formularioRegistro = document.getElementById('formularioRegistro');

/* =========================================
   ESCAPAR CONTENIDO HTML
   ========================================= */

function escapar(valor) {

    return String(valor ?? '').replace(/[&<>"']/g, caracter => ({

        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'

    })[caracter]);

}

/* =========================================
   ETIQUETAS DE ESTADO
   ========================================= */

function etiquetaEstado(estado) {

    let clase = estado === 'Activo' || estado === 'Leída'
        ? ''
        : estado === 'Pendiente'
            ? 'pendiente'
            : 'inactivo';

    return `<span class="estado-etiqueta ${clase}">${escapar(estado)}</span>`;

}

/* =========================================
   MOSTRAR REGISTROS EN TABLAS
   ========================================= */

function pintarTabla() {

    const cuerpo = document.getElementById('tablaRegistros');

    if (!cuerpo || !configuracion[moduloActual]) {
        return;
    }

    const config = configuracion[moduloActual];

    const texto = (
        document.getElementById('buscarRegistro')?.value || ''
    ).toLowerCase();

    const estado =
        document.getElementById('filtroEstado')?.value || '';

    const rol =
        document.getElementById('filtroRol')?.value || '';

    const filas = datos[moduloActual].filter(registro => {

        const coincideTexto = config.buscar.some(campo =>

            String(registro[campo] || '')
                .toLowerCase()
                .includes(texto)

        );

        const coincideEstado =
            !estado || registro.estado === estado;

        const coincideRol =
            !rol || registro.rol === rol;

        return coincideTexto &&
               coincideEstado &&
               coincideRol;

    });

    cuerpo.innerHTML = '';

    filas.forEach(registro => {

        const indiceReal =
            datos[moduloActual].indexOf(registro);

        let celdas = config.columnas.map(campo => {

            if (campo === 'estado') {

                return `<td>${etiquetaEstado(registro.estado)}</td>`;

            }

            return `<td>${escapar(registro[campo])}</td>`;

        }).join('');

        const botonEstado = registro.estado ? `

            <button type="button"
                    title="${registro.estado === 'Activo'
                        ? 'Desactivar'
                        : 'Activar'}"
                    onclick="cambiarEstadoRegistro(${indiceReal})">

                <i class="bi ${
                    registro.estado === 'Activo' ||
                    registro.estado === 'Leída'
                        ? 'bi-pause-circle'
                        : 'bi-play-circle'
                }"></i>

            </button>

        ` : '';

        const fila = document.createElement('tr');

        fila.innerHTML = celdas + `

            <td>

                <div class="acciones-tabla">

                    <button type="button"
                            title="Editar"
                            onclick="editarRegistro(${indiceReal})">

                        <i class="bi bi-pencil-square"></i>

                    </button>

                    ${botonEstado}

                    <button type="button"
                            title="Eliminar de la demostración"
                            onclick="eliminarRegistro(${indiceReal})">

                        <i class="bi bi-trash"></i>

                    </button>

                </div>

            </td>

        `;

        cuerpo.appendChild(fila);

    });

    const total = datos[moduloActual].length;

    const activos = datos[moduloActual].filter(registro =>

        registro.estado === 'Activo' ||
        registro.estado === 'Leída'

    ).length;

    const totalRegistros =
        document.getElementById('totalRegistros');

    const totalActivos =
        document.getElementById('totalActivos');

    const totalInactivos =
        document.getElementById('totalInactivos');

    if (totalRegistros) {
        totalRegistros.textContent = total;
    }

    if (totalActivos) {
        totalActivos.textContent = activos;
    }

    if (totalInactivos) {
        totalInactivos.textContent = total - activos;
    }

}

/* =========================================
   MOSTRAR AVISOS
   ========================================= */

function pintarAvisos() {

    const lista = document.getElementById('listaAvisos');

    if (!lista) {
        return;
    }

    const texto = (
        document.getElementById('buscarRegistro')?.value || ''
    ).toLowerCase();

    const estado =
        document.getElementById('filtroEstado')?.value || '';

    const avisos = datos.avisos.filter(aviso =>

        (
            aviso.titulo.toLowerCase().includes(texto) ||
            aviso.contenido.toLowerCase().includes(texto)
        ) &&

        (!estado || aviso.estado === estado)

    );

    lista.innerHTML = '';

    avisos.forEach(aviso => {

        const indice = datos.avisos.indexOf(aviso);

        const tarjeta = document.createElement('article');

        tarjeta.className = 'aviso-card';

        tarjeta.innerHTML = `

            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">

                <div>

                    <h4>${escapar(aviso.titulo)}</h4>

                    <p>${escapar(aviso.contenido)}</p>

                    <small class="text-secondary">

                        ${escapar(aviso.fecha)} ·
                        ${etiquetaEstado(aviso.estado)}

                    </small>

                </div>

                <div class="acciones-tabla">

                    <button type="button"
                            title="Editar"
                            onclick="editarRegistro(${indice})">

                        <i class="bi bi-pencil-square"></i>

                    </button>

                    <button type="button"
                            title="Activar o desactivar"
                            onclick="cambiarEstadoRegistro(${indice})">

                        <i class="bi bi-toggle-on"></i>

                    </button>

                    <button type="button"
                            title="Eliminar"
                            onclick="eliminarRegistro(${indice})">

                        <i class="bi bi-trash"></i>

                    </button>

                </div>

            </div>

        `;

        lista.appendChild(tarjeta);

    });

}

/* =========================================
   ABRIR FORMULARIO
   ========================================= */

function abrirFormulario(modulo) {

    indiceEdicion = null;

    formularioRegistro.reset();

    document.getElementById('tituloModal').textContent =
        'Registrar ' + nombreModulo(modulo);

    construirCampos(modulo, {});

    bootstrap.Modal
        .getOrCreateInstance(modalRegistro)
        .show();

}

/* =========================================
   NOMBRE DEL MÓDULO
   ========================================= */

function nombreModulo(modulo) {

    const nombres = {

        usuarios: 'usuario',
        cursos: 'curso',
        periodos: 'período',
        calendario: 'evento',
        notificaciones: 'notificación',
        avisos: 'aviso'

    };

    return nombres[modulo] || 'registro';

}

/* =========================================
   CONSTRUIR CAMPOS DEL FORMULARIO
   ========================================= */

function construirCampos(modulo, registro) {

    const contenedor =
        document.getElementById('camposFormulario');

    contenedor.innerHTML = '';

    configuracion[modulo].campos.forEach(campo => {

        const [
            nombre,
            etiqueta,
            tipo,
            requerido,
            opciones
        ] = campo;

        const div = document.createElement('div');

        div.className = 'mb-3';

        const label = document.createElement('label');

        label.className = 'form-label';

        label.htmlFor = 'campo_' + nombre;

        label.textContent = etiqueta;

        div.appendChild(label);

        let control;

        if (tipo === 'select') {

            control = document.createElement('select');

            control.className = 'form-select';

            (opciones || []).forEach(opcion => {

                const option = document.createElement('option');

                option.value = opcion;

                option.textContent = opcion;

                control.appendChild(option);

            });

        } else if (tipo === 'textarea') {

            control = document.createElement('textarea');

            control.rows = 3;

            control.className = 'form-control';

        } else {

            control = document.createElement('input');

            control.type = tipo;

            control.className = 'form-control';

            if (tipo === 'number') {

                control.min = '1';

            }

        }

        control.id = 'campo_' + nombre;

        control.name = nombre;

        control.required = requerido;

        control.value = registro[nombre] ?? '';

        div.appendChild(control);

        contenedor.appendChild(div);

    });

}

/* =========================================
   EDITAR REGISTROS
   ========================================= */

function editarRegistro(indice) {

    indiceEdicion = indice;

    const registro = datos[moduloActual][indice];

    document.getElementById('tituloModal').textContent =
        'Editar ' + nombreModulo(moduloActual);

    construirCampos(moduloActual, registro);

    bootstrap.Modal
        .getOrCreateInstance(modalRegistro)
        .show();

}

/* =========================================
   GUARDAR REGISTROS
   ========================================= */

formularioRegistro.addEventListener('submit', evento => {

    evento.preventDefault();

    const config = configuracion[moduloActual];

    const nuevo = {};

    config.campos.forEach(campo => {

        const nombre = campo[0];

        nuevo[nombre] = document
            .getElementById('campo_' + nombre)
            .value
            .trim();

    });

    // Validación de cursos.

    if (moduloActual === 'cursos') {

        nuevo.creditos = Number(nuevo.creditos);

        if (
            !Number.isInteger(nuevo.creditos) ||
            nuevo.creditos <= 0
        ) {

            alert('Los créditos deben ser un número entero mayor que cero.');

            return;

        }

        const repetido = datos.cursos.some((curso, i) =>

            curso.codigo.toLowerCase() ===
                nuevo.codigo.toLowerCase() &&

            i !== indiceEdicion

        );

        if (repetido) {

            alert('Ya existe un curso con ese código.');

            return;

        }

    }

    // Validación de fechas.

    if (
        moduloActual === 'periodos' ||
        moduloActual === 'calendario'
    ) {

        if (nuevo.fecha_fin < nuevo.fecha_inicio) {

            alert('La fecha de finalización no puede ser anterior a la fecha de inicio.');

            return;

        }

    }

    // Validación de usuarios.

    if (moduloActual === 'usuarios') {

        const repetido = datos.usuarios.some((usuario, i) =>

            usuario.correo.toLowerCase() ===
                nuevo.correo.toLowerCase() &&

            i !== indiceEdicion

        );

        if (repetido) {

            alert('Ya existe un usuario con ese correo.');

            return;

        }

    }

    // Estado inicial de los registros.

    if (
        moduloActual === 'usuarios' ||
        moduloActual === 'cursos' ||
        moduloActual === 'periodos' ||
        moduloActual === 'avisos'
    ) {

        nuevo.estado = indiceEdicion === null

            ? 'Activo'

            : (
                datos[moduloActual][indiceEdicion].estado ||
                'Activo'
            );

    }

    // Estado inicial de las notificaciones.

    if (moduloActual === 'notificaciones') {

        nuevo.estado = indiceEdicion === null

            ? 'Pendiente'

            : (
                datos.notificaciones[indiceEdicion].estado ||
                'Pendiente'
            );

    }

    // Registrar o actualizar.

    if (indiceEdicion === null) {

        datos[moduloActual].push(nuevo);

    } else {

        datos[moduloActual][indiceEdicion] = nuevo;

    }

    bootstrap.Modal
        .getOrCreateInstance(modalRegistro)
        .hide();

    pintarTabla();

    pintarAvisos();

    alert('Registro actualizado en la demostración.');

});

/* =========================================
   CAMBIAR ESTADO
   ========================================= */

function cambiarEstadoRegistro(indice) {

    const registro = datos[moduloActual][indice];

    if (moduloActual === 'notificaciones') {

        registro.estado = registro.estado === 'Leída'

            ? 'Pendiente'

            : 'Leída';

    } else {

        registro.estado = registro.estado === 'Activo'

            ? 'Inactivo'

            : 'Activo';

    }

    pintarTabla();

    pintarAvisos();

}

/* =========================================
   ELIMINAR REGISTROS
   ========================================= */

function eliminarRegistro(indice) {

    if (!confirm('¿Deseas eliminar este registro de la demostración?')) {

        return;

    }

    datos[moduloActual].splice(indice, 1);

    pintarTabla();

    pintarAvisos();

}

/* =========================================
   BUSCADORES Y FILTROS
   ========================================= */

if (document.getElementById('buscarRegistro')) {

    document
        .getElementById('buscarRegistro')
        .addEventListener('input', () => {

            pintarTabla();

            pintarAvisos();

        });

}

if (document.getElementById('filtroEstado')) {

    document
        .getElementById('filtroEstado')
        .addEventListener('change', () => {

            pintarTabla();

            pintarAvisos();

        });

}

/* =========================================
   CARGAR REGISTROS DEL MÓDULO
   ========================================= */

if (
    moduloActual === 'usuarios' ||
    moduloActual === 'cursos' ||
    moduloActual === 'periodos' ||
    moduloActual === 'calendario' ||
    moduloActual === 'notificaciones'
) {

    pintarTabla();

}

if (moduloActual === 'avisos') {

    pintarAvisos();

}

/* =========================================
   FORMULARIO DE PERFIL
   ========================================= */

const formularioPerfil =
    document.getElementById('formularioPerfil');

if (formularioPerfil) {

    formularioPerfil.addEventListener('submit', evento => {

        evento.preventDefault();

        alert('Los datos del perfil se actualizaron en esta demostración.');

    });

}

</script>

</body>
</html>