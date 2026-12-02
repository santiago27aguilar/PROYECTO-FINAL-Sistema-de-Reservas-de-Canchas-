function abrirModalConfirmacion(event, url, tipo, nombreCliente) {
    event.preventDefault();

    const modal = document.getElementById('modalConfirmacion');
    const titulo = document.getElementById('modalTituloTexto');
    const icono = document.getElementById('modalIcono');
    const mensaje = document.getElementById('modalMensaje');
    const submensaje = document.getElementById('modalSubmensaje');
    const btnConfirmar = document.getElementById('btnModalConfirmar');

    btnConfirmar.href = url;
    btnConfirmar.className = 'btn-modal-confirmar';

    if (tipo === 'suspender') {
        titulo.textContent = 'SUSPENDER CLIENTE';
        icono.className = 'fas fa-user-slash';
        mensaje.innerHTML = `¿Deseas suspender a <strong>${nombreCliente}</strong>?`;
        submensaje.textContent = 'El cliente pasará a estado inactivo pero se conservará su historial.';
        btnConfirmar.textContent = 'Sí, suspender';
        btnConfirmar.classList.add('accion-suspender');
    } else {
        titulo.textContent = 'REACTIVAR CLIENTE';
        icono.className = 'fas fa-user-check';
        mensaje.innerHTML = `¿Deseas restaurar a <strong>${nombreCliente}</strong>?`;
        submensaje.textContent = 'El cliente volverá a figurar en el listado de activos.';
        btnConfirmar.textContent = 'Sí, reactivar';
        btnConfirmar.classList.add('accion-reactivar');
    }

    modal.classList.add('activo');
}

function cerrarModalConfirmacion() {
    document.getElementById('modalConfirmacion').classList.remove('activo');
}

window.addEventListener('click', function(e) {
    const modal = document.getElementById('modalConfirmacion');
    if (e.target === modal) {
        cerrarModalConfirmacion();
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarModalConfirmacion();
    }
});
