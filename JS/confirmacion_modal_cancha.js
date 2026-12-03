function abrirModalConfirmacionCancha(event, url, nombreCancha) {
    event.preventDefault();

    const modal = document.getElementById('modalConfirmacionCancha');
    const mensaje = document.getElementById('modalMensajeCancha');
    const btnConfirmar = document.getElementById('btnModalConfirmarCancha');

    btnConfirmar.href = url;
    mensaje.innerHTML = `¿Deseas suspender <strong>${nombreCancha}</strong>?`;

    modal.classList.add('activo');
}

function cerrarModalConfirmacionCancha() {
    document.getElementById('modalConfirmacionCancha').classList.remove('activo');
}

window.addEventListener('click', function(e) {
    const modal = document.getElementById('modalConfirmacionCancha');
    if (e.target === modal) {
        cerrarModalConfirmacionCancha();
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarModalConfirmacionCancha();
    }
});
