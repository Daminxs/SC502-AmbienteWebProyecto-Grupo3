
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
        // Si aún no se expone sesion_actual.php en alguna prueba aislada, no bloquea la vista
    }
}

document.addEventListener('DOMContentLoaded', () => {
    cargarDatosAdministrador();
});