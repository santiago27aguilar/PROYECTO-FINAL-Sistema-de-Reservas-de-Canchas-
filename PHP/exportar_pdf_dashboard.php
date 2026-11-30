<?php
session_start();
error_reporting(0);
ini_set('display_errors', 0);

if (!isset($_SESSION['usuario_rol'])) {
    header("Location: ../html/login.php");
    exit();
}

$rol_actual = strtolower($_SESSION['usuario_rol']);
if (!in_array($rol_actual, ['duenio', 'dueño'])) {
    die("Error: No tienes permisos para generar este reporte.");
}

require('../lib/fpdf/fpdf.php');
include 'conexion.php';

// Capturar las fechas elegidas en el Dashboard
$fecha_get_desde = isset($_GET['desde']) ? trim($_GET['desde']) : '';
$fecha_get_hasta = isset($_GET['hasta']) ? trim($_GET['hasta']) : '';
$rapido_get = isset($_GET['rapido']) ? trim($_GET['rapido']) : '';

$ts_desde = ($fecha_get_desde !== '') ? strtotime($fecha_get_desde) : false;
$ts_hasta = ($fecha_get_hasta !== '') ? strtotime($fecha_get_hasta) : false;

if ($ts_desde !== false && $ts_hasta !== false) {
    $fecha_desde = date('Y-m-d', $ts_desde);
    $fecha_hasta = date('Y-m-d', $ts_hasta);
    if ($fecha_desde > $fecha_hasta) {
        $tmp = $fecha_desde;
        $fecha_desde = $fecha_hasta;
        $fecha_hasta = $tmp;
    }
    $rango_personalizado = true;
} else {
    $fecha_desde = date('Y-m-01');
    $fecha_hasta = date('Y-m-t');
    $rango_personalizado = false;
}

$dtInicio = $fecha_desde . ' 00:00:00';
$dtFin = $fecha_hasta . ' 23:59:59';

try {
    // A) Ganancias del rango elegido (excluyendo pagos anulados)
    $stmtGanancias = $conexion->prepare("
        SELECT COALESCE(SUM(monto), 0) AS total
        FROM pagos
        WHERE fecha_pago BETWEEN ? AND ?
          AND LOWER(COALESCE(estado, 'completado')) <> 'anulado'
    ");
    $stmtGanancias->execute([$dtInicio, $dtFin]);
    $recaudadoPeriodo = (float)($stmtGanancias->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    // B) Turnos del rango elegido
    $stmtTurnos = $conexion->prepare("
        SELECT COUNT(idreservas) AS total
        FROM reservas
        WHERE hora_inicio BETWEEN ? AND ?
          AND LOWER(COALESCE(estado, '')) <> 'cancelado'
    ");
    $stmtTurnos->execute([$dtInicio, $dtFin]);
    $turnosPeriodo = (int)($stmtTurnos->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    // Promedio por turno del rango
    $ticketPromedio = ($turnosPeriodo > 0) ? ($recaudadoPeriodo / $turnosPeriodo) : 0;

    // C) Día más solicitado en el rango
    $stmtDia = $conexion->prepare("
        SELECT DAYOFWEEK(hora_inicio) AS dia, COUNT(idreservas) AS cantidad
        FROM reservas
        WHERE hora_inicio BETWEEN ? AND ?
          AND LOWER(COALESCE(estado, '')) <> 'cancelado'
        GROUP BY dia
        ORDER BY cantidad DESC
        LIMIT 1
    ");
    $stmtDia->execute([$dtInicio, $dtFin]);
    $rowDia = $stmtDia->fetch(PDO::FETCH_ASSOC);
    $diasSemana = [
        1 => 'Domingo', 2 => 'Lunes', 3 => 'Martes', 4 => 'Miércoles',
        5 => 'Jueves', 6 => 'Viernes', 7 => 'Sábado'
    ];
    $diaMasSolicitado = $rowDia ? ($diasSemana[(int)$rowDia['dia']] ?? 'Sin datos') : 'Sin datos';

    // D) Horario pico en el rango
    $stmtHora = $conexion->prepare("
        SELECT HOUR(hora_inicio) AS hora, COUNT(idreservas) AS cantidad
        FROM reservas
        WHERE hora_inicio BETWEEN ? AND ?
          AND LOWER(COALESCE(estado, '')) <> 'cancelado'
        GROUP BY hora
        ORDER BY cantidad DESC
        LIMIT 1
    ");
    $stmtHora->execute([$dtInicio, $dtFin]);
    $rowHora = $stmtHora->fetch(PDO::FETCH_ASSOC);
    $horarioPico = $rowHora ? str_pad((int)$rowHora['hora'], 2, '0', STR_PAD_LEFT) . ':00 hs' : 'Sin datos';

    // E) Cancha más usada en el rango
    $stmtCancha = $conexion->prepare("
        SELECT c.tipo_cancha, COUNT(r.idreservas) AS cantidad
        FROM reservas r
        INNER JOIN cancha c ON r.cancha_idcancha = c.idcancha
        WHERE r.hora_inicio BETWEEN ? AND ?
          AND LOWER(COALESCE(r.estado, '')) <> 'cancelado'
        GROUP BY r.cancha_idcancha, c.tipo_cancha
        ORDER BY cantidad DESC
        LIMIT 1
    ");
    $stmtCancha->execute([$dtInicio, $dtFin]);
    $rowCancha = $stmtCancha->fetch(PDO::FETCH_ASSOC);
    $canchaMasUsada = $rowCancha ? $rowCancha['tipo_cancha'] : 'Sin datos';

    // F) Top Clientes filtrados estrictamente por el rango elegido
    $stmtTopClientes = $conexion->prepare("
        SELECT c.nombre, c.apellido,
               COUNT(r.idreservas) AS total_periodo
        FROM reservas r
        INNER JOIN clientes c ON r.clientes_idclientes = c.idclientes
        WHERE r.hora_inicio BETWEEN ? AND ?
          AND LOWER(COALESCE(r.estado, '')) <> 'cancelado'
        GROUP BY r.clientes_idclientes, c.nombre, c.apellido
        ORDER BY total_periodo DESC
        LIMIT 3
    ");
    $stmtTopClientes->execute([$dtInicio, $dtFin]);
    $topClientes = $stmtTopClientes->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error en la base de datos.");
}

// --- CLASE PDF CON MEMBRETE INSTITUCIONAL Y LOGO ---
class PDF extends FPDF {
    public $rangoFechas = "";
    public $usuarioEmisor = "";

    public function txt($str) {
        return mb_convert_encoding((string)$str, 'ISO-8859-1', 'UTF-8');
    }

    function Header() {
        $this->SetFillColor(43, 27, 84);
        $this->Rect(10, 10, 190, 24, 'F');

        $posiblesRutas = [
            '../img/logo-principal-reservas.png',
            '../imagenes/logo-principal-reservas.png',
            '../assets/img/logo-principal-reservas.png',
            '../assets/logo-principal-reservas.png'
        ];

        $rutaLogo = '';
        foreach ($posiblesRutas as $ruta) {
            if (file_exists($ruta)) {
                $rutaLogo = $ruta;
                break;
            }
        }

        $inicioTextoX = 15;
        $anchoTitulo = 110;
        if ($rutaLogo !== '') {
            $this->Image($rutaLogo, 13, 12, 0, 20);
            $inicioTextoX = 43;
            $anchoTitulo = 82;
        }

        $this->SetXY($inicioTextoX, 13);
        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($anchoTitulo, 8, $this->txt('PLANETA FÚTBOL / PÁDEL'), 0, 2, 'L');

        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(220, 215, 235);
        $this->Cell($anchoTitulo, 6, $this->txt('Sistema de Gestión de Canchas y Reservas'), 0, 0, 'L');

        $this->SetXY(125, 14);
        $this->SetFont('Arial', 'B', 11);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(70, 7, $this->txt('REPORTE GERENCIAL'), 0, 2, 'R');

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(220, 215, 235);
        $this->Cell(70, 5, $this->txt('Estadísticas e Indicadores'), 0, 0, 'R');

        $this->SetXY(10, 34);
        $this->SetFillColor(244, 242, 248);
        $this->SetDrawColor(210, 205, 225);
        $this->Rect(10, 34, 190, 14, 'DF');

        $this->SetXY(14, 36);
        $this->SetFont('Arial', 'B', 9);
        $this->SetTextColor(43, 27, 84);
        $this->Cell(115, 5, $this->txt($this->rangoFechas), 0, 0, 'L');

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(80, 80, 80);
        $this->Cell(67, 5, $this->txt('Emitido: ' . date('d/m/Y H:i') . ' hs'), 0, 1, 'R');

        $this->SetX(14);
        $this->Cell(182, 5, $this->txt('Generado por: ' . $this->usuarioEmisor), 0, 1, 'L');

        $this->Ln(6);
    }

    function Footer() {
        $this->SetY(-16);
        $this->SetDrawColor(43, 27, 84);
        $this->SetLineWidth(0.4);
        $this->Line(10, $this->GetY(), 200, $this->GetY());

        $this->Ln(2);
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(120, 6, $this->txt('Planeta Fútbol / Pádel - Reporte confidencial de administración'), 0, 0, 'L');
        $this->Cell(70, 6, $this->txt('Página ' . $this->PageNo() . ' de {nb}'), 0, 0, 'R');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();

$etiquetaRapido = '';
if ($rapido_get === 'hoy') {
    $etiquetaRapido = ' (Hoy)';
} elseif ($rapido_get === 'semana') {
    $etiquetaRapido = ' (Esta Semana)';
} elseif ($rapido_get === 'mes' && !$rango_personalizado) {
    $etiquetaRapido = ' (Este Mes)';
}

$pdf->rangoFechas = "Período analizado: " . date("d/m/Y", strtotime($fecha_desde)) . " al " . date("d/m/Y", strtotime($fecha_hasta)) . $etiquetaRapido;
$pdf->usuarioEmisor = $_SESSION['usuario_nombre'] ?? 'Administrador';

$pdf->AddPage();
$pdf->SetDrawColor(205, 205, 215);
$pdf->SetLineWidth(0.2);

// --- 1. RESUMEN FINANCIERO Y OPERATIVO ---
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFillColor(43, 27, 84);
$pdf->Cell(190, 9, $pdf->txt('  1. RESUMEN FINANCIERO Y OPERATIVO'), 0, 1, 'L', true);

$pdf->SetFillColor(255, 255, 255);
$pdf->SetTextColor(40, 40, 40);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(110, 9, $pdf->txt('  Ganancias Totales Recaudadas'), 'LRB', 0, 'L', true);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(43, 27, 84);
$pdf->Cell(80, 9, '$ ' . number_format($recaudadoPeriodo, 2, ',', '.') . '  ', 'RB', 1, 'R', true);

$pdf->SetFillColor(244, 242, 248);
$pdf->SetTextColor(40, 40, 40);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(110, 9, $pdf->txt('  Total de Turnos Registrados'), 'LRB', 0, 'L', true);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(80, 9, $turnosPeriodo . ' turnos  ', 'RB', 1, 'R', true);

$pdf->SetFillColor(255, 255, 255);
$pdf->SetTextColor(40, 40, 40);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(110, 9, $pdf->txt('  Promedio por Turno del Período'), 'LRB', 0, 'L', true);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(80, 9, '$ ' . number_format($ticketPromedio, 2, ',', '.') . '  ', 'RB', 1, 'R', true);

$pdf->Ln(7);

// --- 2. TENDENCIAS DE USO ---
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFillColor(43, 27, 84);
$pdf->Cell(190, 9, $pdf->txt('  2. ESTADÍSTICAS DE USO Y PREFERENCIAS'), 0, 1, 'L', true);

$tendencias = [
    ['Día más solicitado', $diaMasSolicitado],
    ['Horario pico de demanda', $horarioPico],
    ['Cancha más utilizada', $canchaMasUsada]
];

foreach ($tendencias as $i => $item) {
    $esPar = ($i % 2 === 1);
    $pdf->SetFillColor($esPar ? 244 : 255, $esPar ? 242 : 255, $esPar ? 248 : 255);
    $pdf->SetTextColor(40, 40, 40);
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(110, 9, $pdf->txt('  ' . $item[0]), 'LRB', 0, 'L', true);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(80, 9, $pdf->txt($item[1] . '  '), 'RB', 1, 'R', true);
}

$pdf->Ln(7);

// --- 3. TOP CLIENTES ---
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFillColor(43, 27, 84);
$pdf->Cell(190, 9, $pdf->txt('  3. CLIENTES DESTACADOS (TOP 3)'), 0, 1, 'L', true);

$pdf->SetFillColor(68, 46, 122);
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(130, 8, $pdf->txt('Cliente'), 1, 0, 'C', true);
$pdf->Cell(60, 8, $pdf->txt('Turnos en el período'), 1, 1, 'C', true);

$pdf->SetFont('Arial', '', 10);
$pdf->SetTextColor(40, 40, 40);

if (empty($topClientes)) {
    $pdf->SetFillColor(255, 255, 255);
    $pdf->Cell(190, 9, $pdf->txt('Sin registros en este período'), 'LRB', 1, 'C', true);
} else {
    foreach ($topClientes as $i => $cliente) {
        $esPar = ($i % 2 === 1);
        $pdf->SetFillColor($esPar ? 244 : 255, $esPar ? 242 : 255, $esPar ? 248 : 255);

        $nombreCompleto = trim($cliente['nombre'] . ' ' . $cliente['apellido']);
        $turnosPeriodoCliente = ((int)($cliente['total_periodo'] ?? 0)) . ' turnos';

        $pdf->Cell(130, 9, $pdf->txt($nombreCompleto), 'LRB', 0, 'C', true);
        $pdf->Cell(60, 9, $pdf->txt($turnosPeriodoCliente), 'RB', 1, 'C', true);
    }
}

if (ob_get_length()) {
    ob_end_clean();
}
$pdf->Output('I', 'Reporte_Tablero_Gerencial.pdf');
?>
