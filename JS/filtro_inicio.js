(function () {
    const inputBuscar = document.getElementById('buscarCliente');
    const selectEstado = document.getElementById('filtro-estado-cliente');
    const btnExcel = document.getElementById('btn-excel-inicio');
    const btnPdf = document.getElementById('btn-pdf-inicio');

    function actualizarEnlacesExportacionClientes() {
        const params = new URLSearchParams();
        if (inputBuscar && inputBuscar.value.trim() !== '') {
            params.set('buscar', inputBuscar.value.trim());
        }
        if (selectEstado && selectEstado.value) {
            params.set('f_estado', selectEstado.value);
        }
        const qs = params.toString();
        if (btnExcel) btnExcel.href = '../php/exportar_excel_inicio.php?' + qs;
        if (btnPdf) btnPdf.href = '../php/exportar_pdf_inicio.php?' + qs;
    }

    if (inputBuscar) inputBuscar.addEventListener('input', actualizarEnlacesExportacionClientes);
    if (selectEstado) selectEstado.addEventListener('change', actualizarEnlacesExportacionClientes);

    actualizarEnlacesExportacionClientes();
})();
