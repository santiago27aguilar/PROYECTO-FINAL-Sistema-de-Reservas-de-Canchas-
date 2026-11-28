<?php
session_start();
if (!isset($_SESSION['id_cliente'])) {
    header("Location: login_cliente.php");
    exit();
}

include '../php/conexion.php';

$nombre_cliente = $_SESSION['cliente_nombre'];
$fecha_hoy = date('Y-m-d');

// --- LÓGICA DEL CALENDARIO DE DISPONIBILIDAD PARA EL CLIENTE ---
$fecha_raw = isset($_GET['fecha']) ? trim($_GET['fecha']) : $fecha_hoy;
$ts_fecha = strtotime($fecha_raw);
$fecha_seleccionada = ($ts_fecha !== false && date('Y-m-d', $ts_fecha) >= $fecha_hoy)
    ? date('Y-m-d', $ts_fecha)
    : $fecha_hoy;

$ts_actual = strtotime($fecha_seleccionada);
$fecha_anterior = date('Y-m-d', strtotime('-1 day', $ts_actual));
$fecha_siguiente = date('Y-m-d', strtotime('+1 day', $ts_actual));
$puede_retroceder = ($fecha_anterior >= $fecha_hoy);

$dias_es = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$meses_es = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
];
$fecha_legible = $dias_es[(int)date('w', $ts_actual)] . ', ' . (int)date('j', $ts_actual) . ' de ' . $meses_es[(int)date('n', $ts_actual)] . ' ' . date('Y', $ts_actual);

$filtro_categoria = isset($_GET['categoria']) ? trim($_GET['categoria']) : 'Todas';
$categorias_validas = ['Futbol 5', 'Futbol 7', 'Padel', 'Todas'];
if (!in_array($filtro_categoria, $categorias_validas, true)) {
    $filtro_categoria = 'Todas';
}

$query_canchas = "SELECT idcancha, tipo_cancha, precio_hora FROM cancha ";
if ($filtro_categoria !== 'Todas') {
    $query_canchas .= "WHERE tipo_cancha LIKE :categoria ";
}
$query_canchas .= "ORDER BY idcancha ASC";

$canchas_stmt = $conexion->prepare($query_canchas);
if ($filtro_categoria !== 'Todas') {
    $canchas_stmt->execute([':categoria' => "%$filtro_categoria%"]);
} else {
    $canchas_stmt->execute();
}
$canchas = $canchas_stmt->fetchAll(PDO::FETCH_ASSOC);

$sql_reservas = "SELECT r.cancha_idcancha, r.hora_inicio, r.hora_fin, r.estado 
                 FROM reservas r 
                 WHERE DATE(r.hora_inicio) = :fecha";
$reservas_stmt = $conexion->prepare($sql_reservas);
$reservas_stmt->execute([':fecha' => $fecha_seleccionada]);
$reservas_dia = $reservas_stmt->fetchAll(PDO::FETCH_ASSOC);

$matriz_reservas = [];
foreach ($reservas_dia as $reserva) {
    if (strtolower((string)($reserva['estado'] ?? '')) === 'cancelado') {
        continue;
    }

    $hora_inicio = (int)date('H', strtotime($reserva['hora_inicio']));
    $hora_fin = (int)date('H', strtotime($reserva['hora_fin']));
    $duracion = $hora_fin - $hora_inicio; 
    if ($duracion <= 0) $duracion += 24; 
    if ($duracion > 6) $duracion = 1;
    
    $matriz_reservas[(int)$reserva['cancha_idcancha']][$hora_inicio] = 'ocupado';
    
    for ($paso = 1; $paso < $duracion; $paso++) {
        $hora_sig = ($hora_inicio + $paso) % 24;
        $matriz_reservas[(int)$reserva['cancha_idcancha']][$hora_sig] = 'bloque_continuacion';
    }
}

$horario_apertura = 14; 
$horario_cierre = 24; 

$horas_dia = [];
$horas_tarde = [];
$horas_noche = [];

for ($h = $horario_apertura; $h <= $horario_cierre; $h++) {
    $h_real = ($h == 24) ? 0 : $h;
    $item = [
        'real' => $h_real,
        'texto' => str_pad($h_real, 2, '0', STR_PAD_LEFT) . ':00'
    ];
    $horas_dia[] = $item;

    if ($h >= 14 && $h <= 18) {
        $horas_tarde[] = $item;
    } else {
        $horas_noche[] = $item;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservar Cancha - Planeta de Futbol</title>
    <?php include 'head_comun.php'; ?>
    <link rel="stylesheet" href="../css/estilos_cliente.css?v=3">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
 
<div class="contenedor-principal">

    <div class="reserva-card">

        <?php if (isset($_GET['reserva']) && $_GET['reserva'] == 'ok'): ?>
            <?php 
                $num = "5493814152422"; 
                $texto = rawurlencode("¡Hola! Soy $nombre_cliente. Acabo de solicitar un turno en la web. Te adjunto el comprobante de pago para confirmarlo.");
            ?>
            <div class="mensaje-exito">
                <div class="mensaje-exito-contenido">
                    <div class="mensaje-exito-texto">
                        <h3>¡Pre-Reserva realizada con Éxito!</h3>
                        <p class="estado-pago">ESTADO: PAGO PENDIENTE</p>
                        
                        <p class="info-sena">
                            Para <strong>confirmar tu turno definitivamente</strong>, transfiere el monto de la seña (50%) enviando el comprobante.
                            <br>
                            <span class="texto-saldo">El monto restante lo podés abonar en efectivo o continuar pagando con transferencia en el complejo.</span>
                        </p>
                        
                        <p class="info-alias">Si realizas el pago manual, el Alias es: <span class="alias-destacado">planeta.futbol.padel</span></p>

                        <div>
                            <a href="https://api.whatsapp.com/send?phone=<?php echo $num; ?>&text=<?php echo $texto; ?>" target="_blank" class="btn-whatsapp"> <i class="fab fa-whatsapp"></i> Contactar</a>
                        </div>
                    </div>

                    <div class="mensaje-exito-qr">
                        <p class="qr-titulo"><i class="fas fa-qrcode"></i> Escaneá para señar</p>
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=https://link.mercadopago.com.ar/planetafutbol" alt="QR Mercado Pago" class="qr-img">
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="mensaje-error">
                <?php if ($_GET['error'] == 'ocupado'): ?>
                    <h3>¡Horario Ocupado!</h3>
                    <p>El horario ya se encuentra reservado. Por favor, elige otra hora u otra cancha.</p>
                <?php elseif ($_GET['error'] == 'fecha_pasada'): ?>
                    <h3>¡Fecha Inválida! o ¡Fuera de Horario!</h3>
                    <p>No podés reservar un turno en una fecha u hora que ya pasó. Elige una fecha futura o cambia de horario.</p>
                <?php elseif ($_GET['error'] == 'fuera_horario'): ?>
                    <h3>¡Fuera de Horario!</h3>
                    <p>El horario seleccionado está fuera de nuestro rango de atención (14:00 a 00:00 hs).</p>
                <?php elseif ($_GET['error'] == 'duracion_invalida'): ?>
                    <h3>¡Duración Incorrecta!</h3>
                    <p>Los turnos solo pueden ser en bloques de 1 hora o 2 horas. Por favor, ajustá la duración.</p>
                <?php else: ?>
                    <h3>¡Error Inesperado!</h3>
                    <p>Ocurrió un problema al intentar procesar tu reserva. Volvé a intentarlo.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="seccion-disponibilidad">
            <h3 class="titulo-disponibilidad">ESTADO DE LAS CANCHAS</h3>
            <p class="subtitulo-disponibilidad">Consultá la disponibilidad horaria antes de reservar</p>

            <div class="fecha-legible-banner">
                <i class="far fa-calendar-check"></i> <?php echo htmlspecialchars($fecha_legible); ?>
            </div>

            <form method="GET" class="controles-calendario">
                <div class="control-fecha-grupo">
                    <?php if ($puede_retroceder): ?>
                        <a href="cliente.php?fecha=<?php echo urlencode($fecha_anterior); ?>&categoria=<?php echo urlencode($filtro_categoria); ?>" class="btn-nav-dia">
                            <i class="fas fa-chevron-left"></i> Anterior
                        </a>
                    <?php else: ?>
                        <span class="btn-nav-dia deshabilitado">
                            <i class="fas fa-chevron-left"></i> Anterior
                        </span>
                    <?php endif; ?>

                    <div class="control-fecha-cliente">
                        <label for="fecha_disp">Fecha:</label>
                        <input type="date" id="fecha_disp" name="fecha" value="<?php echo htmlspecialchars($fecha_seleccionada); ?>" min="<?php echo $fecha_hoy; ?>" onchange="this.form.submit()">
                    </div>

                    <?php if ($fecha_seleccionada !== $fecha_hoy): ?>
                        <a href="cliente.php?fecha=<?php echo urlencode($fecha_hoy); ?>&categoria=<?php echo urlencode($filtro_categoria); ?>" class="btn-hoy-dia">
                            Hoy
                        </a>
                    <?php endif; ?>

                    <a href="cliente.php?fecha=<?php echo urlencode($fecha_siguiente); ?>&categoria=<?php echo urlencode($filtro_categoria); ?>" class="btn-nav-dia">
                        Siguiente <i class="fas fa-chevron-right"></i>
                    </a>
                </div>

                <div class="tabs-canchas">
                    <input type="hidden" name="categoria" id="input_categoria" value="<?php echo htmlspecialchars($filtro_categoria); ?>">
                    <button type="button" class="tab-btn <?php echo ($filtro_categoria == 'Futbol 5') ? 'activo' : ''; ?>" onclick="cambiarCategoria('Futbol 5')">Fútbol 5</button>
                    <button type="button" class="tab-btn <?php echo ($filtro_categoria == 'Futbol 7') ? 'activo' : ''; ?>" onclick="cambiarCategoria('Futbol 7')">Fútbol 7</button>
                    <button type="button" class="tab-btn <?php echo ($filtro_categoria == 'Padel') ? 'activo' : ''; ?>" onclick="cambiarCategoria('Padel')">Pádel</button>
                    <button type="button" class="tab-btn <?php echo ($filtro_categoria == 'Todas') ? 'activo' : ''; ?>" onclick="cambiarCategoria('Todas')">Ver Todas</button>
                </div>
            </form>

            <div class="leyenda-cliente">
                <span class="leyenda-item"><span class="punto-leyenda punto-libre"></span> Disponible</span>
                <span class="leyenda-item"><span class="punto-leyenda punto-ocupado"></span> Reservado</span>
            </div>

            <?php if (empty($canchas)): ?>
                <div class="sin-canchas-aviso">No hay canchas registradas en esta categoría.</div>
            <?php else: ?>

                <!-- VISTA ESCRITORIO: TABLA -->
                <div class="vista-escritorio-cliente table-responsive-wrapper">
                    <table class="tabla-moderna tabla-calendario">
                        <thead>
                            <tr>
                                <th class="celda-header"><i class="far fa-clock"></i> Hora</th>
                                <?php foreach ($canchas as $cancha): ?>
                                    <th class="celda-header"><?php echo htmlspecialchars($cancha['tipo_cancha']); ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($horas_dia as $hd): ?>
                                <?php 
                                    $hora_real = $hd['real'];
                                    $texto_hora = $hd['texto'];
                                ?>
                                <tr>
                                    <td class="celda-hora"><strong><?php echo $texto_hora; ?></strong></td>

                                    <?php foreach ($canchas as $cancha): ?>
                                        <?php 
                                            $idcancha = (int)$cancha['idcancha'];
                                            
                                            if (isset($matriz_reservas[$idcancha][$hora_real])) {
                                                echo "<td class='celda-ocupado'>";
                                                echo "<strong>Ocupado</strong>";
                                                echo "</td>";
                                            } else {
                                                echo "<td class='celda-vacia'>";
                                                echo "<button type='button' class='btn-celda-libre' onclick=\"seleccionarTurnoDesdeCalendario('{$idcancha}', '{$fecha_seleccionada}', '{$texto_hora}')\" title='Seleccionar este turno'>";
                                                echo "<i class='fas fa-check-circle'></i> Libre";
                                                echo "</button>";
                                                echo "</td>";
                                            }
                                        ?>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- VISTA CELULAR: FRAPAS POR TURNO Y CUADRÍCULA TIPO REFERENCIA -->
                <div class="vista-movil-cliente">
                    <?php foreach ($canchas as $cancha): ?>
                        <?php $idcancha = (int)$cancha['idcancha']; ?>
                        <div class="tarjeta-cancha-cliente">
                            <div class="cabecera-cancha-cliente">
                                <span><?php echo htmlspecialchars($cancha['tipo_cancha']); ?></span>
                                <?php if (!empty($cancha['precio_hora'])): ?>
                                    <span class="precio-cancha-badge">$<?php echo number_format((float)$cancha['precio_hora'], 0, ',', '.'); ?>/h</span>
                                <?php endif; ?>
                            </div>

                            <div class="cuerpo-cancha-cliente">
                                <div class="bloque-franja-titulo">
                                    <i class="far fa-sun"></i>
                                    <span>Turno Tarde</span>
                                    <small>14:00 - 18:00</small>
                                </div>
                                <div class="grilla-horarios-cliente">
                                    <?php foreach ($horas_tarde as $hd): ?>
                                        <?php
                                            $hora_real = $hd['real'];
                                            $texto_hora = $hd['texto'];
                                            $esta_ocupado = isset($matriz_reservas[$idcancha][$hora_real]);
                                        ?>
                                        <?php if ($esta_ocupado): ?>
                                            <div class="slot-cliente-movil ocupado">
                                                <span class="slot-hora"><?php echo $texto_hora; ?></span>
                                                <span class="slot-estado">Reservado</span>
                                            </div>
                                        <?php else: ?>
                                            <button type="button" class="slot-cliente-movil libre" onclick="seleccionarTurnoDesdeCalendario('<?php echo $idcancha; ?>', '<?php echo $fecha_seleccionada; ?>', '<?php echo $texto_hora; ?>')">
                                                <span class="slot-hora"><?php echo $texto_hora; ?></span>
                                                <span class="slot-estado">Disponible</span>
                                            </button>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>

                                <div class="bloque-franja-titulo">
                                    <i class="far fa-moon"></i>
                                    <span>Turno Noche</span>
                                    <small>19:00 - 00:00</small>
                                </div>
                                <div class="grilla-horarios-cliente">
                                    <?php foreach ($horas_noche as $hd): ?>
                                        <?php
                                            $hora_real = $hd['real'];
                                            $texto_hora = $hd['texto'];
                                            $esta_ocupado = isset($matriz_reservas[$idcancha][$hora_real]);
                                        ?>
                                        <?php if ($esta_ocupado): ?>
                                            <div class="slot-cliente-movil ocupado">
                                                <span class="slot-hora"><?php echo $texto_hora; ?></span>
                                                <span class="slot-estado">Reservado</span>
                                            </div>
                                        <?php else: ?>
                                            <button type="button" class="slot-cliente-movil libre" onclick="seleccionarTurnoDesdeCalendario('<?php echo $idcancha; ?>', '<?php echo $fecha_seleccionada; ?>', '<?php echo $texto_hora; ?>')">
                                                <span class="slot-hora"><?php echo $texto_hora; ?></span>
                                                <span class="slot-estado">Disponible</span>
                                            </button>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php endif; ?>
        </div>
    </div>

    <div class="reserva-card" id="seccionFormularioReserva">
        <div class="header-titulo">
            <img src="../img/icono-turno.png" alt="Icono" class="icono-usuario-inline">
            <h2>RESERVA TU TURNO</h2>
        </div>

        <form action="../php/procesar_reserva.php" method="POST">
            <div class="form-main-grid"> 
                <div class="form-row-2">
                    <div class="form-group">
                        <label>CANCHA</label>
                        <select name="idcancha" id="id_cancha" required>
                            <option value="">Selecciona la cancha ...</option>
                            <?php
                                $q = $conexion->query("SELECT idcancha, tipo_cancha, precio_hora FROM cancha");
                                while($r = $q->fetch(PDO::FETCH_ASSOC)) {
                                    echo "<option value='".$r['idcancha']."' data-precio='".$r['precio_hora']."'>".htmlspecialchars($r['tipo_cancha'])."</option>";
                                }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>FECHA</label>
                        <input type="date" name="fecha_reserva" id="fecha_reserva" min="<?php echo $fecha_hoy; ?>" required>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label>DURACION</label>
                        <select name="duracion" id="duracion_turno" required>
                            <option value="1">1 Hora</option>
                            <option value="2">2 Horas</option>
                        </select>
                    </div>
                    <div class="form-group"> 
                        <label>HORA de INICIO</label>
                        <select name="hora_inicio" id="hora_reserva" required>
                            <option value="">Elegir Horario...</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <div id="cuadro_precio" class="precio-banner invisible">
                        <p>
                            <span id="texto_duracion">Total:</span> 
                            <strong id="precio_final">$0</strong>
                        </p>
                    </div>
                </div>
            </div>

            <div class="footer-formulario">
                <div class="gestion-container">
                    <a href="../html/mis_reservas.php" class="link-gestion">VER MIS RESERVAS</a>
                </div>
                <button type="submit" class="btn-enviar">CONFIRMAR TURNO</button>
            </div>
        </form>
    </div>

</div>

<script src="../js/logica_reserva.js"></script>
<script src="../js/tabs_calendario.js"></script>
<script src="../js/seleccion_turno_cliente.js"></script>

</body>
</html>
