const formLogin = document.getElementById('formLogin');
const correoLogin = document.getElementById('correoLogin');
const passwordLogin = document.getElementById('passwordLogin');
const btnMostrarPassword = document.getElementById('btnMostrarPassword');
const btnIniciarSesion = document.getElementById('btnIniciarSesion');
const mensajeLogin = document.getElementById('mensajeLogin');

function mostrarMensaje(texto, tipo) {
    mensajeLogin.textContent = texto;
    mensajeLogin.className = `alert alert-${tipo}`;
}

if (btnMostrarPassword) {
    btnMostrarPassword.addEventListener('click', () => {
        const esPassword = passwordLogin.type === 'password';
        passwordLogin.type = esPassword ? 'text' : 'password';
        btnMostrarPassword.innerHTML = esPassword
            ? '<i class="bi bi-eye-slash"></i>'
            : '<i class="bi bi-eye"></i>';
    });
}

if (formLogin) {
    formLogin.addEventListener('submit', async (e) => {
        e.preventDefault();
        const correo = correoLogin.value.trim();
        const password = passwordLogin.value;

        if (!correo || !password) {
            mostrarMensaje('Por favor, complete todos los campos.', 'warning');
            return;
        }

        btnIniciarSesion.disabled = true;
        btnIniciarSesion.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Verificando...';

        try {
            const resp = await fetch('./app/usuarios/login.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ correoLogin: correo, passwordLogin: password })
            });
            const data = await resp.json();

            if (data.success) {
                mostrarMensaje(data.message, 'success');
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 500);
            } else {
                mostrarMensaje(data.message, 'danger');
            }
        } catch (err) {
            mostrarMensaje('Error al conectar con el servidor.', 'danger');
        } finally {
            btnIniciarSesion.disabled = false;
            btnIniciarSesion.innerHTML = '<i class="bi bi-box-arrow-in-right"></i> Iniciar sesion';
        }
    });
}