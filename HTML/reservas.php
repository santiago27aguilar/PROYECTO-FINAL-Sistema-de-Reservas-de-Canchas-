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

    // ==========================================
    // SISTEMA DE FILTRADOS INTELIGENTE (2 NIVELES)
    // ==========================================
    $dia_semana = (int)date('N'); // 1 (Lunes) a 7 (Domingo)
    $lunes_semana = date('Y-m-d', strtotime('-' . ($dia_semana - 1) . ' days'));
    $domingo_semana = date('Y-m-d', strtotime('+' . (7 - $dia_semana) . ' days'));

    $periodo  = isset($_GET['periodo']) ? trim($_GET['periodo']) : 'semana';
    $f_desde  = isset($_GET['f_desde']) ? trim($_GET['f_desde']) : '';
    $f_hasta  = isset($_GET['f_hasta']) ? trim($_GET['f_hasta']) : '';
    $f_cancha = isset($_GET['f_cancha']) ? trim($_GET['f_cancha']) : '';
    $f_estado = (isset($_GET['f_estado']) && $_GET['f_estado'] !== '') ? trim($_GET['f_estado']) : 'Pendiente';

    // Si entra sin fechas definidas, arranca en "Esta Semana" para ocultar historial viejo
    if ($f_desde === '' && $f_hasta === '') {
        $periodo = 'semana';
        $f_desde = $lunes_semana;
        $f_hasta = $domingo_semana;
    }

    $where_clauses = [];
    $params = [];

    if ($f_desde !== '' && $f_hasta !== '') {
        $where_clauses[] = "DATE(r.hora_inicio) BETWEEN :f_desde AND :f_hasta";
        $params[':f_desde'] = $f_desde;
        $params[':f_hasta'] = $f_hasta;
    } elseif ($f_desde !== '') {
        $where_clauses[] = "DATE(r.hora_inicio) >= :f_desde";
        $params[':f_desde'] = $f_desde;
    } elseif ($f_hasta !== '') {
        $where_clauses[] = "DATE(r.hora_inicio) <= :f_hasta";
        $params[':f_hasta'] = $f_hasta;
    }

    if ($f_cancha !== '') {
        $where_clauses[] = "ca.tipo_cancha LIKE :f_cancha";
        $params[':f_cancha'] = '%' . $f_cancha . '%';
    }

    // Filtro estricto de estado (sin opción "Todos")
    $where_clauses[] = "r.estado = :f_estado";
    $params[':f_estado'] = $f_estado;

    $where_sql = " WHERE " . implode(" AND ", $where_clauses);

    // Parámetros sincronizados para Paginación, PDF y Excel
    $query_filtros = http_build_query([
        'periodo'  => $periodo,
        'f_desde'  => $f_desde,
        'f_hasta'  => $f_hasta,
        'f_cancha' => $f_cancha,
        'f_estado' => $f_estado
    ]);
    $url_filtros = "&" . $query_filtros;

    // --- CONFIGURACIÓN DE PAGINACIÓN ADAPTADA A FILTROS ---
    $registros_por_pagina = 5; 
    $pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
    if ($pagina_actual < 1) $pagina_actual = 1;
    $offset = ($pagina_actual - 1) * $registros_por_pagina;

    $sql_total_str = "SELECT COUNT(*) as total FROM reservas r JOIN cancha ca ON r.cancha_idcancha = ca.idcancha" . $where_sql;
    $stmt_total = $conexion->prepare($sql_total_str);
    $stmt_total->execute($params);
    $total_registros = $stmt_total->fetch(PDO::FETCH_ASSOC)['total'];
    $total_paginas = ceil($total_registros / $registros_por_pagina);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion de Reservas - Planeta Futbol</title>
    <?php include 'head_comun.php'; ?>
    <link rel="stylesheet" href="../css/estilos_reservas.css?v=11">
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
            <div class="alerta alerta-exito">¡Reserva registrada con éxito!</div>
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
                <h2 class="titulo-centrado">REGISTRAR NUEVA RESERVA</h2>
                <img src="../img/logo-reserva.png" alt="Icon calendario" class="icono-calendario">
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

        <div class="seccion-tablas">
            <div class="header-lista-reservas">
                <h2 class="titulo-izquierdo">LISTAS DE LAS RESERVAS</h2>
                <div class="botones-exportar">
                    <a href="../php/exportar_pdf_reservas.php?<?php echo $query_filtros; ?>" class="btn-exportar btn-pdf">PDF</a>
                    <a href="../php/exportar_excel_reservas.php?<?php echo $query_filtros; ?>" class="btn-exportar btn-excel">EXCEL</a>
                </div>
            </div>

            <!-- BARRA DE FILTROS EN DOS NIVELES -->
            <form action="reservas.php" method="GET" id="formFiltrosReservas" class="barra-filtros-dos-niveles">
                <input type="hidden" name="periodo" id="inputPeriodo" value="<?php echo htmlspecialchars($periodo); ?>">

                <!-- NIVEL 1: ATAJOS RÁPIDOS DE PERÍODO -->
                <div class="nivel-atajos">
                    <span class="label-atajos"><i class="fas fa-calendar-alt"></i> Período rápido:</span>
                    <div class="pills-periodo">
                        <button type="button" class="pill-periodo <?php echo ($periodo === 'hoy') ? 'activo' : ''; ?>" data-periodo="hoy">Hoy</button>
                        <button type="button" class="pill-periodo <?php echo ($periodo === 'semana') ? 'activo' : ''; ?>" data-periodo="semana">Esta Semana</button>
                        <button type="button" class="pill-periodo <?php echo ($periodo === 'mes') ? 'activo' : ''; ?>" data-periodo="mes">Este Mes</button>
                        <button type="button" class="pill-periodo <?php echo ($periodo === 'personalizado') ? 'activo' : ''; ?>" data-periodo="personalizado">Personalizado</button>
                    </div>
                </div>

                <!-- NIVEL 2: CONTROLES GRANULARES -->
                <div class="nivel-controles">
                    <div class="grupo-filtro">
                        <label for="f_desde">Desde:</label>
                        <input type="date" id="f_desde" name="f_desde" value="<?php echo htmlspecialchars($f_desde); ?>">
                    </div>
                    <div class="grupo-filtro">
                        <label for="f_hasta">Hasta:</label>
                        <input type="date" id="f_hasta" name="f_hasta" value="<?php echo htmlspecialchars($f_hasta); ?>">
                    </div>
                    <div class="grupo-filtro">
                        <label for="f_cancha">Tipo de Cancha:</label>
                        <select id="f_cancha" name="f_cancha">
                            <option value="">Todas las canchas</option>
                            <option value="Futbol 5" <?php echo ($f_cancha == 'Futbol 5') ? 'selected' : ''; ?>>Solo Fútbol 5</option>
                            <option value="Futbol 7" <?php echo ($f_cancha == 'Futbol 7') ? 'selected' : ''; ?>>Solo Fútbol 7</option>
                            <option value="Padel" <?php echo ($f_cancha == 'Padel') ? 'selected' : ''; ?>>Solo Pádel</option>
                        </select>
                    </div>
                    <div class="grupo-filtro">
                        <label for="f_estado">Estado del Turno:</label>
                        <select id="f_estado" name="f_estado">
                            <option value="Pendiente" <?php echo ($f_estado == 'Pendiente') ? 'selected' : ''; ?>>Pendiente de Seña</option>
                            <option value="Confirmado" <?php echo ($f_estado == 'Confirmado') ? 'selected' : ''; ?>>Confirmado</option>
                            <option value="Pagado" <?php echo ($f_estado == 'Pagado') ? 'selected' : ''; ?>>Pagado (Finalizado)</option>
                            <option value="Cancelado" <?php echo ($f_estado == 'Cancelado') ? 'selected' : ''; ?>>Cancelado</option>
                        </select>
                    </div>
                    <div class="grupo-botones-filtro">
                        <button type="submit" class="btn-filtrar"><i class="fas fa-search"></i>Filtrar</button>
                        <a href="reservas.php" class="btn-limpiar"><i class="fas fa-times"></i>Limpiar</a>
                    </div>
                </div>
            </form>

            <div class="aviso-scroll-movil">
                <i class="fas fa-arrows-alt-h"></i> Deslizá la tabla para ver más columnas
            </div>
            
            <div class="table-responsive-wrapper" id="tablaReservasWrapper">
                <table class="tabla-moderna">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Cancha</th>
                            <th>Fecha</th>
                            <th>Horario</th>
                            <th>Estado</th>
                            <th>WhatsApp</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            $limit = (int)$registros_por_pagina;
                            $offset_int = (int)$offset;

                            $sql = "SELECT r.idreservas, c.nombre, c.apellido, c.telefono, ca.tipo_cancha, r.hora_inicio, r.hora_fin, r.estado 
                                    FROM reservas r 
                                    LEFT JOIN clientes c ON r.clientes_idclientes = c.idclientes 
                                    JOIN cancha ca ON r.cancha_idcancha = ca.idcancha 
                                    $where_sql 
                                    ORDER BY r.hora_inicio ASC 
                                    LIMIT " . $limit . " OFFSET " . $offset_int;
            
                            $stmt = $conexion->prepare($sql);
                            $stmt->execute($params);

                            if($stmt->rowCount() == 0) {
                                echo "<tr><td colspan='7' class='tabla-vacia'>No se encontraron reservas para el período y estado seleccionados.</td></tr>";
                            }

                            while($fila = $stmt->fetch(PDO::FETCH_ASSOC)){
                                $soloFecha = date("d-m-Y", strtotime($fila['hora_inicio']));
                                $horaI = date("H:i", strtotime($fila['hora_inicio']));
                                $horaF = date("H:i", strtotime($fila['hora_fin']));
                                $nombreCompleto = $fila['nombre'] . " " . $fila['apellido'];
                                
                                $estado_texto = isset($fila['estado']) ? $fila['estado'] : 'Pendiente';
                                $estado_lower = strtolower(trim($estado_texto));
                                $clase_estado = 'estado-' . $estado_lower;
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($nombreCompleto); ?></td>
                            <td><?php echo htmlspecialchars($fila['tipo_cancha']); ?></td>
                            <td><?php echo $soloFecha; ?></td>
                            <td><?php echo $horaI . " a " . $horaF; ?> hs</td>
                            
                            <td class="<?php echo $clase_estado; ?>">
                                <?php echo strtoupper($estado_texto); ?>
                            </td>
                            
                            <td>
                                <a href="https://wa.me/<?php echo $fila['telefono']; ?>?text=Hola..." target="_blank" class="btn-whatsapp">WhatsApp</a>
                            </td>
                            <td> 
                                <div class="acciones-flex">
                                    <?php if (in_array(strtolower($rol_usuario), ['admin', 'administrador', 'duenio', 'dueño'])): ?>
                                        
                                        <?php if($estado_lower === 'pendiente'): ?>
                                            <a href="../php/cambiar_estado_reserva.php?id=<?php echo $fila['idreservas']; ?>&accion=confirmar" class="btn-confirmar">Confirmar Seña</a>
                                            <a href="../php/cambiar_estado_reserva.php?id=<?php echo $fila['idreservas']; ?>&accion=cancelar" class="btn-cancelar" onclick="return confirm('¿Deseas cancelar esta reserva?')">Cancelar</a>
                                        
                                        <?php elseif($estado_lower === 'confirmado'): ?>
                                            <a href="pagos.php?reserva_id=<?php echo $fila['idreservas']; ?>" class="btn-cobrar">Cobrar Monto</a>
                                            <a href="../php/cambiar_estado_reserva.php?id=<?php echo $fila['idreservas']; ?>&accion=cancelar" class="btn-cancelar" onclick="return confirm('¿Deseas cancelar esta reserva confirmada?')">Cancelar</a>
                                        
                                        <?php elseif($estado_lower === 'pagado'): ?>
                                            <span class="texto-pagado">Finalizado</span>

                                        <?php elseif($estado_lower === 'cancelado'): ?>
                                            <span class="texto-cancelado">Cancelado</span>
                                        <?php endif; ?>
                                    
                                    <?php else: ?>
                                        <span class="sin-permisos">Sin Permisos</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <?php if($total_paginas > 1): ?>
                <div class="paginacion-wrapper">
                    <?php if($pagina_actual > 1): ?>
                        <a href="?pagina=<?php echo $pagina_actual - 1; ?><?php echo $url_filtros; ?>" class="btn-pag">&laquo; Anterior</a>
                    <?php endif; ?>

                    <?php for($i = 1; $i <= $total_paginas; $i++): ?>
                        <a href="?pagina=<?php echo $i; ?><?php echo $url_filtros; ?>" class="btn-pag <?php echo ($i == $pagina_actual) ? 'activo' : ''; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>

                    <?php if($pagina_actual < $total_paginas): ?>
                        <a href="?pagina=<?php echo $pagina_actual + 1; ?><?php echo $url_filtros; ?>" class="btn-pag">Siguiente &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>
    
    <script src="../js/menu_desplegable.js"></script>
    <script src="../js/alerta_cliente.js"></script>
    <script src="../js/filtros_reservas.js"></script>

</body>
</html>
