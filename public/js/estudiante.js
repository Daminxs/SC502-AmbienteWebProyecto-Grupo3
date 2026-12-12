
const API_URL = '../api/estudiante_api.php';

let cacheCursos = [];
let cacheMateriales = [];
let cacheActividades = { pendientes: [], completadas: [] };
let cacheCalificaciones = { progreso_cursos: [], detalle_actividades: [] };

// Toggle menú móvil
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');
if (menuToggle && sidebar) {
    menuToggle.addEventListener('click', () => sidebar.classList.toggle('open'));
}

function escaparHTML(texto) {
    return String(texto ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[c]));
}

function formatearFecha(fechaStr) {
    if (!fechaStr) return 'Sin fecha';
    const f = new Date(fechaStr.replace(' ', 'T'));
    if (isNaN(f)) return fechaStr;
    return f.toLocaleString('es-CR', {
        year: 'numeric', month: 'short', day: '2-digit',
        hour: '2-digit', minute: '2-digit'
    });
}

function mostrarErrorGlobal(mensaje) {
    const alerta = document.getElementById('alertaGlobal');
    if (alerta) {
        alerta.textContent = mensaje;
        alerta.classList.remove('d-none');
    }
}

async function consultarAPI(accion, params = {}) {
    const rutas = {
        resumen_general: '../app/estudiante/cursos.php',
        cursos: '../app/estudiante/cursos.php',
        materiales: '../app/estudiante/cursos.php',
        actividades: '../app/estudiante/actividades.php',
        calificaciones_progreso: '../app/estudiante/calificaciones.php'
    };
    const urlBase = rutas[accion] || '../app/estudiante/cursos.php';
    const query = new URLSearchParams({ accion, ...params }).toString();
    const resp = await fetch(`${urlBase}?${query}`);
    const data = await resp.json();
    if (!data.success) {
        throw new Error(data.message || 'Error al obtener los datos.');
    }
    return data;
}

// Cargar encabezado de usuario en todas las vistas
async function cargarDatosPerfilSidebar() {
    try {
        const data = await consultarAPI('resumen_general');
        if (data.estudiante) {
            const nombreCompleto = `${data.estudiante.nombre} ${data.estudiante.apellidos}`;
            const elNombre = document.getElementById('nombreEstudianteSidebar');
            const elPrograma = document.getElementById('programaEstudianteSidebar');
            if (elNombre) elNombre.textContent = nombreCompleto;
            if (elPrograma) elPrograma.textContent = data.estudiante.programa || 'Estudiante Universitario';

            const saludo = document.getElementById('saludoEstudiante');
            if (saludo) saludo.textContent = `Bienvenido, ${data.estudiante.nombre}`;
        }
        return data;
    } catch (err) {
        mostrarErrorGlobal(err.message);
        return null;
    }
}

// 1. DASHBOARD
async function inicializarDashboard(data) {
    if (!data) return;

    document.getElementById('kpiCursos').textContent = data.kpis.cursos_activos;
    document.getElementById('kpiPendientes').textContent = data.kpis.actividades_pendientes;
    document.getElementById('kpiCompletadas').textContent = data.kpis.actividades_completadas;
    document.getElementById('kpiPromedio').textContent =
        data.kpis.promedio_general !== null ? `${data.kpis.promedio_general}%` : 'S/N';

    // Próximas actividades
    const contProx = document.getElementById('listaProximasActividades');
    if (data.proximas_actividades.length === 0) {
        contProx.innerHTML = '<div class="alert alert-success mb-0">No tienes actividades pendientes por entregar.</div>';
    } else {
        contProx.innerHTML = data.proximas_actividades.map(act => {
            const claseUrgencia = act.vencida ? 'vencida' : (act.urgente ? 'urgente' : '');
            const badge = act.vencida
                ? '<span class="badge bg-danger">Vencida</span>'
                : (act.urgente ? '<span class="badge bg-warning text-dark">Vence pronto</span>' : '<span class="badge bg-primary">Pendiente</span>');

            return `
                <div class="item-actividad ${claseUrgencia}">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <span class="badge-codigo mb-1">${escaparHTML(act.codigo)} - G${escaparHTML(act.numero_grupo)}</span>
                            <h6 class="mb-1 fw-bold text-dark">${escaparHTML(act.titulo)}</h6>
                            <small class="text-muted"><i class="bi bi-clock"></i> Límite: ${formatearFecha(act.fecha_limite)}</small>
                        </div>
                        <div class="text-end">
                            ${badge}
                            <div class="mt-2">
                                <a href="estudiante.php?modulo=actividades" class="btn btn-sm btn-primary">Entregar</a>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    // Progreso por curso
    const contProg = document.getElementById('listaProgresoDashboard');
    if (data.progreso_cursos.length === 0) {
        contProg.innerHTML = '<p class="text-muted small mb-0">No hay cursos matriculados.</p>';
    } else {
        contProg.innerHTML = data.progreso_cursos.map(c => `
            <div class="border rounded-3 p-3">
                <div class="d-flex justify-content-between mb-1">
                    <strong class="small text-dark">${escaparHTML(c.codigo)} - ${escaparHTML(c.curso_nombre)}</strong>
                    <span class="small fw-bold text-primary">${c.porcentaje_avance}%</span>
                </div>
                <div class="progress mb-1">
                    <div class="progress-bar" style="width: ${c.porcentaje_avance}%"></div>
                </div>
                <small class="text-muted">${c.entregadas} de ${c.total_actividades} actividades entregadas</small>
            </div>
        `).join('');
    }
}

// 2. CURSOS MATRICULADOS
async function inicializarCursos() {
    try {
        const data = await consultarAPI('cursos');
        cacheCursos = data.cursos;
        pintarCursos(cacheCursos);

        const inputBuscar = document.getElementById('buscarCurso');
        if (inputBuscar) {
            inputBuscar.addEventListener('input', e => {
                const q = e.target.value.toLowerCase();
                const filtrados = cacheCursos.filter(c =>
                    c.codigo.toLowerCase().includes(q) ||
                    c.curso_nombre.toLowerCase().includes(q) ||
                    c.docente_nombre.toLowerCase().includes(q)
                );
                pintarCursos(filtrados);
            });
        }
    } catch (err) {
        mostrarErrorGlobal(err.message);
    }
}

function pintarCursos(lista) {
    const grid = document.getElementById('gridCursos');
    if (lista.length === 0) {
        grid.innerHTML = '<div class="col-12"><div class="panel-superficie text-center text-muted">No se encontraron cursos matriculados.</div></div>';
        return;
    }

    grid.innerHTML = lista.map((c, idx) => `
        <div class="col-md-6 col-xl-4">
            <article class="card-curso-estudiante">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge-codigo">${escaparHTML(c.codigo)} · Grupo ${escaparHTML(c.numero_grupo)}</span>
                        <span class="text-muted small">${c.creditos} créditos</span>
                    </div>
                    <h4 class="titulo-tarjeta mb-2">${escaparHTML(c.curso_nombre)}</h4>
                    <p class="small text-secondary mb-3">${escaparHTML(c.curso_descripcion || 'Sin descripción registrada.')}</p>
                </div>
                <div>
                    <div class="border-top pt-2 mb-3 small text-muted">
                        <div><i class="bi bi-person-video3"></i> <strong>Docente:</strong> ${escaparHTML(c.docente_nombre)}</div>
                        <div><i class="bi bi-calendar3"></i> <strong>Período:</strong> ${escaparHTML(c.periodo_nombre)}</div>
                        <div><i class="bi bi-clock"></i> <strong>Horario:</strong> ${c.horarios.length ? escaparHTML(c.horarios.join(' | ')) : 'Por definir'}</div>
                    </div>
                    <button class="btn btn-primary w-100" onclick="verDetalleCurso(${c.id_grupo})">
                        <i class="bi bi-box-arrow-up-right"></i> Entrar al curso
                    </button>
                </div>
            </article>
        </div>
    `).join('');
}

function verDetalleCurso(idGrupo) {
    const curso = cacheCursos.find(c => Number(c.id_grupo) === Number(idGrupo));
    if (!curso) return;

    document.getElementById('detalleCursoTitulo').textContent = `${curso.codigo} - ${curso.curso_nombre}`;
    document.getElementById('detalleCursoCuerpo').innerHTML = `
        <p class="text-secondary">${escaparHTML(curso.curso_descripcion || 'Sin descripción disponible.')}</p>
        <ul class="list-group list-group-flush">
            <li class="list-group-item"><strong>Grupo:</strong> ${escaparHTML(curso.numero_grupo)}</li>
            <li class="list-group-item"><strong>Período académico:</strong> ${escaparHTML(curso.periodo_nombre)}</li>
            <li class="list-group-item"><strong>Docente:</strong> ${escaparHTML(curso.docente_nombre)} (${escaparHTML(curso.docente_correo)})</li>
            <li class="list-group-item"><strong>Créditos:</strong> ${curso.creditos}</li>
            <li class="list-group-item"><strong>Horarios:</strong> ${curso.horarios.length ? escaparHTML(curso.horarios.join(', ')) : 'No asignado'}</li>
        </ul>
    `;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetalleCurso')).show();
}

// Helper para llenar select de cursos
async function poblarSelectCursos(selectId) {
    const select = document.getElementById(selectId);
    if (!select) return;
    const data = await consultarAPI('cursos');
    data.cursos.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.id_grupo;
        opt.textContent = `${c.codigo} - ${c.curso_nombre} (G${c.numero_grupo})`;
        select.appendChild(opt);
    });
}

// 3. MATERIALES
async function inicializarMateriales() {
    try {
        await poblarSelectCursos('filtroCursoMaterial');
        const data = await consultarAPI('materiales');
        cacheMateriales = data.materiales;
        pintarMateriales();

        document.getElementById('filtroCursoMaterial').addEventListener('change', async e => {
            const d = await consultarAPI('materiales', { id_grupo: e.target.value });
            cacheMateriales = d.materiales;
            pintarMateriales();
        });

        document.getElementById('buscarMaterial').addEventListener('input', pintarMateriales);
    } catch (err) {
        mostrarErrorGlobal(err.message);
    }
}

function pintarMateriales() {
    const cont = document.getElementById('listaMateriales');
    const q = (document.getElementById('buscarMaterial')?.value || '').toLowerCase();

    const filtrados = cacheMateriales.filter(m =>
        m.titulo.toLowerCase().includes(q) ||
        (m.descripcion || '').toLowerCase().includes(q)
    );

    if (filtrados.length === 0) {
        cont.innerHTML = '<div class="col-12"><div class="panel-superficie text-center text-muted">No hay materiales publicados para este criterio.</div></div>';
        return;
    }

    cont.innerHTML = filtrados.map(m => `
        <div class="col-md-6">
            <div class="panel-superficie h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge-codigo">${escaparHTML(m.codigo)} · G${escaparHTML(m.numero_grupo)}</span>
                        <small class="text-muted">${formatearFecha(m.fecha_publicacion)}</small>
                    </div>
                    <h5 class="titulo-tarjeta mb-2">${escaparHTML(m.titulo)}</h5>
                    <p class="small text-secondary">${escaparHTML(m.descripcion || 'Sin descripción adicional.')}</p>
                </div>
                <div class="pt-2 border-top">
                    ${m.enlace
                        ? `<a href="${escaparHTML(m.enlace)}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary">
                               <i class="bi bi-link-45deg"></i> Abrir recurso / material
                           </a>`
                        : '<span class="text-muted small"><i class="bi bi-file-earmark-text"></i> Material informativo</span>'
                    }
                </div>
            </div>
        </div>
    `).join('');
}

// 4. ACTIVIDADES Y ENTREGAS
async function inicializarActividades() {
    try {
        await poblarSelectCursos('filtroCursoActividad');
        await cargarActividades();

        document.getElementById('filtroCursoActividad').addEventListener('change', e => {
            cargarActividades(e.target.value);
        });

        document.getElementById('formEntrega').addEventListener('submit', async e => {
            e.preventDefault();
            const btn = document.getElementById('btnGuardarEntrega');
            btn.disabled = true;

            try {
                const payload = {
                    id_actividad: document.getElementById('entregaIdActividad').value,
                    contenido: document.getElementById('entregaContenido').value.trim()
                };

                const resp = await fetch(`${API_URL}?accion=entregar`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const res = await resp.json();
                if (!res.success) throw new Error(res.message);

                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEntrega')).hide();
                alert(res.message);
                await cargarActividades(document.getElementById('filtroCursoActividad').value);
            } catch (err) {
                alert(err.message);
            } finally {
                btn.disabled = false;
            }
        });
    } catch (err) {
        mostrarErrorGlobal(err.message);
    }
}

async function cargarActividades(idGrupo = '') {
    const data = await consultarAPI('actividades', { id_grupo: idGrupo });
    cacheActividades = data;

    document.getElementById('badgePendientes').textContent = data.pendientes.length;
    document.getElementById('badgeCompletadas').textContent = data.completadas.length;

    const contPend = document.getElementById('contenedorPendientes');
    if (data.pendientes.length === 0) {
        contPend.innerHTML = '<div class="panel-superficie text-center text-muted">No tienes actividades pendientes en esta vista.</div>';
    } else {
        contPend.innerHTML = data.pendientes.map(a => {
            const clase = a.vencida ? 'vencida' : (a.urgente ? 'urgente' : '');
            const etiqueta = a.vencida
                ? '<span class="badge bg-danger">Plazo vencido (se marcará tardía)</span>'
                : (a.urgente ? '<span class="badge bg-warning text-dark">Menos de 48h</span>' : '<span class="badge bg-primary">Pendiente</span>');

            return `
                <div class="item-actividad ${clase}">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <span class="badge-codigo mb-1">${escaparHTML(a.codigo)} - ${escaparHTML(a.curso_nombre)}</span>
                            <h5 class="titulo-tarjeta mt-1 mb-1">${escaparHTML(a.titulo)}</h5>
                            <p class="small text-secondary mb-2">${escaparHTML(a.instrucciones)}</p>
                            <div class="small text-muted">
                                <span class="me-3"><i class="bi bi-calendar-event"></i> Límite: <strong>${formatearFecha(a.fecha_limite)}</strong></span>
                                <span><i class="bi bi-trophy"></i> Valor: <strong>${a.puntaje_maximo} pts</strong></span>
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="mb-2">${etiqueta}</div>
                            <button class="btn btn-primary btn-sm" onclick="abrirModalEntrega(${a.id_actividad}, false)">
                                <i class="bi bi-upload"></i> Realizar entrega
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    const contComp = document.getElementById('contenedorCompletadas');
    if (data.completadas.length === 0) {
        contComp.innerHTML = '<div class="panel-superficie text-center text-muted">Aún no has realizado entregas.</div>';
    } else {
        contComp.innerHTML = data.completadas.map(a => {
            const calificada = a.nota_obtenida !== null;
            return `
                <div class="item-actividad completada">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <span class="badge-codigo mb-1">${escaparHTML(a.codigo)} - ${escaparHTML(a.curso_nombre)}</span>
                            <h5 class="titulo-tarjeta mt-1 mb-1">${escaparHTML(a.titulo)}</h5>
                            <p class="small mb-1"><strong>Tu entrega:</strong> ${escaparHTML(a.contenido_entrega)}</p>
                            <small class="text-muted d-block">Entregado el: ${formatearFecha(a.fecha_entrega)} · Estado: <strong>${escaparHTML(a.estado_entrega)}</strong></small>
                            ${a.observaciones ? `<div class="alert alert-info py-1 px-2 mt-2 mb-0 small"><strong>Retroalimentación:</strong> ${escaparHTML(a.observaciones)}</div>` : ''}
                        </div>
                        <div class="text-end">
                            ${calificada
                                ? `<span class="badge bg-success fs-6 mb-2">Nota: ${a.nota_obtenida} / ${a.puntaje_maximo}</span>`
                                : `<span class="badge bg-secondary mb-2">Pendiente de calificación</span>
                                   <div>
                                       <button class="btn btn-sm btn-secondary" onclick="abrirModalEntrega(${a.id_actividad}, true)">
                                           <i class="bi bi-pencil"></i> Editar entrega
                                       </button>
                                   </div>`
                            }
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }
}

function abrirModalEntrega(idActividad, esEdicion) {
    const lista = esEdicion ? cacheActividades.completadas : cacheActividades.pendientes;
    const act = lista.find(item => Number(item.id_actividad) === Number(idActividad));
    if (!act) return;

    document.getElementById('modalEntregaTitulo').textContent = esEdicion ? `Editar entrega: ${act.titulo}` : `Entregar: ${act.titulo}`;
    document.getElementById('entregaIdActividad').value = act.id_actividad;
    document.getElementById('entregaCursoLabel').textContent = `${act.codigo} - ${act.curso_nombre}`;
    document.getElementById('entregaFechaLimiteLabel').textContent = `Fecha límite: ${formatearFecha(act.fecha_limite)} | Puntaje máximo: ${act.puntaje_maximo}`;
    document.getElementById('entregaInstruccionesLabel').textContent = act.instrucciones;
    document.getElementById('entregaContenido').value = act.contenido_entrega || '';

    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEntrega')).show();
}

// 5. CALIFICACIONES Y PROGRESO ACADÉMICO
async function inicializarCalificaciones() {
    try {
        await poblarSelectCursos('filtroCursoNotas');
        const data = await consultarAPI('calificaciones_progreso');
        cacheCalificaciones = data;
        pintarCalificacionesYProgreso();

        document.getElementById('filtroCursoNotas').addEventListener('change', pintarCalificacionesYProgreso);
    } catch (err) {
        mostrarErrorGlobal(err.message);
    }
}

function pintarCalificacionesYProgreso() {
    const idGrupoFiltro = document.getElementById('filtroCursoNotas')?.value || '';

    const cursosFiltrados = idGrupoFiltro
        ? cacheCalificaciones.progreso_cursos.filter(c => String(c.id_grupo) === String(idGrupoFiltro))
        : cacheCalificaciones.progreso_cursos;

    const actsFiltradas = idGrupoFiltro
        ? cacheCalificaciones.detalle_actividades.filter(a => String(a.id_grupo) === String(idGrupoFiltro))
        : cacheCalificaciones.detalle_actividades;

    // Tarjetas de progreso
    const contProgreso = document.getElementById('resumenProgresoCursos');
    contProgreso.innerHTML = cursosFiltrados.map(c => `
        <div class="col-md-6">
            <div class="panel-superficie h-100">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <span class="badge-codigo">${escaparHTML(c.codigo)} · Grupo ${escaparHTML(c.numero_grupo)}</span>
                        <h5 class="titulo-tarjeta mt-2 mb-0">${escaparHTML(c.curso_nombre)}</h5>
                    </div>
                    <div class="text-end">
                        <span class="small text-muted d-block">Promedio acumulado</span>
                        <strong class="fs-5 text-primary">${c.promedio_curso !== null ? c.promedio_curso + '%' : 'S/N'}</strong>
                    </div>
                </div>
                <div class="mb-2">
                    <div class="d-flex justify-content-between small mb-1">
                        <span>Avance de actividades (${c.entregadas}/${c.total_actividades})</span>
                        <strong>${c.porcentaje_avance}%</strong>
                    </div>
                    <div class="progress">
                        <div class="progress-bar" style="width: ${c.porcentaje_avance}%"></div>
                    </div>
                </div>
                <div class="small text-muted d-flex justify-content-between pt-2 border-top">
                    <span>Puntos acumulados: <strong>${c.puntos_obtenidos} / ${c.puntos_evaluados}</strong></span>
                    <span>Nota final acta: <strong>${c.nota_final !== null ? c.nota_final : 'En curso'}</strong></span>
                </div>
            </div>
        </div>
    `).join('');

    // Tabla de detalle
    const tbody = document.getElementById('tablaCalificaciones');
    if (actsFiltradas.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No hay actividades registradas.</td></tr>';
        return;
    }

    tbody.innerHTML = actsFiltradas.map(a => {
        let estadoBadge = '<span class="estado-etiqueta pendiente">Sin entregar</span>';
        if (a.id_entrega !== null) {
            estadoBadge = a.nota_obtenida !== null
                ? '<span class="estado-etiqueta">Calificada</span>'
                : `<span class="estado-etiqueta pendiente">${escaparHTML(a.estado_entrega)}</span>`;
        }

        return `
            <tr>
                <td><strong>${escaparHTML(a.codigo)}</strong></td>
                <td>${escaparHTML(a.titulo)}</td>
                <td>${estadoBadge}</td>
                <td>${a.puntaje_maximo}</td>
                <td><strong>${a.nota_obtenida !== null ? a.nota_obtenida : '--'}</strong></td>
                <td>${escaparHTML(a.observaciones || 'Sin observaciones')}</td>
            </tr>
        `;
    }).join('');
}

// Inicialización según el submódulo activo
document.addEventListener('DOMContentLoaded', async () => {
    const resumen = await cargarDatosPerfilSidebar();

    if (MODULO_ESTUDIANTE === 'inicio') {
        await inicializarDashboard(resumen);
    } else if (MODULO_ESTUDIANTE === 'cursos') {
        await inicializarCursos();
    } else if (MODULO_ESTUDIANTE === 'materiales') {
        await inicializarMateriales();
    } else if (MODULO_ESTUDIANTE === 'actividades') {
        await inicializarActividades();
    } else if (MODULO_ESTUDIANTE === 'calificaciones') {
        await inicializarCalificaciones();
    }
});