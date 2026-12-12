let cacheGruposDocente = [];
let cacheEntregasDocente = [];

// Toggle menú móvil
const menuToggleDocente = document.getElementById('menuToggle');
const sidebarDocente = document.getElementById('sidebar');
if (menuToggleDocente && sidebarDocente) {
    menuToggleDocente.addEventListener('click', (e) => {
        e.stopPropagation();
        sidebarDocente.classList.toggle('open');
    });
}

document.addEventListener('click', (event) => {
    if (
        window.innerWidth <= 768 &&
        sidebarDocente &&
        menuToggleDocente &&
        !sidebarDocente.contains(event.target) &&
        !menuToggleDocente.contains(event.target)
    ) {
        sidebarDocente.classList.remove('open');
    }
});

function escDocente(texto) {
    if (typeof GeneralCampus !== 'undefined') {
        return GeneralCampus.escaparHTML(texto);
    }
    return String(texto ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[c]));
}

function fmtFechaDocente(fecha) {
    if (typeof GeneralCampus !== 'undefined') {
        return GeneralCampus.formatearFecha(fecha);
    }
    return fecha || 'Sin fecha';
}

function mostrarErrorDocente(mensaje) {
    if (typeof GeneralCampus !== 'undefined') {
        GeneralCampus.mostrarAlerta('mensajeDocente', mensaje, 'danger');
        return;
    }
    const alerta = document.getElementById('mensajeDocente');
    if (alerta) {
        alerta.textContent = mensaje;
        alerta.className = 'alert alert-danger';
    }
}

async function consultarDocenteAPI(recurso, params = {}, opciones = {}) {
    const query = new URLSearchParams(params).toString();
    const url = query ? `../app/docente/${recurso}.php?${query}` : `../app/docente/${recurso}.php`;
    const resp = await fetch(url, {
        headers: { 'Content-Type': 'application/json', ...(opciones.headers || {}) },
        ...opciones
    });
    const data = await resp.json();
    if (!resp.ok || data.success === false) {
        throw new Error(data.message || 'Error al comunicar con el servidor.');
    }
    return data;
}

async function cargarPerfilDocente() {
    try {
        const resp = await fetch('../app/usuarios/sesion_actual.php');
        if (!resp.ok) return null;
        const data = await resp.json();
        if (!data.autenticado || !data.usuario) return null;

        const nombreCompleto = `${data.usuario.nombre} ${data.usuario.apellidos}`.trim();
        const elNombre = document.getElementById('nombreDocenteSidebar');
        const elCorreo = document.getElementById('correoDocenteSidebar');
        if (elNombre) elNombre.textContent = nombreCompleto;
        if (elCorreo) elCorreo.textContent = data.usuario.correo;

        const saludo = document.getElementById('saludoDocente');
        if (saludo) saludo.textContent = `Bienvenido, ${data.usuario.nombre}`;

        return data.usuario;
    } catch (_) {
        return null;
    }
}

async function poblarSelectGruposDocente(selectId) {
    const select = document.getElementById(selectId);
    if (!select) return;
    const data = await consultarDocenteAPI('cursos', { accion: 'grupos' });
    cacheGruposDocente = data.grupos || [];

    select.innerHTML = '<option value="">Todos mis grupos</option>';
    cacheGruposDocente.forEach((g) => {
        const opt = document.createElement('option');
        opt.value = g.id_grupo;
        opt.textContent = `${g.codigo} - ${g.curso_nombre} (Grupo ${g.numero_grupo})`;
        select.appendChild(opt);
    });
}

// 1. INICIO / DASHBOARD DOCENTE
async function inicializarInicioDocente() {
    try {
        const data = await consultarDocenteAPI('cursos', { accion: 'resumen' });
        const kpis = data.kpis || {};

        const setTxt = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };

        setTxt('kpiGruposDocente', kpis.grupos_asignados ?? 0);
        setTxt('kpiEstudiantesDocente', kpis.estudiantes_matriculados ?? 0);
        setTxt('kpiEntregasPendientes', kpis.entregas_pendientes ?? 0);
        setTxt('kpiActividadesActivas', kpis.actividades_activas ?? 0);

        const contGrupos = document.getElementById('listaGruposResumen');
        if (contGrupos) {
            const grupos = data.grupos || [];
            contGrupos.innerHTML = grupos.length
                ? grupos.map((g) => `
                    <div class="col-md-6">
                        <div class="tarjeta-grupo-docente">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge-grupo-docente">${escDocente(g.codigo)} · G${escDocente(g.numero_grupo)}</span>
                                    <span class="badge-cupo">${escDocente(g.total_matriculados ?? 0)} / ${escDocente(g.cupo_maximo)} estudiantes</span>
                                </div>
                                <h5 class="titulo-docente mb-1">${escDocente(g.curso_nombre)}</h5>
                                <p class="subtitulo-docente mb-2">${escDocente(g.periodo_nombre || '')}</p>
                            </div>
                            <div class="pt-2 border-top d-flex justify-content-between align-items-center small text-muted">
                                <span><i class="bi bi-inbox"></i> ${escDocente(g.pendientes_calificar ?? 0)} por calificar</span>
                                <a href="docente.php?modulo=entregas&id_grupo=${escDocente(g.id_grupo)}" class="btn btn-sm btn-primary">Revisar</a>
                            </div>
                        </div>
                    </div>
                `).join('')
                : '<div class="col-12"><div class="panel-docente text-center text-muted">No tienes grupos asignados en este período.</div></div>';
        }
    } catch (err) {
        mostrarErrorDocente(err.message);
    }
}

// 2. GRUPOS Y ESTUDIANTES
async function inicializarGruposDocente() {
    try {
        const data = await consultarDocenteAPI('cursos', { accion: 'grupos' });
        cacheGruposDocente = data.grupos || [];
        const grid = document.getElementById('gridGruposDocente');
        if (!grid) return;

        grid.innerHTML = cacheGruposDocente.length
            ? cacheGruposDocente.map((g) => `
                <div class="col-md-6 col-xl-4">
                    <article class="tarjeta-grupo-docente">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge-grupo-docente">${escDocente(g.codigo)} · Grupo ${escDocente(g.numero_grupo)}</span>
                                <span class="badge-cupo">${escDocente(g.total_matriculados ?? 0)} / ${escDocente(g.cupo_maximo)}</span>
                            </div>
                            <h5 class="titulo-docente mb-1">${escDocente(g.curso_nombre)}</h5>
                            <p class="small text-secondary mb-2">${escDocente(g.periodo_nombre || '')}</p>
                            <p class="small text-muted mb-3">
                                <i class="bi bi-clock"></i> ${Array.isArray(g.horarios) && g.horarios.length ? escDocente(g.horarios.join(' | ')) : 'Horario por confirmar'}
                            </p>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm w-100" onclick="verEstudiantesGrupo(${g.id_grupo})">
                            <i class="bi bi-people"></i> Ver estudiantes matriculados
                        </button>
                    </article>
                </div>
            `).join('')
            : '<div class="col-12"><div class="panel-docente text-center text-muted">No hay grupos asignados.</div></div>';
    } catch (err) {
        mostrarErrorDocente(err.message);
    }
}

async function verEstudiantesGrupo(idGrupo) {
    try {
        const data = await consultarDocenteAPI('cursos', { accion: 'estudiantes', id_grupo: idGrupo });
        const tbody = document.getElementById('tablaEstudiantesGrupo');
        if (!tbody) return;

        const estudiantes = data.estudiantes || [];
        tbody.innerHTML = estudiantes.length
            ? estudiantes.map((est, i) => `
                <tr>
                    <td>${i + 1}</td>
                    <td><strong>${escDocente(est.nombre_completo || `${est.nombre} ${est.apellidos}`)}</strong></td>
                    <td>${escDocente(est.correo)}</td>
                    <td><span class="badge bg-light text-dark border">${escDocente(est.estado || 'Activa')}</span></td>
                </tr>
            `).join('')
            : '<tr><td colspan="4" class="text-center text-muted py-3">Sin estudiantes matriculados en este grupo.</td></tr>';

        const modalEl = document.getElementById('modalEstudiantesGrupo');
        if (modalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    } catch (err) {
        mostrarErrorDocente(err.message);
    }
}

// 3. MATERIALES DE ESTUDIO
async function inicializarMaterialesDocente() {
    try {
        await poblarSelectGruposDocente('filtroGrupoMaterial');
        await poblarSelectGruposDocente('selectGrupoMaterial');

        const form = document.getElementById('formMaterialDocente');
        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const payload = {
                    accion: 'crear',
                    id_grupo: document.getElementById('selectGrupoMaterial')?.value,
                    titulo: document.getElementById('tituloMaterial')?.value.trim(),
                    descripcion: document.getElementById('descripcionMaterial')?.value.trim(),
                    enlace: document.getElementById('enlaceMaterial')?.value.trim()
                };
                await consultarDocenteAPI('cursos', {}, {
                    method: 'POST',
                    body: JSON.stringify(payload)
                });
                form.reset();
                await cargarMaterialesDocente(document.getElementById('filtroGrupoMaterial')?.value || '');
            });
        }

        const filtro = document.getElementById('filtroGrupoMaterial');
        if (filtro) {
            filtro.addEventListener('change', (e) => cargarMaterialesDocente(e.target.value));
        }

        await cargarMaterialesDocente('');
    } catch (err) {
        mostrarErrorDocente(err.message);
    }
}

async function cargarMaterialesDocente(idGrupo = '') {
    const data = await consultarDocenteAPI('cursos', { accion: 'materiales', id_grupo: idGrupo });
    const cont = document.getElementById('listaMaterialesDocente');
    if (!cont) return;

    const materiales = data.materiales || [];
    cont.innerHTML = materiales.length
        ? materiales.map((m) => `
            <div class="col-md-6">
                <div class="panel-docente h-100 d-flex flex-column justify-content-between">
                    <div>
                        <span class="badge-grupo-docente mb-2">${escDocente(m.codigo)} · G${escDocente(m.numero_grupo)}</span>
                        <h5 class="titulo-docente mb-1">${escDocente(m.titulo)}</h5>
                        <p class="small text-secondary">${escDocente(m.descripcion || 'Sin descripción')}</p>
                    </div>
                    <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                        <small class="text-muted">${fmtFechaDocente(m.fecha_publicacion)}</small>
                        ${m.enlace ? `<a href="${escDocente(m.enlace)}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary">Abrir enlace</a>` : ''}
                    </div>
                </div>
            </div>
        `).join('')
        : '<div class="col-12"><div class="panel-docente text-center text-muted">No hay materiales registrados.</div></div>';
}

// 4. ACTIVIDADES
async function inicializarActividadesDocente() {
    try {
        await poblarSelectGruposDocente('filtroGrupoActividad');
        await poblarSelectGruposDocente('selectGrupoActividad');

        const form = document.getElementById('formActividadDocente');
        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const payload = {
                    id_grupo: document.getElementById('selectGrupoActividad')?.value,
                    titulo: document.getElementById('tituloActividad')?.value.trim(),
                    instrucciones: document.getElementById('instruccionesActividad')?.value.trim(),
                    fecha_limite: document.getElementById('fechaLimiteActividad')?.value,
                    puntaje_maximo: document.getElementById('puntajeActividad')?.value
                };
                await consultarDocenteAPI('actividades', {}, {
                    method: 'POST',
                    body: JSON.stringify(payload)
                });
                form.reset();
                await cargarActividadesDocente(document.getElementById('filtroGrupoActividad')?.value || '');
            });
        }

        const filtro = document.getElementById('filtroGrupoActividad');
        if (filtro) {
            filtro.addEventListener('change', (e) => cargarActividadesDocente(e.target.value));
        }

        await cargarActividadesDocente('');
    } catch (err) {
        mostrarErrorDocente(err.message);
    }
}

async function cargarActividadesDocente(idGrupo = '') {
    const data = await consultarDocenteAPI('actividades', { id_grupo: idGrupo });
    const cont = document.getElementById('listaActividadesDocente');
    if (!cont) return;

    const acts = data.actividades || [];
    cont.innerHTML = acts.length
        ? acts.map((a) => `
            <div class="fila-actividad-docente ${a.activo ? '' : 'inactiva'}">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <span class="badge-grupo-docente">${escDocente(a.codigo)} · G${escDocente(a.numero_grupo)}</span>
                        <h5 class="titulo-docente mt-1 mb-1">${escDocente(a.titulo)}</h5>
                        <p class="small text-secondary mb-2">${escDocente(a.instrucciones)}</p>
                        <small class="text-muted">
                            <i class="bi bi-calendar-event"></i> Límite: <strong>${fmtFechaDocente(a.fecha_limite)}</strong> ·
                            <i class="bi bi-trophy"></i> Valor: <strong>${escDocente(a.puntaje_maximo)} pts</strong> ·
                            Entregas: <strong>${escDocente(a.total_entregas ?? 0)}</strong>
                        </small>
                    </div>
                    <span class="badge ${a.activo ? 'bg-success' : 'bg-secondary'}">${a.activo ? 'Activa' : 'Inactiva'}</span>
                </div>
            </div>
        `).join('')
        : '<div class="panel-docente text-center text-muted">No hay actividades creadas en este filtro.</div>';
}

// 5. ENTREGAS Y CALIFICACIÓN
async function inicializarEntregasDocente() {
    try {
        await poblarSelectGruposDocente('filtroGrupoEntrega');
        const paramsUrl = new URLSearchParams(window.location.search);
        const grupoInicial = paramsUrl.get('id_grupo') || '';
        const filtro = document.getElementById('filtroGrupoEntrega');
        if (filtro && grupoInicial) filtro.value = grupoInicial;

        if (filtro) {
            filtro.addEventListener('change', (e) => cargarEntregasDocente(e.target.value));
        }

        const formCalificar = document.getElementById('formCalificarEntrega');
        if (formCalificar) {
            formCalificar.addEventListener('submit', async (e) => {
                e.preventDefault();
                const payload = {
                    id_entrega: document.getElementById('calificarIdEntrega')?.value,
                    nota_obtenida: document.getElementById('notaEntregaInput')?.value,
                    observaciones: document.getElementById('observacionesEntregaInput')?.value.trim()
                };
                await consultarDocenteAPI('entregas', {}, {
                    method: 'POST',
                    body: JSON.stringify(payload)
                });

                const modalEl = document.getElementById('modalCalificarEntrega');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                }
                await cargarEntregasDocente(document.getElementById('filtroGrupoEntrega')?.value || '');
            });
        }

        await cargarEntregasDocente(grupoInicial);
    } catch (err) {
        mostrarErrorDocente(err.message);
    }
}

async function cargarEntregasDocente(idGrupo = '') {
    const data = await consultarDocenteAPI('entregas', { id_grupo: idGrupo });
    cacheEntregasDocente = data.entregas || [];
    const tbody = document.getElementById('tablaEntregasDocente');
    if (!tbody) return;

    tbody.innerHTML = cacheEntregasDocente.length
        ? cacheEntregasDocente.map((ent) => {
            const calificada = ent.nota_obtenida !== null && ent.nota_obtenida !== undefined;
            const estadoClase = calificada
                ? 'calificada'
                : (String(ent.estado || '').toLowerCase().includes('tard') ? 'tardia' : 'pendiente');

            return `
                <tr>
                    <td><strong>${escDocente(ent.estudiante_nombre)}</strong><br><small class="text-muted">${escDocente(ent.codigo)} · ${escDocente(ent.actividad_titulo)}</small></td>
                    <td>${fmtFechaDocente(ent.fecha_entrega)}</td>
                    <td><div class="caja-entrega-estudiante py-2 px-3">${escDocente(ent.contenido)}</div></td>
                    <td><span class="estado-entrega ${estadoClase}">${calificada ? `Calificada (${escDocente(ent.nota_obtenida)}/${escDocente(ent.puntaje_maximo)})` : escDocente(ent.estado || 'Entregada')}</span></td>
                    <td>
                        <button type="button" class="btn btn-sm btn-primary" onclick="abrirModalCalificar(${ent.id_entrega})">
                            <i class="bi bi-check2-square"></i> ${calificada ? 'Editar nota' : 'Calificar'}
                        </button>
                    </td>
                </tr>
            `;
        }).join('')
        : '<tr><td colspan="5" class="text-center text-muted py-4">No hay entregas registradas para revisar.</td></tr>';
}

function abrirModalCalificar(idEntrega) {
    const ent = cacheEntregasDocente.find((item) => Number(item.id_entrega) === Number(idEntrega));
    if (!ent) return;

    const setVal = (id, v) => {
        const el = document.getElementById(id);
        if (el) el.value = v ?? '';
    };
    const setTxt = (id, v) => {
        const el = document.getElementById(id);
        if (el) el.textContent = v ?? '';
    };

    setVal('calificarIdEntrega', ent.id_entrega);
    setTxt('calificarEstudianteNombre', ent.estudiante_nombre);
    setTxt('calificarActividadTitulo', `${ent.codigo} - ${ent.actividad_titulo} (Máx: ${ent.puntaje_maximo} pts)`);
    setTxt('calificarContenidoEntrega', ent.contenido);
    setVal('notaEntregaInput', ent.nota_obtenida ?? '');
    setVal('observacionesEntregaInput', ent.observaciones ?? '');

    const modalEl = document.getElementById('modalCalificarEntrega');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

// 6. CALIFICACIONES FINALES
async function inicializarCalificacionesDocente() {
    try {
        await poblarSelectGruposDocente('filtroGrupoCalificacion');
        const filtro = document.getElementById('filtroGrupoCalificacion');
        if (filtro) {
            filtro.addEventListener('change', (e) => cargarCalificacionesDocente(e.target.value));
        }

        const formNotaFinal = document.getElementById('formNotaFinalDocente');
        if (formNotaFinal) {
            formNotaFinal.addEventListener('submit', async (e) => {
                e.preventDefault();
                const payload = {
                    id_matricula: document.getElementById('finalIdMatricula')?.value,
                    nota_final: document.getElementById('notaFinalInput')?.value,
                    observaciones: document.getElementById('observacionFinalInput')?.value.trim()
                };
                await consultarDocenteAPI('calificaciones', {}, {
                    method: 'POST',
                    body: JSON.stringify(payload)
                });
                await cargarCalificacionesDocente(document.getElementById('filtroGrupoCalificacion')?.value || '');
            });
        }

        await cargarCalificacionesDocente('');
    } catch (err) {
        mostrarErrorDocente(err.message);
    }
}

async function cargarCalificacionesDocente(idGrupo = '') {
    const data = await consultarDocenteAPI('calificaciones', { id_grupo: idGrupo });
    const tbody = document.getElementById('tablaCalificacionesDocente');
    if (!tbody) return;

    const filas = data.matriculas || [];
    tbody.innerHTML = filas.length
        ? filas.map((f) => `
            <tr>
                <td><strong>${escDocente(f.estudiante_nombre)}</strong><br><small class="text-muted">${escDocente(f.correo)}</small></td>
                <td>${escDocente(f.codigo)} · G${escDocente(f.numero_grupo)}</td>
                <td>${f.promedio_entregas !== null && f.promedio_entregas !== undefined ? escDocente(f.promedio_entregas) : '--'}</td>
                <td><strong class="nota-destacada">${f.nota_final !== null && f.nota_final !== undefined ? escDocente(f.nota_final) : 'Pendiente'}</strong></td>
                <td>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="prepararNotaFinal(${f.id_matricula}, '${escDocente(f.estudiante_nombre)}', '${escDocente(f.nota_final ?? '')}', '${escDocente(f.observaciones ?? '')}')">
                        Registrar nota final
                    </button>
                </td>
            </tr>
        `).join('')
        : '<tr><td colspan="5" class="text-center text-muted py-4">No hay registros de calificaciones.</td></tr>';
}

function prepararNotaFinal(idMatricula, nombre, nota, obs) {
    const setVal = (id, v) => {
        const el = document.getElementById(id);
        if (el) el.value = v ?? '';
    };
    const setTxt = (id, v) => {
        const el = document.getElementById(id);
        if (el) el.textContent = v ?? '';
    };

    setVal('finalIdMatricula', idMatricula);
    setTxt('finalEstudianteLabel', nombre);
    setVal('notaFinalInput', nota);
    setVal('observacionFinalInput', obs);
}

document.addEventListener('DOMContentLoaded', async () => {
    await cargarPerfilDocente();
    const modulo = typeof MODULO_DOCENTE !== 'undefined' ? MODULO_DOCENTE : 'inicio';

    if (modulo === 'inicio') {
        await inicializarInicioDocente();
    } else if (modulo === 'cursos') {
        await inicializarGruposDocente();
    } else if (modulo === 'materiales') {
        await inicializarMaterialesDocente();
    } else if (modulo === 'actividades') {
        await inicializarActividadesDocente();
    } else if (modulo === 'entregas') {
        await inicializarEntregasDocente();
    } else if (modulo === 'calificaciones') {
        await inicializarCalificacionesDocente();
    }
});