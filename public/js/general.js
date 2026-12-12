const GeneralCampus = (() => {
    function escaparHTML(texto) {
        return String(texto ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char]));
    }

    function formatearFecha(fechaStr, incluirHora = true) {
        if (!fechaStr) return 'Sin fecha';
        const normalizada = String(fechaStr).includes('T')
            ? fechaStr
            : String(fechaStr).replace(' ', 'T');
        const fecha = new Date(normalizada);
        if (Number.isNaN(fecha.getTime())) return String(fechaStr);

        const opciones = {
            year: 'numeric',
            month: 'short',
            day: '2-digit'
        };
        if (incluirHora) {
            opciones.hour = '2-digit';
            opciones.minute = '2-digit';
        }
        return fecha.toLocaleString('es-CR', opciones);
    }

    function mostrarAlerta(contenedorId, mensaje, tipo = 'info') {
        const el = document.getElementById(contenedorId);
        if (!el) return;
        el.textContent = mensaje;
        el.className = `alert alert-${tipo}`;
        el.classList.remove('d-none');
    }

    function ocultarAlerta(contenedorId) {
        const el = document.getElementById(contenedorId);
        if (!el) return;
        el.classList.add('d-none');
        el.textContent = '';
    }

    async function peticionJSON(url, opciones = {}) {
        const config = {
            headers: {
                'Content-Type': 'application/json',
                ...(opciones.headers || {})
            },
            ...opciones
        };
        const resp = await fetch(url, config);
        const data = await resp.json();
        if (!resp.ok || data.success === false) {
            throw new Error(data.message || `Error HTTP ${resp.status}`);
        }
        return data;
    }

    async function obtenerSesionActual(rutaRelativa = '../app/usuarios/sesion_actual.php') {
        try {
            const resp = await fetch(rutaRelativa);
            if (!resp.ok) return null;
            const data = await resp.json();
            return data.autenticado ? data.usuario : null;
        } catch (_) {
            return null;
        }
    }

    async function cerrarSesion(rutaLogout = '../app/usuarios/logout.php', destinoLogin = '../index.html') {
        try {
            await fetch(rutaLogout, { method: 'POST' });
        } finally {
            window.location.href = destinoLogin;
        }
    }

    function inicializarEnlacesLogout() {
        document.querySelectorAll('[data-logout="true"], .cerrar-sesion a').forEach((enlace) => {
            enlace.addEventListener('click', (e) => {
                e.preventDefault();
                cerrarSesion();
            });
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        inicializarEnlacesLogout();
    });

    return {
        escaparHTML,
        formatearFecha,
        mostrarAlerta,
        ocultarAlerta,
        peticionJSON,
        obtenerSesionActual,
        cerrarSesion
    };
})();