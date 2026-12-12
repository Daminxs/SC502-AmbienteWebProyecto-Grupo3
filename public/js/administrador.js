const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');

if (menuToggle && sidebar) {
    menuToggle.addEventListener('click', (e) => {
        e.stopPropagation();
        sidebar.classList.toggle('open');
    });
}

document.addEventListener('click', (event) => {
    if (
        window.innerWidth <= 768 &&
        sidebar &&
        menuToggle &&
        !sidebar.contains(event.target) &&
        !menuToggle.contains(event.target)
    ) {
        sidebar.classList.remove('open');
    }
});

const EstadoAdmin = {
    modulo: typeof MODULO_ADMIN !== 'undefined' ? MODULO_ADMIN : 'inicio',
    roles: [],
    usuarios: [],
    cursos: [],
    periodos: [],
    eventos: [],
    grupos: [],
    notificaciones: [],
    usuariosNotif: [],
    mensajes: [],
    editandoId: null,
    modalInstance: null
};

function escAdmin(texto) {
    if (typeof GeneralCampus !== 'undefined') {
        return GeneralCampus.escaparHTML(texto);
    }
    return String(texto ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[c]));
}

function fmtFechaAdmin(fechaStr, incluirHora = false) {
    if (!fechaStr) return 'Sin fecha';
    if (typeof GeneralCampus !== 'undefined') {
        return GeneralCampus.formatearFecha(fechaStr, incluirHora);
    }
    return String(fechaStr);
}

function mostrarAvisoAdmin(mensaje, tipo = 'success') {
    const principal = document.querySelector('.contenido-principal');
    if (!principal) return;

    let alerta = document.getElementById('alertaAdminDinamica');
    if (!alerta) {
        alerta = document.createElement('div');
        alerta.id = 'alertaAdminDinamica';
        alerta.className = 'alert alert-dismissible fade show mx-4 mt-3';
        alerta.setAttribute('role', 'alert');
        const encabezado = principal.querySelector('.encabezado');
        if (encabezado && encabezado.nextSibling) {
            principal.insertBefore(alerta, encabezado.nextSibling);
        } else {
            principal.prepend(alerta);
        }
    }

    alerta.className = `alert alert-${tipo} alert-dismissible fade show mx-4 mt-3`;
    alerta.innerHTML = `
        <span>${escAdmin(mensaje)}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    `;
}

function obtenerModalAdmin() {
    const elModal = document.getElementById('modalRegistro');
    if (!elModal) return null;

    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        if (!EstadoAdmin.modalInstance) {
            EstadoAdmin.modalInstance = bootstrap.Modal.getOrCreateInstance(elModal);
        }
        return {
            show: () => EstadoAdmin.modalInstance.show(),
            hide: () => EstadoAdmin.modalInstance.hide()
        };
    }

    // Respaldo simple si Bootstrap JS no estuviera disponible
    return {
        show: () => {
            elModal.classList.add('show');
            elModal.style.display = 'block';
            elModal.removeAttribute('aria-hidden');
        },
        hide: () => {
            elModal.classList.remove('show');
            elModal.style.display = 'none';
            elModal.setAttribute('aria-hidden', 'true');
        }
    };
}

async function apiAdmin(recurso, params = {}, opciones = {}) {
    const query = new URLSearchParams(params).toString();
    const base = `../app/administracion/${recurso}.php`;
    const url = query ? `${base}?${query}` : base;

    if (typeof GeneralCampus !== 'undefined') {
        return GeneralCampus.peticionJSON(url, opciones);
    }

    const resp = await fetch(url, {
        headers: { 'Content-Type': 'application/json', ...(opciones.headers || {}) },
        ...opciones
    });
    const data = await resp.json();
    if (!resp.ok || data.success === false) {
        throw new Error(data.message || 'Error en la solicitud de administración.');
    }
    return data;
}

async function cargarDatosAdministrador() {
    try {
        const resp = await fetch('../app/usuarios/sesion_actual.php');
        if (!resp.ok) return;
        const data = await resp.json();
        if (!data.autenticado || !data.usuario) return;

        const nombreCompleto = `${data.usuario.nombre || ''} ${data.usuario.apellidos || ''}`.trim();
        const elNombre = document.getElementById('nombreAdministradorSidebar');
        const elCorreo = document.getElementById('correoAdministradorSidebar');
        if (elNombre && nombreCompleto) elNombre.textContent = nombreCompleto;
        if (elCorreo && data.usuario.correo) elCorreo.textContent = data.usuario.correo;
    } catch (_) {
        // Sin bloqueo si falla en pruebas aisladas
    }
}

/* =====================================
   USUARIOS
===================================== */
async function cargarUsuarios() {
    const buscar = document.getElementById('buscarRegistro')?.value.trim() || '';
    const rol = document.getElementById('filtroRol')?.value.trim() || '';
    const estado = document.getElementById('filtroEstado')?.value.trim() || '';

    const data = await apiAdmin('usuarios', { buscar, rol, estado });
    EstadoAdmin.usuarios = data.usuarios || [];
    if (Array.isArray(data.roles) && data.roles.length > 0) {
        EstadoAdmin.roles = data.roles;
    }

    const totalEl = document.getElementById('totalRegistros');
    const activosEl = document.getElementById('totalActivos');
    const inactivosEl = document.getElementById('totalInactivos');

    const activosCount = EstadoAdmin.usuarios.filter((u) => Number(u.estado) === 1).length;
    const inactivosCount = EstadoAdmin.usuarios.length - activosCount;

    if (totalEl) totalEl.textContent = String(EstadoAdmin.usuarios.length);
    if (activosEl) activosEl.textContent = String(activosCount);
    if (inactivosEl) inactivosEl.textContent = String(inactivosCount);

    renderTablaUsuarios(EstadoAdmin.usuarios);
}

function renderTablaUsuarios(lista) {
    const tbody = document.getElementById('tablaRegistros');
    if (!tbody) return;

    if (!lista.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="mensaje-sin-usuarios">No se encontraron usuarios con los filtros actuales.</td></tr>';
        return;
    }

    tbody.innerHTML = lista.map((u) => {
        const activo = Number(u.estado) === 1;
        const nombreCompleto = `${u.nombre || ''} ${u.apellidos || ''}`.trim();
        return `
            <tr>
                <td><strong>${escAdmin(nombreCompleto)}</strong></td>
                <td>${escAdmin(u.correo)}</td>
                <td>${escAdmin(u.rol)}</td>
                <td>
                    <span class="estado ${activo ? 'activo' : 'inactivo'}">
                        ${activo ? 'Activo' : 'Inactivo'}
                    </span>
                </td>
                <td>
                    <button type="button" class="accion editar" title="Editar usuario" onclick="editarUsuario(${u.id_usuario})">
                        <i class="bi bi-pencil-square"></i>
                    </button>
                    <button type="button" class="accion ${activo ? 'desactivar' : 'activar'}"
                        title="${activo ? 'Desactivar usuario' : 'Activar usuario'}"
                        onclick="cambiarEstadoUsuario(${u.id_usuario})">
                        <i class="bi ${activo ? 'bi-person-x-fill' : 'bi-person-check-fill'}"></i>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

function editarUsuario(idUsuario) {
    const usuario = EstadoAdmin.usuarios.find((u) => Number(u.id_usuario) === Number(idUsuario));
    if (!usuario) return;
    abrirFormulario(usuario);
}

async function cambiarEstadoUsuario(idUsuario) {
    try {
        const res = await apiAdmin('usuarios', {}, {
            method: 'POST',
            body: JSON.stringify({ accion: 'cambiar_estado', id_usuario: idUsuario })
        });
        mostrarAvisoAdmin(res.message || 'Estado actualizado.');
        await cargarUsuarios();
    } catch (err) {
        mostrarAvisoAdmin(err.message, 'danger');
    }
}

/* =====================================
   CURSOS
===================================== */
async function cargarCursos() {
    const buscar = document.getElementById('buscarRegistro')?.value.trim() || '';
    const estadoFiltro = document.getElementById('filtroEstado')?.value.trim() || '';

    const data = await apiAdmin('cursos', { buscar });
    let lista = data.cursos || [];

    if (estadoFiltro === 'Activo') {
        lista = lista.filter((c) => Number(c.activo) === 1);
    } else if (estadoFiltro === 'Inactivo') {
        lista = lista.filter((c) => Number(c.activo) === 0);
    }

    EstadoAdmin.cursos = lista;
    renderTablaCursos(lista);
}

function renderTablaCursos(lista) {
    const tbody = document.getElementById('tablaRegistros');
    if (!tbody) return;

    if (!lista.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="mensaje-sin-usuarios">No hay cursos registrados que coincidan.</td></tr>';
        return;
    }

    tbody.innerHTML = lista.map((c) => {
        const activo = Number(c.activo) === 1;
        return `
            <tr>
                <td><span class="badge-codigo">${escAdmin(c.codigo)}</span></td>
                <td>
                    <strong>${escAdmin(c.nombre)}</strong>
                    ${c.descripcion ? `<div class="small text-muted">${escAdmin(c.descripcion)}</div>` : ''}
                </td>
                <td>${escAdmin(c.creditos)}</td>
                <td>
                    <span class="estado-etiqueta ${activo ? '' : 'inactivo'}">
                        ${activo ? 'Activo' : 'Inactivo'}
                    </span>
                </td>
                <td class="acciones-tabla">
                    <button type="button" title="Editar curso" onclick="editarCurso(${c.id_curso})">
                        <i class="bi bi-pencil-square"></i>
                    </button>
                    <button type="button" title="${activo ? 'Desactivar curso' : 'Activar curso'}" onclick="cambiarEstadoCurso(${c.id_curso})">
                        <i class="bi ${activo ? 'bi-slash-circle' : 'bi-check-circle'}"></i>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

function editarCurso(idCurso) {
    const curso = EstadoAdmin.cursos.find((c) => Number(c.id_curso) === Number(idCurso));
    if (!curso) return;
    abrirFormulario(curso);
}

async function cambiarEstadoCurso(idCurso) {
    try {
        const res = await apiAdmin('cursos', {}, {
            method: 'POST',
            body: JSON.stringify({ accion: 'cambiar_estado', id_curso: idCurso })
        });
        mostrarAvisoAdmin(res.message || 'Estado del curso actualizado.');
        await cargarCursos();
    } catch (err) {
        mostrarAvisoAdmin(err.message, 'danger');
    }
}

/* =====================================
   PERÍODOS ACADÉMICOS
===================================== */
async function cargarPeriodos() {
    const buscar = document.getElementById('buscarRegistro')?.value.trim().toLowerCase() || '';
    const estadoFiltro = document.getElementById('filtroEstado')?.value.trim() || '';

    const data = await apiAdmin('periodos');
    let lista = data.periodos || [];

    if (buscar) {
        lista = lista.filter((p) => String(p.nombre || '').toLowerCase().includes(buscar));
    }
    if (estadoFiltro === 'Activo') {
        lista = lista.filter((p) => Number(p.activo) === 1);
    } else if (estadoFiltro === 'Inactivo') {
        lista = lista.filter((p) => Number(p.activo) === 0);
    }

    EstadoAdmin.periodos = lista;
    renderTablaPeriodos(lista);
}

function renderTablaPeriodos(lista) {
    const tbody = document.getElementById('tablaRegistros');
    if (!tbody) return;

    if (!lista.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="mensaje-sin-usuarios">No hay períodos registrados que coincidan.</td></tr>';
        return;
    }

    tbody.innerHTML = lista.map((p) => {
        const activo = Number(p.activo) === 1;
        return `
            <tr>
                <td><strong>${escAdmin(p.nombre)}</strong></td>
                <td>${escAdmin(fmtFechaAdmin(p.fecha_inicio, false))}</td>
                <td>${escAdmin(fmtFechaAdmin(p.fecha_fin, false))}</td>
                <td>
                    <span class="estado-etiqueta ${activo ? '' : 'inactivo'}">
                        ${activo ? 'Activo' : 'Inactivo'}
                    </span>
                </td>
                <td class="acciones-tabla">
                    <button type="button" title="Editar período" onclick="editarPeriodo(${p.id_periodo})">
                        <i class="bi bi-pencil-square"></i>
                    </button>
                    <button type="button" title="${activo ? 'Desactivar período' : 'Activar período'}" onclick="cambiarEstadoPeriodo(${p.id_periodo})">
                        <i class="bi ${activo ? 'bi-slash-circle' : 'bi-check-circle'}"></i>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

function editarPeriodo(idPeriodo) {
    const periodo = EstadoAdmin.periodos.find((p) => Number(p.id_periodo) === Number(idPeriodo));
    if (!periodo) return;
    abrirFormulario(periodo);
}

async function cambiarEstadoPeriodo(idPeriodo) {
    try {
        const res = await apiAdmin('periodos', {}, {
            method: 'POST',
            body: JSON.stringify({ accion: 'cambiar_estado', id_periodo: idPeriodo })
        });
        mostrarAvisoAdmin(res.message || 'Estado del período actualizado.');
        await cargarPeriodos();
    } catch (err) {
        mostrarAvisoAdmin(err.message, 'danger');
    }
}

/* =====================================
   CALENDARIO ACADÉMICO
===================================== */
async function cargarCalendario() {
    const buscar = document.getElementById('buscarRegistro')?.value.trim().toLowerCase() || '';
    const data = await apiAdmin('calendario');

    EstadoAdmin.grupos = data.grupos || [];
    let lista = data.eventos || [];

    if (buscar) {
        lista = lista.filter((ev) => {
            const texto = `${ev.titulo || ''} ${ev.codigo || ''} ${ev.curso_nombre || ''} ${ev.lugar || ''}`.toLowerCase();
            return texto.includes(buscar);
        });
    }

    EstadoAdmin.eventos = lista;
    renderTablaCalendario(lista);
}

function renderTablaCalendario(lista) {
    const tbody = document.getElementById('tablaRegistros');
    if (!tbody) return;

    if (!lista.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="mensaje-sin-usuarios">No hay eventos registrados en el calendario.</td></tr>';
        return;
    }

    tbody.innerHTML = lista.map((ev) => {
        const cursoEtiqueta = `${ev.codigo || ''} - ${ev.curso_nombre || ''} (G${ev.numero_grupo || ''})`;
        const rangoFecha = `${fmtFechaAdmin(ev.fecha_inicio, true)} - ${fmtFechaAdmin(ev.fecha_fin, true)}`;
        return `
            <tr>
                <td>
                    <strong>${escAdmin(ev.titulo)}</strong>
                    ${ev.descripcion ? `<div class="small text-muted">${escAdmin(ev.descripcion)}</div>` : ''}
                </td>
                <td>${escAdmin(cursoEtiqueta)}</td>
                <td>${escAdmin(rangoFecha)}</td>
                <td>${escAdmin(ev.lugar || 'Por definir')}</td>
                <td class="acciones-tabla">
                    <button type="button" title="Editar evento" onclick="editarEvento(${ev.id_evento})">
                        <i class="bi bi-pencil-square"></i>
                    </button>
                    <button type="button" title="Eliminar evento" onclick="eliminarEvento(${ev.id_evento})">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

function editarEvento(idEvento) {
    const evento = EstadoAdmin.eventos.find((ev) => Number(ev.id_evento) === Number(idEvento));
    if (!evento) return;
    abrirFormulario(evento);
}

async function eliminarEvento(idEvento) {
    if (!confirm('¿Deseas eliminar este evento del calendario?')) return;
    try {
        const res = await apiAdmin('calendario', {}, {
            method: 'POST',
            body: JSON.stringify({ accion: 'eliminar', id_evento: idEvento })
        });
        mostrarAvisoAdmin(res.message || 'Evento eliminado.');
        await cargarCalendario();
    } catch (err) {
        mostrarAvisoAdmin(err.message, 'danger');
    }
}

/* =====================================
   NOTIFICACIONES
===================================== */
async function cargarNotificaciones() {
    const buscar = document.getElementById('buscarRegistro')?.value.trim().toLowerCase() || '';
    const estadoFiltro = document.getElementById('filtroEstado')?.value.trim() || '';

    const data = await apiAdmin('notificaciones');
    EstadoAdmin.usuariosNotif = data.usuarios || [];
    let lista = data.notificaciones || [];

    if (estadoFiltro === 'Pendiente') {
        lista = lista.filter((n) => Number(n.leida) === 0);
    } else if (estadoFiltro === 'Leída') {
        lista = lista.filter((n) => Number(n.leida) === 1);
    }

    if (buscar) {
        lista = lista.filter((n) => {
            const texto = `${n.titulo || ''} ${n.mensaje || ''} ${n.destinatario_nombre || ''} ${n.destinatario_correo || ''}`.toLowerCase();
            return texto.includes(buscar);
        });
    }

    EstadoAdmin.notificaciones = lista;
    renderTablaNotificaciones(lista);
}

function renderTablaNotificaciones(lista) {
    const tbody = document.getElementById('tablaRegistros');
    if (!tbody) return;

    if (!lista.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="mensaje-sin-usuarios">No hay notificaciones para mostrar.</td></tr>';
        return;
    }

    tbody.innerHTML = lista.map((n) => {
        const leida = Number(n.leida) === 1;
        return `
            <tr>
                <td>
                    <strong>${escAdmin(n.titulo)}</strong>
                    <div class="small text-muted">${escAdmin(n.mensaje)}</div>
                </td>
                <td>
                    <div>${escAdmin(n.destinatario_nombre)}</div>
                    <small class="text-muted">${escAdmin(n.destinatario_correo || '')}</small>
                </td>
                <td>${escAdmin(fmtFechaAdmin(n.fecha_creacion, true))}</td>
                <td>
                    <span class="estado-etiqueta ${leida ? '' : 'pendiente'}">
                        ${leida ? 'Leída' : 'Pendiente'}
                    </span>
                </td>
                <td class="acciones-tabla">
                    <button type="button" title="${leida ? 'Marcar como pendiente' : 'Marcar como leída'}"
                        onclick="toggleNotificacionLeida(${n.id_notificacion})">
                        <i class="bi ${leida ? 'bi-envelope' : 'bi-check2-all'}"></i>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

async function toggleNotificacionLeida(idNotificacion) {
    try {
        const res = await apiAdmin('notificaciones', {}, {
            method: 'POST',
            body: JSON.stringify({ accion: 'toggle_leida', id_notificacion: idNotificacion })
        });
        mostrarAvisoAdmin(res.message || 'Estado actualizado.');
        await cargarNotificaciones();
    } catch (err) {
        mostrarAvisoAdmin(err.message, 'danger');
    }
}

/* =====================================
   AVISOS / MENSAJES
===================================== */
async function cargarAvisos() {
    if (!Array.isArray(EstadoAdmin.usuariosNotif) || EstadoAdmin.usuariosNotif.length === 0) {
        try {
            const uData = await apiAdmin('notificaciones');
            EstadoAdmin.usuariosNotif = uData.usuarios || [];
        } catch (_) {}
    }

    const data = await apiAdmin('mensajes');
    EstadoAdmin.mensajes = data.mensajes || [];
    renderListaAvisos(EstadoAdmin.mensajes);
}

function renderListaAvisos(lista) {
    const cont = document.getElementById('listaAvisos');
    if (!cont) return;

    if (!lista.length) {
        cont.innerHTML = `
            <div class="panel-superficie text-center text-muted">
                No hay avisos ni mensajes registrados todavía. Usa el botón <strong>Publicar aviso</strong> para enviar uno.
            </div>
        `;
        return;
    }

    cont.innerHTML = lista.map((m) => `
        <article class="aviso-card">
            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap mb-1">
                <h4 class="mb-0">${escAdmin(m.asunto)}</h4>
                <small class="text-muted">${escAdmin(fmtFechaAdmin(m.fecha_envio, true))}</small>
            </div>
            <p>${escAdmin(m.contenido)}</p>
            <small class="text-muted">
                De: <strong>${escAdmin(m.emisor_nombre)}</strong> &rarr; Para: <strong>${escAdmin(m.destinatario_nombre)}</strong>
            </small>
        </article>
    `).join('');
}

/* =====================================
   PERFIL
===================================== */
function inicializarFormularioPerfil() {
    const form = document.getElementById('formularioPerfil');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const inputs = form.querySelectorAll('input');
        const nombreCompleto = (inputs[0]?.value || '').trim();
        const correo = (inputs[1]?.value || '').trim();

        const partes = nombreCompleto.split(/\s+/).filter(Boolean);
        const nombre = partes.shift() || nombreCompleto;
        const apellidos = partes.join(' ');

        try {
            const res = await apiAdmin('perfil', {}, {
                method: 'POST',
                body: JSON.stringify({ nombre, apellidos, correo })
            });
            mostrarAvisoAdmin(res.message || 'Perfil actualizado.');
            await cargarDatosAdministrador();
        } catch (err) {
            mostrarAvisoAdmin(err.message, 'danger');
        }
    });
}

/* =====================================
   MODAL DINÁMICO (ABRIR Y GUARDAR)
===================================== */
function toDatetimeLocalValue(valor) {
    if (!valor) return '';
    const limpio = String(valor).replace(' ', 'T');
    return limpio.slice(0, 16);
}

function abrirFormulario(item = null) {
    const tituloEl = document.getElementById('tituloModalRegistro');
    const camposEl = document.getElementById('camposModalRegistro');
    if (!tituloEl || !camposEl) return;

    EstadoAdmin.editandoId = null;

    if (EstadoAdmin.modulo === 'usuarios') {
        const esEdicion = Boolean(item && item.id_usuario);
        EstadoAdmin.editandoId = esEdicion ? Number(item.id_usuario) : null;
        tituloEl.textContent = esEdicion ? 'Editar usuario' : 'Registrar usuario';

        const rolesDisponibles = EstadoAdmin.roles.length
            ? EstadoAdmin.roles
            : [
                { id_rol: 1, descripcion: 'Administrador' },
                { id_rol: 2, descripcion: 'Docente' },
                { id_rol: 3, descripcion: 'Estudiante' }
            ];

        const opcionesRol = rolesDisponibles.map((r) => {
            const selected = item && Number(item.id_rol) === Number(r.id_rol) ? 'selected' : '';
            return `<option value="${r.id_rol}" ${selected}>${escAdmin(r.descripcion)}</option>`;
        }).join('');

        const estadoActual = item ? Number(item.estado) : 1;

        camposEl.innerHTML = `
            <div class="mb-3">
                <label class="form-label" for="campoNombre">Nombre</label>
                <input class="form-control" id="campoNombre" name="nombre" required value="${escAdmin(item?.nombre || '')}">
            </div>
            <div class="mb-3">
                <label class="form-label" for="campoApellidos">Apellidos</label>
                <input class="form-control" id="campoApellidos" name="apellidos" required value="${escAdmin(item?.apellidos || '')}">
            </div>
            <div class="mb-3">
                <label class="form-label" for="campoCorreo">Correo electrónico</label>
                <input class="form-control" id="campoCorreo" name="correo" type="email" required value="${escAdmin(item?.correo || '')}">
            </div>
            <div class="mb-3">
                <label class="form-label" for="campoPassword">
                    ${esEdicion ? 'Nueva contraseña (opcional, mín. 6 caracteres)' : 'Contraseña inicial (mín. 6 caracteres)'}
                </label>
                <input class="form-control" id="campoPassword" name="password" type="password" ${esEdicion ? '' : 'required minlength="6"'} autocomplete="new-password">
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="campoRol">Rol</label>
                    <select class="form-select" id="campoRol" name="id_rol" required>
                        ${opcionesRol}
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campoEstado">Estado</label>
                    <select class="form-select" id="campoEstado" name="estado">
                        <option value="1" ${estadoActual === 1 ? 'selected' : ''}>Activo</option>
                        <option value="0" ${estadoActual === 0 ? 'selected' : ''}>Inactivo</option>
                    </select>
                </div>
            </div>
        `;
    } else if (EstadoAdmin.modulo === 'cursos') {
        const esEdicion = Boolean(item && item.id_curso);
        EstadoAdmin.editandoId = esEdicion ? Number(item.id_curso) : null;
        tituloEl.textContent = esEdicion ? 'Editar curso' : 'Nuevo curso';
        const activoActual = item ? Number(item.activo) : 1;

        camposEl.innerHTML = `
            <div class="row g-3 mb-3">
                <div class="col-md-5">
                    <label class="form-label" for="campoCodigo">Código</label>
                    <input class="form-control" id="campoCodigo" name="codigo" required maxlength="20" value="${escAdmin(item?.codigo || '')}">
                </div>
                <div class="col-md-7">
                    <label class="form-label" for="campoCreditos">Créditos</label>
                    <input class="form-control" id="campoCreditos" name="creditos" type="number" min="1" max="20" required value="${escAdmin(item?.creditos ?? 3)}">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="campoNombreCurso">Nombre del curso</label>
                <input class="form-control" id="campoNombreCurso" name="nombre" required value="${escAdmin(item?.nombre || '')}">
            </div>
            <div class="mb-3">
                <label class="form-label" for="campoDescripcionCurso">Descripción</label>
                <textarea class="form-control" id="campoDescripcionCurso" name="descripcion" rows="3">${escAdmin(item?.descripcion || '')}</textarea>
            </div>
            <div class="mb-0">
                <label class="form-label" for="campoActivoCurso">Estado</label>
                <select class="form-select" id="campoActivoCurso" name="activo">
                    <option value="1" ${activoActual === 1 ? 'selected' : ''}>Activo</option>
                    <option value="0" ${activoActual === 0 ? 'selected' : ''}>Inactivo</option>
                </select>
            </div>
        `;
    } else if (EstadoAdmin.modulo === 'periodos') {
        const esEdicion = Boolean(item && item.id_periodo);
        EstadoAdmin.editandoId = esEdicion ? Number(item.id_periodo) : null;
        tituloEl.textContent = esEdicion ? 'Editar período académico' : 'Nuevo período académico';
        const activoActual = item ? Number(item.activo) : 1;

        camposEl.innerHTML = `
            <div class="mb-3">
                <label class="form-label" for="campoNombrePeriodo">Nombre del período</label>
                <input class="form-control" id="campoNombrePeriodo" name="nombre" required placeholder="Ej. I Cuatrimestre 2026" value="${escAdmin(item?.nombre || '')}">
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label" for="campoFechaInicio">Fecha de inicio</label>
                    <input class="form-control" id="campoFechaInicio" name="fecha_inicio" type="date" required value="${escAdmin(item?.fecha_inicio || '')}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campoFechaFin">Fecha de fin</label>
                    <input class="form-control" id="campoFechaFin" name="fecha_fin" type="date" required value="${escAdmin(item?.fecha_fin || '')}">
                </div>
            </div>
            <div class="mb-0">
                <label class="form-label" for="campoActivoPeriodo">Estado</label>
                <select class="form-select" id="campoActivoPeriodo" name="activo">
                    <option value="1" ${activoActual === 1 ? 'selected' : ''}>Activo</option>
                    <option value="0" ${activoActual === 0 ? 'selected' : ''}>Inactivo</option>
                </select>
            </div>
        `;
    } else if (EstadoAdmin.modulo === 'calendario') {
        const esEdicion = Boolean(item && item.id_evento);
        EstadoAdmin.editandoId = esEdicion ? Number(item.id_evento) : null;
        tituloEl.textContent = esEdicion ? 'Editar evento' : 'Nuevo evento';

        const opcionesGrupo = EstadoAdmin.grupos.length
            ? EstadoAdmin.grupos.map((g) => {
                const selected = item && Number(item.id_grupo) === Number(g.id_grupo) ? 'selected' : '';
                const etiqueta = `${g.codigo} - ${g.curso_nombre} (Grupo ${g.numero_grupo})`;
                return `<option value="${g.id_grupo}" ${selected}>${escAdmin(etiqueta)}</option>`;
            }).join('')
            : '<option value="">No hay grupos activos disponibles</option>';

        camposEl.innerHTML = `
            <div class="mb-3">
                <label class="form-label" for="campoGrupoEvento">Grupo / Curso</label>
                <select class="form-select" id="campoGrupoEvento" name="id_grupo" required>
                    ${opcionesGrupo}
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label" for="campoTituloEvento">Título del evento</label>
                <input class="form-control" id="campoTituloEvento" name="titulo" required value="${escAdmin(item?.titulo || '')}">
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label" for="campoInicioEvento">Fecha y hora de inicio</label>
                    <input class="form-control" id="campoInicioEvento" name="fecha_inicio" type="datetime-local" required value="${escAdmin(toDatetimeLocalValue(item?.fecha_inicio))}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="campoFinEvento">Fecha y hora de fin</label>
                    <input class="form-control" id="campoFinEvento" name="fecha_fin" type="datetime-local" required value="${escAdmin(toDatetimeLocalValue(item?.fecha_fin))}">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="campoLugarEvento">Lugar</label>
                <input class="form-control" id="campoLugarEvento" name="lugar" placeholder="Aula, laboratorio o modalidad virtual" value="${escAdmin(item?.lugar || '')}">
            </div>
            <div class="mb-0">
                <label class="form-label" for="campoDescripcionEvento">Descripción</label>
                <textarea class="form-control" id="campoDescripcionEvento" name="descripcion" rows="2">${escAdmin(item?.descripcion || '')}</textarea>
            </div>
        `;
    } else if (EstadoAdmin.modulo === 'notificaciones') {
        tituloEl.textContent = 'Nueva notificación';
        const opcionesUsuario = EstadoAdmin.usuariosNotif.map((u) =>
            `<option value="${u.id_usuario}">${escAdmin(u.nombre_completo)} (${escAdmin(u.correo)})</option>`
        ).join('');

        camposEl.innerHTML = `
            <div class="mb-3">
                <label class="form-label" for="campoDestinatarioNotif">Destinatario</label>
                <select class="form-select" id="campoDestinatarioNotif" name="id_usuario" required>
                    <option value="">Selecciona un usuario...</option>
                    ${opcionesUsuario}
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label" for="campoTituloNotif">Título</label>
                <input class="form-control" id="campoTituloNotif" name="titulo" required>
            </div>
            <div class="mb-0">
                <label class="form-label" for="campoMensajeNotif">Mensaje</label>
                <textarea class="form-control" id="campoMensajeNotif" name="mensaje" rows="3" required></textarea>
            </div>
        `;
    } else if (EstadoAdmin.modulo === 'avisos') {
        tituloEl.textContent = 'Publicar aviso';
        const opcionesDest = EstadoAdmin.usuariosNotif.map((u) =>
            `<option value="${u.id_usuario}">${escAdmin(u.nombre_completo)} (${escAdmin(u.correo)})</option>`
        ).join('');

        camposEl.innerHTML = `
            <div class="mb-3">
                <label class="form-label" for="campoDestinatarioAviso">Destinatario</label>
                <select class="form-select" id="campoDestinatarioAviso" name="id_usuario_destinatario" required>
                    <option value="">Selecciona un usuario...</option>
                    ${opcionesDest}
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label" for="campoAsuntoAviso">Asunto</label>
                <input class="form-control" id="campoAsuntoAviso" name="asunto" required>
            </div>
            <div class="mb-0">
                <label class="form-label" for="campoContenidoAviso">Contenido del aviso</label>
                <textarea class="form-control" id="campoContenidoAviso" name="contenido" rows="4" required></textarea>
            </div>
        `;
    }

    const modal = obtenerModalAdmin();
    if (modal) modal.show();
}

async function guardarFormularioModal(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const fd = new FormData(form);
    const payload = Object.fromEntries(fd.entries());

    try {
        if (EstadoAdmin.modulo === 'usuarios') {
            if (EstadoAdmin.editandoId) payload.id_usuario = EstadoAdmin.editandoId;
            payload.id_rol = Number(payload.id_rol || 0);
            payload.estado = Number(payload.estado ?? 1);
            const res = await apiAdmin('usuarios', {}, {
                method: 'POST',
                body: JSON.stringify(payload)
            });
            mostrarAvisoAdmin(res.message || 'Usuario guardado.');
            await cargarUsuarios();
        } else if (EstadoAdmin.modulo === 'cursos') {
            if (EstadoAdmin.editandoId) payload.id_curso = EstadoAdmin.editandoId;
            payload.creditos = Number(payload.creditos || 0);
            payload.activo = Number(payload.activo ?? 1);
            const res = await apiAdmin('cursos', {}, {
                method: 'POST',
                body: JSON.stringify(payload)
            });
            mostrarAvisoAdmin(res.message || 'Curso guardado.');
            await cargarCursos();
        } else if (EstadoAdmin.modulo === 'periodos') {
            if (EstadoAdmin.editandoId) payload.id_periodo = EstadoAdmin.editandoId;
            payload.activo = Number(payload.activo ?? 1);
            const res = await apiAdmin('periodos', {}, {
                method: 'POST',
                body: JSON.stringify(payload)
            });
            mostrarAvisoAdmin(res.message || 'Período guardado.');
            await cargarPeriodos();
        } else if (EstadoAdmin.modulo === 'calendario') {
            if (EstadoAdmin.editandoId) payload.id_evento = EstadoAdmin.editandoId;
            payload.id_grupo = Number(payload.id_grupo || 0);
            const res = await apiAdmin('calendario', {}, {
                method: 'POST',
                body: JSON.stringify(payload)
            });
            mostrarAvisoAdmin(res.message || 'Evento guardado.');
            await cargarCalendario();
        } else if (EstadoAdmin.modulo === 'notificaciones') {
            payload.id_usuario = Number(payload.id_usuario || 0);
            const res = await apiAdmin('notificaciones', {}, {
                method: 'POST',
                body: JSON.stringify(payload)
            });
            mostrarAvisoAdmin(res.message || 'Notificación enviada.');
            await cargarNotificaciones();
        } else if (EstadoAdmin.modulo === 'avisos') {
            payload.id_usuario_destinatario = Number(payload.id_usuario_destinatario || 0);
            const res = await apiAdmin('mensajes', {}, {
                method: 'POST',
                body: JSON.stringify(payload)
            });
            mostrarAvisoAdmin(res.message || 'Aviso publicado.');
            await cargarAvisos();
        }

        const modal = obtenerModalAdmin();
        if (modal) modal.hide();
    } catch (err) {
        mostrarAvisoAdmin(err.message, 'danger');
    }
}

function enlazarFiltrosModulo() {
    const buscarEl = document.getElementById('buscarRegistro');
    const estadoEl = document.getElementById('filtroEstado');
    const rolEl = document.getElementById('filtroRol');

    const recargarSegunModulo = async () => {
        try {
            if (EstadoAdmin.modulo === 'usuarios') await cargarUsuarios();
            else if (EstadoAdmin.modulo === 'cursos') await cargarCursos();
            else if (EstadoAdmin.modulo === 'periodos') await cargarPeriodos();
            else if (EstadoAdmin.modulo === 'calendario') await cargarCalendario();
            else if (EstadoAdmin.modulo === 'notificaciones') await cargarNotificaciones();
        } catch (err) {
            mostrarAvisoAdmin(err.message, 'danger');
        }
    };

    if (buscarEl) {
        let timer = null;
        buscarEl.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(recargarSegunModulo, 200);
        });
    }
    if (estadoEl) estadoEl.addEventListener('change', recargarSegunModulo);
    if (rolEl) rolEl.addEventListener('change', recargarSegunModulo);
}

document.addEventListener('DOMContentLoaded', async () => {
    await cargarDatosAdministrador();
    enlazarFiltrosModulo();
    inicializarFormularioPerfil();

    const formModal = document.getElementById('formularioRegistro');
    if (formModal) {
        formModal.addEventListener('submit', guardarFormularioModal);
    }

    try {
        if (EstadoAdmin.modulo === 'usuarios') await cargarUsuarios();
        else if (EstadoAdmin.modulo === 'cursos') await cargarCursos();
        else if (EstadoAdmin.modulo === 'periodos') await cargarPeriodos();
        else if (EstadoAdmin.modulo === 'calendario') await cargarCalendario();
        else if (EstadoAdmin.modulo === 'notificaciones') await cargarNotificaciones();
        else if (EstadoAdmin.modulo === 'avisos') await cargarAvisos();
    } catch (err) {
        mostrarAvisoAdmin(err.message, 'danger');
    }
});