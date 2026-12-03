document.addEventListener('DOMContentLoaded', function () {
    const formPago = document.getElementById('formPago');

    if (formPago) {
        formPago.addEventListener('submit', function (e) {
            e.preventDefault();

            const selectReserva = document.getElementById('id_reserva');
            const selectMetodo = document.getElementById('metodo');
            const monto = parseFloat(document.getElementById('monto_resultado').value);

            if (!selectReserva.value || isNaN(monto) || monto <= 0) {
                alert("Error: debes seleccionar una reserva válida antes de confirmar.");
                return;
            }

            const nombreCliente = selectReserva.options[selectReserva.selectedIndex].text.trim();
            const metodoTexto = selectMetodo.value || 'No especificado';

            abrirModalConfirmarPago(nombreCliente, metodoTexto, monto.toFixed(2));
        });
    }
});

function abrirModalConfirmarPago(nombreCliente, metodo, monto) {
    const modal = document.getElementById('modalConfirmacionPagos');
    const header = document.getElementById('modalPagosHeader');
    const titulo = document.getElementById('modalPagosTituloTexto');
    const icono = document.getElementById('modalPagosIcono');
    const mensaje = document.getElementById('modalPagosMensaje');
    const submensaje = document.getElementById('modalPagosSubmensaje');
    const btnConfirmar = document.getElementById('btnModalPagosConfirmar');

    header.className = 'modal-pagos-header';
    titulo.textContent = 'CONFIRMAR REGISTRO DE PAGO';
    icono.className = 'fas fa-check-circle';

    mensaje.innerHTML = `¿Confirmar el pago de <strong>$${monto}</strong> (${metodo}) para <strong>${nombreCliente}</strong>?`;
    submensaje.textContent = "Al aceptar, la reserva pasará automáticamente a estado 'Pagado'.";

    btnConfirmar.textContent = 'Sí, confirmar pago';
    btnConfirmar.className = 'btn-modal-confirmar accion-confirmar-pago';
    btnConfirmar.href = '#';

    btnConfirmar.onclick = function (e) {
        e.preventDefault();
        cerrarModalConfirmacionPagos();
        document.getElementById('formPago').submit();
    };

    modal.classList.add('activo');
}

function abrirModalAnularPago(event, url, nombreCliente, monto) {
    event.preventDefault();

    const modal = document.getElementById('modalConfirmacionPagos');
    const header = document.getElementById('modalPagosHeader');
    const titulo = document.getElementById('modalPagosTituloTexto');
    const icono = document.getElementById('modalPagosIcono');
    const mensaje = document.getElementById('modalPagosMensaje');
    const submensaje = document.getElementById('modalPagosSubmensaje');
    const btnConfirmar = document.getElementById('btnModalPagosConfirmar');

    header.className = 'modal-pagos-header';
    titulo.textContent = 'ANULAR PAGO';
    icono.className = 'fas fa-exclamation-triangle';

    mensaje.innerHTML = `¿Deseas anular el pago de <strong>$${monto}</strong> de <strong>${nombreCliente}</strong>?`;
    submensaje.textContent = 'El movimiento quedará marcado como anulado y la reserva volverá a estar pendiente.';

    btnConfirmar.textContent = 'Sí, anular pago';
    btnConfirmar.className = 'btn-modal-confirmar accion-anular-pago';
    btnConfirmar.href = url;
    btnConfirmar.onclick = null;

    modal.classList.add('activo');
}

function cerrarModalConfirmacionPagos() {
    const modal = document.getElementById('modalConfirmacionPagos');
    if (modal) {
        modal.classList.remove('activo');
    }
}

window.addEventListener('click', function (e) {
    const modal = document.getElementById('modalConfirmacionPagos');
    if (e.target === modal) {
        cerrarModalConfirmacionPagos();
    }
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        cerrarModalConfirmacionPagos();
    }
});
