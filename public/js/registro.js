const formRegistro = document.getElementById('formRegistro');
const btnMostrarPasswordReg = document.getElementById('btnMostrarPasswordReg');
const passwordRegistro = document.getElementById('passwordRegistro');
const mensajeRegistro = document.getElementById('mensajeRegistro');
const btnRegistrar = document.getElementById('btnRegistrar');

function mostrarMensajeRegistro(texto, tipo) {
    mensajeRegistro.textContent = texto;
    mensajeRegistro.className = `alert alert-${tipo}`;
}

if (btnMostrarPasswordReg && passwordRegistro) {
    btnMostrarPasswordReg.addEventListener('click', () => {
        const esPassword = passwordRegistro.type === 'password';
        passwordRegistro.type = esPassword ? 'text' : 'password';
        btnMostrarPasswordReg.innerHTML = esPassword
            ? '<i class="bi bi-eye-slash"></i>'
            : '<i class="bi bi-eye"></i>';
    });
}

if (formRegistro) {
    formRegistro.addEventListener('submit', async (e) => {
        e.preventDefault();

        const nombre = document.getElementById('nombreRegistro').value.trim();
        const apellidos = document.getElementById('apellidosRegistro').value.trim();
        const correo = document.getElementById('correoRegistro').value.trim();
        const password = passwordRegistro.value;
        const confirmar = document.getElementById('confirmarPasswordRegistro').value;

        if (!nombre || !apellidos || !correo || !password) {
            mostrarMensajeRegistro('Todos los campos son obligatorios.', 'warning');
            return;
        }

        if (password !== confirmar) {
            mostrarMensajeRegistro('Las contraseñas no coinciden.', 'danger');
            return;
        }

        btnRegistrar.disabled = true;
        btnRegistrar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creando cuenta...';

        try {
            const resp = await fetch('../app/usuarios/registrar.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ nombre, apellidos, correo, password })
            });
            const data = await resp.json();

            if (data.success) {
                mostrarMensajeRegistro(data.message, 'success');
                formRegistro.reset();
                setTimeout(() => {
                    window.location.href = '../index.html';
                }, 1200);
            } else {
                mostrarMensajeRegistro(data.message, 'danger');
            }
        } catch (err) {
            mostrarMensajeRegistro('Error al conectar con el servidor.', 'danger');
        } finally {
            btnRegistrar.disabled = false;
            btnRegistrar.innerHTML = '<i class="bi bi-person-plus-fill"></i> Registrarse';
        }
    });
}