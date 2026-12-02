function abrirModalConfirmacionPersonal(event, url, tipo, nombreUsuario) {
    event.preventDefault();

    const modal = document.getElementById('modalConfirmacionPersonal');
    const titulo = document.getElementById('modalTituloTexto');
    const icono = document.getElementById('modalIcono');
    const mensaje = document.getElementById('modalMensaje');
    const submensaje = document.getElementById('modalSubmensaje');
    const btnConfirmar = document.getElementById('btnModalConfirmar');

    btnConfirmar.href = url;
    btnConfirmar.className = 'btn-modal-confirmar';

    if (tipo === 'suspender') {
        titulo.textContent = 'SUSPENDER EMPLEADO';
        icono.className = 'fas fa-user-slash';
        mensaje.innerHTML = `¿Estás seguro de suspender a <strong>${nombreUsuario}</strong>?`;
        submensaje.textContent = 'El empleado perderá acceso al sistema pero se conservará su registro.';
        btnConfirmar.textContent = 'Sí, suspender';
        btnConfirmar.classList.add('accion-suspender');
    } else if (tipo === 'reactivar') {
        titulo.textContent = 'REACTIVAR EMPLEADO';
        icono.className = 'fas fa-user-check';
        mensaje.innerHTML = `¿Deseas restaurar el acceso a <strong>${nombreUsuario}</strong>?`;
        submensaje.textContent = 'El empleado volverá a poder iniciar sesión en el sistema.';
        btnConfirmar.textContent = 'Sí, reactivar';
        btnConfirmar.classList.add('accion-reactivar');
    } else if (tipo === 'resetear') {
        titulo.textContent = 'RESETEAR CONTRASEÑA';
        icono.className = 'fas fa-key';
        mensaje.innerHTML = `¿Seguro que querés resetear la clave de <strong>${nombreUsuario}</strong> a <strong>1234</strong>?`;
        submensaje.textContent = 'El empleado deberá usar 1234 en su próximo inicio de sesión.';
        btnConfirmar.textContent = 'Sí, resetear clave';
        btnConfirmar.classList.add('accion-resetear');
    }

    modal.classList.add('activo');
}

function cerrarModalConfirmacionPersonal() {
    document.getElementById('modalConfirmacionPersonal').classList.remove('activo');
}

window.addEventListener('click', function(e) {
    const modal = document.getElementById('modalConfirmacionPersonal');
    if (e.target === modal) {
        cerrarModalConfirmacionPersonal();
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarModalConfirmacionPersonal();
    }
});
