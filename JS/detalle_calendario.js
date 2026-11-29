function verDetalleTurno(cancha, jugador, telefono, horario, estado) {
    const modal = document.getElementById('modalDetalleTurno');
    if (!modal) return;

    document.getElementById('modalTurnoCancha').textContent = cancha;
    document.getElementById('modalTurnoHorario').textContent = horario;
    document.getElementById('modalTurnoJugador').textContent = jugador;
    document.getElementById('modalTurnoTelefono').textContent = telefono;

    const badge = document.getElementById('modalTurnoEstado');
    badge.textContent = estado;
    badge.className = 'modal-turno-badge';

    const estLow = String(estado).toLowerCase();
    if (estLow.includes('pendiente')) {
        badge.classList.add('badge-pendiente');
    } else if (estLow.includes('pagado')) {
        badge.classList.add('badge-pagado');
    } else {
        badge.classList.add('badge-confirmado');
    }

    modal.classList.remove('oculto');
}

function cerrarModalDetalleTurno() {
    const modal = document.getElementById('modalDetalleTurno');
    if (modal) {
        modal.classList.add('oculto');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalDetalleTurno');
    const btnX = document.getElementById('btnCerrarModalTurnoX');
    const btnOk = document.getElementById('btnCerrarModalTurno');

    if (btnX) btnX.addEventListener('click', cerrarModalDetalleTurno);
    if (btnOk) btnOk.addEventListener('click', cerrarModalDetalleTurno);

    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                cerrarModalDetalleTurno();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            cerrarModalDetalleTurno();
        }
    });
});
