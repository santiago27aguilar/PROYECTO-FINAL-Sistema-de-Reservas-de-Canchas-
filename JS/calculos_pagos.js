function mostrarOpciones(){
    let seleccion = document.getElementById("metodo").value;

    let divAlias = document.getElementById("seccion_alias");

    if (divAlias) {
        if (seleccion === "Transferencia") {
            divAlias.style.display = "block";
        } else {
            divAlias.style.display = "none";
        }
    }
}

document.addEventListener('change',function(e){

    if(e.target && e.target.name === 'id_reserva'){
        const selectedOption = e.target.options[e.target.selectedIndex];

        const precio = parseFloat(selectedOption.getAttribute('data-precio'));
        const horasTotales = parseFloat(selectedOption.getAttribute('data-horas')); 

        if(!isNaN(precio) && !isNaN(horasTotales)){
            document.getElementById('precio_display').innerText = precio.toFixed(2);
            document.getElementById('horas_display').innerText = Math.floor(horasTotales);

            const total = (precio * horasTotales).toFixed(2);
            document.getElementById('monto_visual').innerText = total;
            document.getElementById('monto_resultado').value = total;
        } else {
            document.getElementById('precio_display').innerText = "0.00";
            document.getElementById('horas_display').innerText = "0";
            document.getElementById('monto_visual').innerText = "0.00";
            document.getElementById('monto_resultado').value = "";
        }
    }
});

document.addEventListener('DOMContentLoaded', function(){
    const metodoSelect = document.getElementById('metodo');
    if(metodoSelect){
        metodoSelect.addEventListener('change', mostrarOpciones);
    }

    mostrarOpciones();
});

const inputBuscarPago = document.getElementById('buscarPago');
if (inputBuscarPago) {
    inputBuscarPago.addEventListener('keyup', function() {
        const texto = this.value.toLowerCase();
        const filas = document.querySelectorAll('table tr');

        filas.forEach((fila, indice)=>{
            if (indice === 0) return;
            const contenidoFila = fila.textContent.toLocaleLowerCase();
            fila.style.display = contenidoFila.includes(texto) ? '' : 'none';
        });
    });
}
