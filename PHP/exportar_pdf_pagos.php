<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_reporting(0);
ini_set('display_errors', 0);

require('../lib/fpdf/fpdf.php');
include 'conexion.php';

// CAPTURAR FILTROS DESDE LA URL
$hoy_str = date('Y-m-d');
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$f_estado = isset($_GET['f_estado']) ? $_GET['f_estado'] : 'Completado';
$f_metodo = isset($_GET['f_metodo']) ? $_GET['f_metodo'] : 'Todos';
$f_desde  = isset($_GET['f_desde']) ? trim($_GET['f_desde']) : (isset($_GET['desde']) ? trim($_GET['desde']) : '');
$f_hasta  = isset($_GET['f_hasta']) ? trim($_GET['f_hasta']) : (isset($_GET['hasta']) ? trim($_GET['hasta']) : '');
$rapido   = isset($_GET['rapido']) ? trim($_GET['rapido']) : '';

if ($rapido === '' && $f_desde === '' && $f_hasta === '') {
    $rapido = 'hoy';
}

$sql_desde = '';
$sql_hasta = '';

if ($rapido === 'hoy') {
    $sql_desde = $hoy_str;
    $sql_hasta = $hoy_str;
} elseif ($rapido === 'semana') {
    $sql_desde = date('Y-m-d', strtotime('monday this week', strtotime($hoy_str)));
    $sql_hasta = date('Y-m-d', strtotime('sunday this week', strtotime($hoy_str)));
} elseif ($rapido === 'mes') {
    $sql_desde = date('Y-m-01', strtotime($hoy_str));
    $sql_hasta = date('Y-m-t', strtotime($hoy_str));
} elseif ($f_desde !== '' || $f_hasta !== '') {
    $sql_desde = ($f_desde !== '') ? $f_desde : $f_hasta;
    $sql_hasta = ($f_hasta !== '') ? $f_hasta : $f_desde;
    if ($sql_desde > $sql_hasta) {
        $tmp = $sql_desde;
        $sql_desde = $sql_hasta;
        $sql_hasta = $tmp;
    }
}

$where = " WHERE 1=1 ";
$params = [];

if ($busqueda !== '') {
    $where .= " AND (cl.nombre LIKE :busqueda OR cl.apellido LIKE :busqueda) ";
    $params[':busqueda'] = "%$busqueda%";
}

if ($f_estado === 'Completado') {
    $where .= " AND (p.estado = 'Completado' OR p.estado IS NULL) ";
} elseif ($f_estado === 'Anulado') {
    $where .= " AND p.estado = 'Anulado' ";
}

if ($f_metodo !== 'Todos' && $f_metodo !== '') {
    $where .= " AND p.metodo_pago = :metodo ";
    $params[':metodo'] = $f_metodo;
}

if ($sql_desde !== '' && $sql_hasta !== '') {
    $where .= " AND p.fecha_pago BETWEEN :f_desde AND :f_hasta ";
    $params[':f_desde'] = $sql_desde . ' 00:00:00';
    $params[':f_hasta'] = $sql_hasta . ' 23:59:59';
}

// --- CLASE PDF CON MEMBRETE INSTITUCIONAL Y LOGO ---
class PDF extends FPDF {
    public $usuarioEmisor = "";
    public $descripcionFiltro = "";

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
        $this->Cell(70, 7, $this->txt('REPORTE DE PAGOS'), 0, 2, 'R');

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(220, 215, 235);
        $this->Cell(70, 5, $this->txt('Historial de Transacciones'), 0, 0, 'R');

        // Caja de metadatos debajo del banner
        $this->SetXY(10, 34);
        $this->SetFillColor(244, 242, 248);
        $this->SetDrawColor(210, 205, 225);
        $this->Rect(10, 34, 190, 14, 'DF');

        $this->SetXY(14, 36);
        $this->SetFont('Arial', 'B', 8.5);
        $this->SetTextColor(43, 27, 84);
        $this->Cell(125, 5, $this->txt($this->descripcionFiltro), 0, 0, 'L');

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(80, 80, 80);
        $this->Cell(57, 5, $this->txt('Emitido: ' . date('d/m/Y H:i') . ' hs'), 0, 1, 'R');

        $this->SetX(14);
        $this->Cell(182, 5, $this->txt('Generado por: ' . $this->usuarioEmisor . ' | Estado: ' . ($GLOBALS['f_estado'] ?? 'Completado') . ' | Método: ' . ($GLOBALS['f_metodo'] ?? 'Todos')), 0, 1, 'L');

        $this->Ln(5);

        // Cabecera de la tabla
        $this->SetFillColor(43, 27, 84);
        $this->SetDrawColor(205, 205, 215);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 9);

        $this->Cell(60, 9, $this->txt('Cliente'), 1, 0, 'C', true);
        $this->Cell(40, 9, $this->txt('Monto Pagado'), 1, 0, 'C', true);
        $this->Cell(45, 9, $this->txt('Método de Pago'), 1, 0, 'C', true);
        $this->Cell(45, 9, $this->txt('Fecha de Pago'), 1, 1, 'C', true);
    }

    function Footer() {
        $this->SetY(-16);
        $this->SetDrawColor(43, 27, 84);
        $this->SetLineWidth(0.4);
        $this->Line(10, $this->GetY(), 200, $this->GetY());

        $this->Ln(2);
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(120, 6, $this->txt('Planeta Fútbol / Pádel - Sistema de Gestión'), 0, 0, 'L');
        $this->Cell(70, 6, $this->txt('Página ' . $this->PageNo() . ' de {nb}'), 0, 0, 'R');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->SetAutoPageBreak(true, 22);
$pdf->usuarioEmisor = $_SESSION['usuario_nombre'] ?? 'Administrador';

$textoPeriodo = ($sql_desde !== '' && $sql_hasta !== '')
    ? 'Período: ' . date('d/m/Y', strtotime($sql_desde)) . ' al ' . date('d/m/Y', strtotime($sql_hasta))
    : 'Historial completo de pagos';
if ($busqueda !== '') {
    $textoPeriodo .= ' | Cliente: ' . $busqueda;
}
$pdf->descripcionFiltro = $textoPeriodo;

$pdf->AddPage();
$pdf->SetDrawColor(205, 205, 215);
$pdf->SetLineWidth(0.2);
$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(40, 40, 40);

$sql = "SELECT p.monto, p.metodo_pago, p.fecha_pago, cl.nombre, cl.apellido 
        FROM pagos p 
        INNER JOIN reservas r ON p.reservas_idreservas = r.idreservas 
        INNER JOIN clientes cl ON r.clientes_idclientes = cl.idclientes 
        $where
        ORDER BY p.fecha_pago DESC";
$stmt = $conexion->prepare($sql);
$stmt->execute($params);

$contador = 0;
$totalRecaudado = 0;

while ($f = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $esPar = ($contador % 2 === 1);
    $pdf->SetFillColor($esPar ? 244 : 255, $esPar ? 242 : 255, $esPar ? 248 : 255);

    $cliente = $f['nombre'] . ' ' . $f['apellido'];
    $montoFormateado = '$ ' . number_format((float)$f['monto'], 2, ',', '.');
    $metodo = ucfirst($f['metodo_pago']);
    $fecha = !empty($f['fecha_pago']) ? date("d/m/Y H:i", strtotime($f['fecha_pago'])) . ' hs' : '-';

    $pdf->Cell(60, 8.5, $pdf->txt($cliente), 'LRB', 0, 'C', true);
    $pdf->Cell(40, 8.5, $pdf->txt($montoFormateado), 'RB', 0, 'C', true);
    $pdf->Cell(45, 8.5, $pdf->txt($metodo), 'RB', 0, 'C', true);
    $pdf->Cell(45, 8.5, $pdf->txt($fecha), 'RB', 1, 'C', true);

    $totalRecaudado += (float)$f['monto'];
    $contador++;
}

// Fila final de Total Recaudado
if ($contador > 0) {
    $pdf->SetFillColor(229, 223, 242);
    $pdf->SetTextColor(43, 27, 84);
    $pdf->SetFont('Arial', 'B', 9.5);

    $pdf->Cell(60, 9.5, $pdf->txt('TOTAL RECAUDADO'), 1, 0, 'C', true);
    $pdf->Cell(40, 9.5, $pdf->txt('$ ' . number_format($totalRecaudado, 2, ',', '.')), 1, 0, 'C', true);
    $pdf->SetFont('Arial', '', 9);
    $pdf->Cell(90, 9.5, $pdf->txt('Cantidad de operaciones: ' . $contador), 1, 1, 'C', true);
} else {
    $pdf->SetFillColor(255, 255, 255);
    $pdf->Cell(190, 9, $pdf->txt('No hay pagos registrados para los filtros seleccionados.'), 'LRB', 1, 'C', true);
}

if (ob_get_length()) {
    ob_end_clean();
}
$pdf->Output('I', 'Reporte_Pagos.pdf');
?>
