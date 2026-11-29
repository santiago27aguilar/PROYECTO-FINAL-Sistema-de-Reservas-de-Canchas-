(function () {
    const formFiltros = document.getElementById('formFiltros');
    const btnPersonalizado = document.getElementById('btn-rapido-personalizado-pagos');
    const inputRapido = document.getElementById('input-rapido-pagos');
    const inputDesde = document.getElementById('input-fecha-desde');
    const inputHasta = document.getElementById('input-fecha-hasta');
    const inputBuscar = document.getElementById('buscarPago');
    const selectEstado = document.getElementById('filtro-estado-pago');
    const selectMetodo = document.getElementById('filtro-metodo-pago');
    const btnExcel = document.getElementById('btn-excel-pagos');
    const btnPdf = document.getElementById('btn-pdf-pagos');

    function actualizarEnlacesExportacion() {
        const params = new URLSearchParams();
        if (inputBuscar && inputBuscar.value.trim() !== '') params.set('buscar', inputBuscar.value.trim());
        if (selectEstado && selectEstado.value) params.set('f_estado', selectEstado.value);
        if (selectMetodo && selectMetodo.value) params.set('f_metodo', selectMetodo.value);
        if (inputDesde && inputDesde.value) params.set('f_desde', inputDesde.value);
        if (inputHasta && inputHasta.value) params.set('f_hasta', inputHasta.value);
        if (inputRapido && inputRapido.value) params.set('rapido', inputRapido.value);

        const qs = params.toString();
        if (btnExcel) btnExcel.href = '../php/exportar_excel_pagos.php?' + qs;
        if (btnPdf) btnPdf.href = '../php/exportar_pdf_pagos.php?' + qs;
    }

    if (btnPersonalizado) {
        btnPersonalizado.addEventListener('click', function () {
            if (inputRapido) inputRapido.value = 'personalizado';
            document.querySelectorAll('.btn-rapido').forEach(b => b.classList.remove('activo'));
            btnPersonalizado.classList.add('activo');
            actualizarEnlacesExportacion();
            if (inputDesde) inputDesde.focus();
        });
    }

    if (inputBuscar) inputBuscar.addEventListener('input', actualizarEnlacesExportacion);
    if (selectEstado) selectEstado.addEventListener('change', actualizarEnlacesExportacion);
    if (selectMetodo) selectMetodo.addEventListener('change', actualizarEnlacesExportacion);

    if (inputDesde) {
        inputDesde.addEventListener('change', function () {
            if (inputRapido) inputRapido.value = 'personalizado';
            actualizarEnlacesExportacion();
            if (formFiltros) formFiltros.submit();
        });
    }

    if (inputHasta) {
        inputHasta.addEventListener('change', function () {
            if (inputRapido) inputRapido.value = 'personalizado';
            actualizarEnlacesExportacion();
            if (formFiltros) formFiltros.submit();
        });
    }

    actualizarEnlacesExportacion();
})();
