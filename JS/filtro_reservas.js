document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formFiltrosReservas');
    const inputPeriodo = document.getElementById('inputPeriodo');
    const inputDesde = document.getElementById('f_desde');
    const inputHasta = document.getElementById('f_hasta');
    const selectCancha = document.getElementById('f_cancha');
    const selectEstado = document.getElementById('f_estado');
    const pills = document.querySelectorAll('.pill-periodo');
    const btnPdf = document.querySelector('.btn-pdf');
    const btnExcel = document.querySelector('.btn-excel');

    function formatearFechaLocal(fecha) {
        const anio = fecha.getFullYear();
        const mes = String(fecha.getMonth() + 1).padStart(2, '0');
        const dia = String(fecha.getDate()).padStart(2, '0');
        return `${anio}-${mes}-${dia}`;
    }

    function activarPill(nombre) {
        pills.forEach(p => {
            p.classList.toggle('activo', p.dataset.periodo === nombre);
        });
        if (inputPeriodo) inputPeriodo.value = nombre;
    }

    function actualizarEnlacesExportacion() {
        const params = new URLSearchParams({
            periodo: inputPeriodo ? inputPeriodo.value : '',
            f_desde: inputDesde ? inputDesde.value : '',
            f_hasta: inputHasta ? inputHasta.value : '',
            f_cancha: selectCancha ? selectCancha.value : '',
            f_estado: selectEstado ? selectEstado.value : ''
        });
        if (btnPdf) btnPdf.href = '../php/exportar_pdf_reservas.php?' + params.toString();
        if (btnExcel) btnExcel.href = '../php/exportar_excel_reservas.php?' + params.toString();
    }

    pills.forEach(pill => {
        pill.addEventListener('click', function () {
            const tipo = this.dataset.periodo;
            const hoy = new Date();

            if (tipo === 'personalizado') {
                activarPill('personalizado');
                actualizarEnlacesExportacion();
                if (inputDesde) inputDesde.focus();
                return;
            }

            if (tipo === 'hoy') {
                const hoyStr = formatearFechaLocal(hoy);
                if (inputDesde) inputDesde.value = hoyStr;
                if (inputHasta) inputHasta.value = hoyStr;
            } else if (tipo === 'semana') {
                const diaSemana = hoy.getDay(); // 0 (Dom) a 6 (Sáb)
                const diffLunes = diaSemana === 0 ? -6 : 1 - diaSemana;
                const lunes = new Date(hoy.getFullYear(), hoy.getMonth(), hoy.getDate() + diffLunes);
                const domingo = new Date(lunes.getFullYear(), lunes.getMonth(), lunes.getDate() + 6);

                if (inputDesde) inputDesde.value = formatearFechaLocal(lunes);
                if (inputHasta) inputHasta.value = formatearFechaLocal(domingo);
            } else if (tipo === 'mes') {
                const primerDia = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
                const ultimoDia = new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0);

                if (inputDesde) inputDesde.value = formatearFechaLocal(primerDia);
                if (inputHasta) inputHasta.value = formatearFechaLocal(ultimoDia);
            }

            activarPill(tipo);
            actualizarEnlacesExportacion();
            if (form) form.submit();
        });
    });

    [inputDesde, inputHasta].forEach(campo => {
        if (campo) {
            campo.addEventListener('change', function () {
                activarPill('personalizado');
                actualizarEnlacesExportacion();
            });
        }
    });

    [selectCancha, selectEstado].forEach(select => {
        if (select) {
            select.addEventListener('change', actualizarEnlacesExportacion);
        }
    });

    // --- BARRA DE SCROLL HORIZONTAL PERMANENTE ---
    const tablaWrapper = document.getElementById('tablaReservasWrapper');
    const scrollTrack = document.getElementById('scrollTrackReservas');
    const scrollThumb = document.getElementById('scrollThumbReservas');

    if (tablaWrapper && scrollTrack && scrollThumb) {
        function actualizarBarraScroll() {
            const anchoVisible = tablaWrapper.clientWidth;
            const anchoTotal = tablaWrapper.scrollWidth;

            if (anchoTotal <= anchoVisible + 1) {
                scrollTrack.style.display = 'none';
                tablaWrapper.classList.remove('con-scroll-activo');
                return;
            }

            scrollTrack.style.display = 'block';
            tablaWrapper.classList.add('con-scroll-activo');

            const porcentajeAncho = (anchoVisible / anchoTotal) * 100;
            const porcentajePosicion = (tablaWrapper.scrollLeft / anchoTotal) * 100;

            scrollThumb.style.width = porcentajeAncho + '%';
            scrollThumb.style.left = porcentajePosicion + '%';
        }

        tablaWrapper.addEventListener('scroll', actualizarBarraScroll);
        window.addEventListener('resize', actualizarBarraScroll);
        actualizarBarraScroll();

        let arrastrando = false;
        let inicioX = 0;
        let scrollInicial = 0;

        scrollThumb.addEventListener('pointerdown', function (e) {
            arrastrando = true;
            inicioX = e.clientX;
            scrollInicial = tablaWrapper.scrollLeft;
            scrollThumb.setPointerCapture(e.pointerId);
            e.preventDefault();
        });

        scrollThumb.addEventListener('pointermove', function (e) {
            if (!arrastrando) return;
            const deltaX = e.clientX - inicioX;
            const proporcion = tablaWrapper.scrollWidth / scrollTrack.clientWidth;
            tablaWrapper.scrollLeft = scrollInicial + (deltaX * proporcion);
        });

        scrollThumb.addEventListener('pointerup', function (e) {
            arrastrando = false;
            scrollThumb.releasePointerCapture(e.pointerId);
        });

        scrollTrack.addEventListener('click', function (e) {
            if (e.target === scrollThumb) return;
            const rect = scrollTrack.getBoundingClientRect();
            const clicX = e.clientX - rect.left;
            const porcentajeClic = clicX / rect.width;
            tablaWrapper.scrollLeft = (porcentajeClic * tablaWrapper.scrollWidth) - (tablaWrapper.clientWidth / 2);
        });
    }
});
