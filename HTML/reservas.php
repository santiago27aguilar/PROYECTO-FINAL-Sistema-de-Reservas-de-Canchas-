<?php
    session_start();
    if(!isset($_SESSION['usuario_nombre'])){
        header("Location: login.php");
        exit();
    }

    include '../php/conexion.php';
    $rol_usuario = $_SESSION['usuario_rol']; 

    // --- CAPTURAR DATOS DEL CALENDARIO PARA NUEVAS RESERVAS ---
    $cancha_pre = isset($_GET['cancha_pre']) ? $_GET['cancha_pre'] : '';
    $fecha_pre  = isset($_GET['fecha_pre']) ? $_GET['fecha_pre'] : '';
    $hora_pre   = isset($_GET['hora_pre']) ? $_GET['hora_pre'] : '';
    
    $hora_fin_pre = '';
    if (!empty($hora_pre)) {
        $hora_fin_pre = date('H:i', strtotime($hora_pre . ' + 1 hour'));
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Reserva - Planeta Futbol</title>
    <?php include 'head_comun.php'; ?>
    <link rel="stylesheet" href="../css/estilos_reservas.css?v=13">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    
    <div class="navbar">
        <div class="menu-toggle" id="mobile-menu">
            <i class="fas fa-bars"></i>
        </div>
        
        <div class="nav-links" id="nav-links">
            <?php if(isset($_SESSION['usuario_rol']) && in_array(strtolower($_SESSION['usuario_rol']), ['duenio', 'dueño'])): ?>
                <a href="dashboard.php">Tablero</a>
                <a href="personal.php">Personal</a>
                <a href="calendario.php">Calendario</a> 
            <?php endif; ?>
            
            <a href="inicio.php">Clientes</a>
            <a href="reservas.php" class="link-activo">Reservas</a> 
            <a href="canchas.php">Canchas</a>
            <a href="pagos.php">Pagos</a>
            
            <?php if(isset($_SESSION['usuario_nombre']) && isset($_SESSION['usuario_rol'])): ?>
                <div class="user-info">
                    <i class="fas fa-user-circle"></i> 
                    <strong><?= htmlspecialchars($_SESSION['usuario_nombre']) ?></strong> 
                    <span class="user-rol">(<?= htmlspecialchars($_SESSION['usuario_rol']) ?>)</span>
                </div>
            <?php endif; ?>
            <a href="../php/cerrar_sesion.php" class="btn-salir">Cerrar Sesion</a>
        </div>
    </div>
 
    <div class="container">
        
        <!-- ALERTAS DEL SISTEMA -->
        <?php if (isset($_GET['mensaje']) && $_GET['mensaje'] === 'eliminado'): ?>
            <div class="alerta alerta-exito">Reserva eliminada correctamente</div>
        <?php endif; ?>
        <?php if (isset($_GET['mensaje']) && $_GET['mensaje'] === 'registrado'): ?>
            <div class="alerta alerta-exito">
                ¡Reserva registrada con éxito! 
                <a href="lista_reservas.php" class="link-alerta-historial">Ver en historial &rarr;</a>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['mensaje']) && $_GET['mensaje'] === 'actualizado'): ?>
            <div class="alerta alerta-exito">¡Estado del turno actualizado!</div>
        <?php endif; ?>
        <?php if (isset($_GET['error']) && $_GET['error'] === 'sin_permisos'): ?>
            <div class="alerta alerta-error">No tienes permisos para realizar esta acción</div>
        <?php endif; ?>
        <?php if (isset($_GET['error']) && $_GET['error'] === 'horario_ocupado'): ?>
            <div class="alerta alerta-error">El horario ya está ocupado para la cancha seleccionada</div>
        <?php endif; ?>
        <?php if (isset($_GET['error']) && $_GET['error'] === 'tiene_pago'): ?>
            <div class="alerta alerta-error">
                <strong>Error:</strong> Esta reserva ya tiene un pago registrado y no puede eliminarse.
            </div>
        <?php endif; ?>
        
        <div class="card-blanca"> 
            <div class="header-reserva">
                <div class="header-reserva-titulo">
                    <h2>REGISTRAR NUEVA RESERVA</h2>
                    <img src="../img/logo-reserva.png" alt="Icon calendario" class="icono-calendario">
                </div>

                <a href="lista_reservas.php" class="btn-navegacion-vista">
                    <i class="fas fa-history"></i> Historial de Reservas
                </a>
            </div>
            
            <form action="../php/registrar_reservas.php" method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Fecha de la Reserva: </label>
                        <input type="date" name="fecha_reserva" value="<?php echo htmlspecialchars($fecha_pre); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Seleccionar Cliente: </label>
                        <select name="id_cliente" required>
                            <option value="">> Elija un cliente <</option>
                            <?php
                                $query = $conexion->query("SELECT idclientes, nombre, apellido FROM clientes ORDER BY apellido ASC, nombre ASC");
                                while($reg = $query->fetch(PDO::FETCH_ASSOC)) {
                                    echo "<option value='".$reg['idclientes']."'>".htmlspecialchars($reg['nombre']." ".$reg['apellido'])."</option>";
                                }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Hora de Inicio: </label>
                        <input type="time" name="hora_inicio" min="14:00" max="23:59" value="<?php echo htmlspecialchars($hora_pre); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Seleccionar Cancha: </label>
                        <select name="idcancha" required>
                            <option value="">> Elija una cancha <</option>
                            <?php
                                $queryC = $conexion->query("SELECT idcancha, tipo_cancha FROM cancha");
                                while($regC = $queryC->fetch(PDO::FETCH_ASSOC)){
                                    $selected = ($regC['idcancha'] == $cancha_pre) ? 'selected' : '';
                                    echo "<option value='".$regC['idcancha']."' ".$selected.">".htmlspecialchars($regC['tipo_cancha'])."</option>";
                                }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Hora de Finalizacion: </label>
                        <input type="time" name="hora_fin" min="15:00" max="23:59" value="<?php echo htmlspecialchars($hora_fin_pre); ?>" required>
                    </div>
                    <button type="submit" class="btn-guardar btn-full">GUARDAR RESERVA</button>
                </div>
            </form>
        </div>

    </div>
    
    <script src="../js/menu_desplegable.js"></script>
    <script src="../js/alerta_cliente.js"></script>

</body>
</html>
