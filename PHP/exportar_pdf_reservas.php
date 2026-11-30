<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_reporting(0);
ini_set('display_errors', 0);

require('../lib/fpdf/fpdf.php');
include 'conexion.php';

// ==========================================
// CAPTURAR MISMOS FILTROS QUE EN reservas.php
// ==========================================
$dia_semana = (int)date('N'); // 1 (Lunes) a 7 (Domingo)
$lunes_semana = date('Y-m-d', strtotime('-' . ($dia_semana - 1) . ' days'));
$domingo_semana = date('Y-m-d', strtotime('+' . (7 - $dia_semana) . ' days'));

$f_desde  = isset($_GET['f_desde']) ? trim($_GET['f_desde']) : '';
$f_hasta  = isset($_GET['f_hasta']) ? trim($_GET['f_hasta']) : '';
$f_cancha = isset($_GET['f_cancha']) ? trim($_GET['f_cancha']) : '';
$f_estado = (isset($_GET['f_estado']) && $_GET['f_estado'] !== '') ? trim($_GET['f_estado']) : 'Pendiente';

if ($f_desde === '' && $f_hasta === '') {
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

$where_clauses[] = "r.estado = :f_estado";
$params[':f_estado'] = $f_estado;

$where_sql = " WHERE " . implode(" AND ", $where_clauses);

// Texto descriptivo del filtro activo para el membrete
if ($f_desde !== '' && $f_hasta !== '') {
    $textoPeriodo = ($f_desde === $f_hasta)
        ? 'Fecha: ' . date('d/m/Y', strtotime($f_desde))
        : 'Período: ' . date('d/m/Y', strtotime($f_desde)) . ' al ' . date('d/m/Y', strtotime($f_hasta));
} elseif ($f_desde !== '') {
    $textoPeriodo = 'Desde: ' . date('d/m/Y', strtotime($f_desde));
} else {
    $textoPeriodo = 'Hasta: ' . date('d/m/Y', strtotime($f_hasta));
}

$estadosLegibles = [
    'Pendiente'  => 'Pendiente de Seña',
    'Confirmado' => 'Confirmado',
    'Pagado'     => 'Pagado (Finalizado)',
    'Cancelado'  => 'Cancelado'
];
$textoEstado = $estadosLegibles[$f_estado] ?? $f_estado;
$textoCancha = ($f_cancha !== '') ? $f_cancha : 'Todas las canchas';
$resumenFiltro = "{$textoPeriodo} | Cancha: {$textoCancha} | Estado: {$textoEstado}";

// --- CLASE PDF CON MEMBRETE INSTITUCIONAL Y LOGO ---
class PDF extends FPDF {
    public $usuarioEmisor = "";
    public $resumenFiltro = "";

    public function txt($str) {
        return mb_convert_encoding((string)$str, 'ISO-8859-1', 'UTF-8');
    }

    function Header() {
        // Banda superior institucional (#2B1B54)
        $this->SetFillColor(43, 27, 84);
        $this->Rect(10, 10, 190, 24, 'F');

        // Búsqueda automática del logo del complejo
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

        // Nombre del complejo
        $this->SetXY($inicioTextoX, 13);
        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor(255, 255, 255);
        $this->Cell($anchoTitulo, 8, $this->txt('PLANETA FÚTBOL / PÁDEL'), 0, 2, 'L');

        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(220, 215, 235);
        $this->Cell($anchoTitulo, 6, $this->txt('Sistema de Gestión de Canchas y Reservas'), 0, 0, 'L');

        // Tipo de reporte (Derecha dentro de la banda)
        $this->SetXY(125, 14);
        $this->SetFont('Arial', 'B', 11);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(70, 7, $this->txt('REPORTE DE RESERVAS'), 0, 2, 'R');

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(220, 215, 235);
        $this->Cell(70, 5, $this->txt('Turnos Filtrados'), 0, 0, 'R');

        // Caja de metadatos debajo del banner
        $this->SetXY(10, 34);
        $this->SetFillColor(244, 242, 248);
        $this->SetDrawColor(210, 205, 225);
        $this->Rect(10, 34, 190, 14, 'DF');

        $this->SetXY(14, 36);
        $this->SetFont('Arial', 'B', 8.5);
        $this->SetTextColor(43, 27, 84);
        $this->Cell(125, 5, $this->txt($this->resumenFiltro), 0, 0, 'L');

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(80, 80, 80);
        $this->Cell(57, 5, $this->txt('Emitido: ' . date('d/m/Y H:i') . ' hs'), 0, 1, 'R');

        $this->SetX(14);
        $this->Cell(182, 5, $this->txt('Generado por: ' . $this->usuarioEmisor), 0, 1, 'L');

        $this->Ln(5);

        // Cabecera de la tabla (Total = 190mm)
        $this->SetFillColor(43, 27, 84);
        $this->SetDrawColor(205, 205, 215);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 9);

        $this->Cell(45, 9, $this->txt('Cliente'), 1, 0, 'C', true);
        $this->Cell(32, 9, $this->txt('Cancha'), 1, 0, 'C', true);
        $this->Cell(23, 9, $this->txt('Fecha'), 1, 0, 'C', true);
        $this->Cell(34, 9, $this->txt('Horario'), 1, 0, 'C', true);
        $this->Cell(24, 9, $this->txt('Estado'), 1, 0, 'C', true);
        $this->Cell(32, 9, $this->txt('WhatsApp'), 1, 1, 'C', true);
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
$pdf->resumenFiltro = $resumenFiltro;

$pdf->AddPage();
$pdf->SetDrawColor(205, 205, 215);
$pdf->SetLineWidth(0.2);
$pdf->SetFont('Arial', '', 8.5);
$pdf->SetTextColor(40, 40, 40);

$sql = "SELECT c.nombre, c.apellido, ca.tipo_cancha, r.hora_inicio, r.hora_fin, r.estado, c.telefono 
        FROM reservas r 
        LEFT JOIN clientes c ON r.clientes_idclientes = c.idclientes 
        JOIN cancha ca ON r.cancha_idcancha = ca.idcancha 
        $where_sql 
        ORDER BY r.hora_inicio ASC";
$stmt = $conexion->prepare($sql);
$stmt->execute($params);

$contador = 0;

while ($f = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $esPar = ($contador % 2 === 1);
    $pdf->SetFillColor($esPar ? 244 : 255, $esPar ? 242 : 255, $esPar ? 248 : 255);

    $cliente = trim(($f['nombre'] ?? '') . ' ' . ($f['apellido'] ?? ''));
    if ($cliente === '') {
        $cliente = 'Sin cliente registrado';
    }

    $fecha = date("d-m-Y", strtotime($f['hora_inicio']));
    $horario = date("H:i", strtotime($f['hora_inicio'])) . " a " . date("H:i", strtotime($f['hora_fin'])) . " hs";
    $estado = strtoupper($f['estado'] ?? 'PENDIENTE');
    $telefono = !empty($f['telefono']) ? $f['telefono'] : '-';

    $pdf->Cell(45, 8.5, $pdf->txt($cliente), 'LRB', 0, 'C', true);
    $pdf->Cell(32, 8.5, $pdf->txt($f['tipo_cancha']), 'RB', 0, 'C', true);
    $pdf->Cell(23, 8.5, $pdf->txt($fecha), 'RB', 0, 'C', true);
    $pdf->Cell(34, 8.5, $pdf->txt($horario), 'RB', 0, 'C', true);
    $pdf->Cell(24, 8.5, $pdf->txt($estado), 'RB', 0, 'C', true);
    $pdf->Cell(32, 8.5, $pdf->txt($telefono), 'RB', 1, 'C', true);

    $contador++;
}

// Fila final de resumen
if ($contador > 0) {
    $pdf->SetFillColor(229, 223, 242);
    $pdf->SetTextColor(43, 27, 84);
    $pdf->SetFont('Arial', 'B', 9.5);
    $pdf->Cell(190, 9, $pdf->txt('TOTAL DE RESERVAS EXPORTADAS: ' . $contador), 1, 1, 'C', true);
} else {
    $pdf->SetFillColor(255, 255, 255);
    $pdf->Cell(190, 9, $pdf->txt('No se encontraron reservas para el período y estado seleccionados.'), 'LRB', 1, 'C', true);
}

if (ob_get_length()) {
    ob_end_clean();
}
$pdf->Output('I', 'Reporte_Reservas_' . date('Y-m-d') . '.pdf');
?>
