<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['usuario_rol']) || !in_array(strtolower($_SESSION['usuario_rol']), ['duenio', 'dueño'])) {
    exit("Acceso denegado");
}
 
error_reporting(0);
ini_set('display_errors', 0);

require('../lib/fpdf/fpdf.php');
include 'conexion.php';

$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$f_rol    = isset($_GET['f_rol']) ? trim($_GET['f_rol']) : 'Todos';
$f_estado = isset($_GET['f_estado']) ? trim($_GET['f_estado']) : 'Todos';

// --- CLASE PDF CON MEMBRETE INSTITUCIONAL Y LOGO ---
class PDF extends FPDF {
    public $filtroTexto = "";
    public $usuarioEmisor = "";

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
        $this->Cell(70, 7, $this->txt('REPORTE DE PERSONAL'), 0, 2, 'R');

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(220, 215, 235);
        $this->Cell(70, 5, $this->txt('Listado de Usuarios y Roles'), 0, 0, 'R');

        // Caja de metadatos debajo del banner
        $this->SetXY(10, 34);
        $this->SetFillColor(244, 242, 248);
        $this->SetDrawColor(210, 205, 225);
        $this->Rect(10, 34, 190, 14, 'DF');

        $this->SetXY(14, 36);
        $this->SetFont('Arial', 'B', 8.5);
        $this->SetTextColor(43, 27, 84);
        $this->Cell(125, 5, $this->txt($this->filtroTexto), 0, 0, 'L');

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

        $this->Cell(42, 9, $this->txt('Usuario'), 1, 0, 'C', true);
        $this->Cell(38, 9, $this->txt('Rol'), 1, 0, 'C', true);
        $this->Cell(72, 9, $this->txt('Correo'), 1, 0, 'C', true);
        $this->Cell(38, 9, $this->txt('Estado'), 1, 1, 'C', true);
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
$pdf->SetAutoPageBreak(true, 22);

$detallesFiltro = [];
if ($busqueda !== '') {
    $detallesFiltro[] = 'Búsqueda: "' . $busqueda . '"';
}
if ($f_rol !== '' && $f_rol !== 'Todos') {
    $nombreRol = (strtolower($f_rol) === 'duenio') ? 'Dueño' : ucfirst($f_rol);
    $detallesFiltro[] = 'Rol: ' . $nombreRol;
} else {
    $detallesFiltro[] = 'Rol: Todos';
}
if ($f_estado === 'Activo') {
    $detallesFiltro[] = 'Estado: Activos';
} elseif ($f_estado === 'Inactivo') {
    $detallesFiltro[] = 'Estado: Suspendidos';
} else {
    $detallesFiltro[] = 'Estado: Todos';
}

$pdf->filtroTexto = implode(' | ', $detallesFiltro);
$pdf->usuarioEmisor = $_SESSION['usuario_nombre'] ?? 'Administrador';

$pdf->AddPage();
$pdf->SetDrawColor(205, 205, 215);
$pdf->SetLineWidth(0.2);
$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(40, 40, 40);

$where = " WHERE 1=1 ";
$params = [];

if ($busqueda !== '') {
    $where .= " AND (nombre LIKE :busqueda OR correo LIKE :busqueda) ";
    $params[':busqueda'] = "%$busqueda%";
}

if ($f_rol !== '' && $f_rol !== 'Todos') {
    if (in_array(strtolower($f_rol), ['duenio', 'dueño'])) {
        $where .= " AND LOWER(rol) IN ('duenio', 'dueño') ";
    } else {
        $where .= " AND rol = :rol ";
        $params[':rol'] = $f_rol;
    }
}

if ($f_estado === 'Activo') {
    $where .= " AND estado = 'Activo' ";
} elseif ($f_estado === 'Inactivo') {
    $where .= " AND estado = 'Inactivo' ";
}

$sql = "SELECT nombre, rol, correo, estado FROM usuario 
        $where 
        ORDER BY CASE rol 
            WHEN 'Duenio' THEN 1 
            WHEN 'Administrador' THEN 2 
            WHEN 'Recepcionista' THEN 3 
            ELSE 4 
        END ASC, idusuario ASC";
$stmt = $conexion->prepare($sql);
$stmt->execute($params);

$contador = 0;

while ($f = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $esPar = ($contador % 2 === 1);
    $pdf->SetFillColor($esPar ? 244 : 255, $esPar ? 242 : 255, $esPar ? 248 : 255);

    $correo = !empty($f['correo']) ? $f['correo'] : '-';
    $rol    = ucfirst($f['rol']);
    $estado = (strtolower($f['estado']) === 'inactivo') ? 'Suspendido (Inactivo)' : 'Activo';

    $pdf->Cell(42, 8.5, $pdf->txt($f['nombre']), 'LRB', 0, 'C', true);
    $pdf->Cell(38, 8.5, $pdf->txt($rol), 'RB', 0, 'C', true);
    $pdf->Cell(72, 8.5, $pdf->txt($correo), 'RB', 0, 'C', true);
    $pdf->Cell(38, 8.5, $pdf->txt($estado), 'RB', 1, 'C', true);

    $contador++;
}

// Fila final de resumen
if ($contador > 0) {
    $pdf->SetFillColor(229, 223, 242);
    $pdf->SetTextColor(43, 27, 84);
    $pdf->SetFont('Arial', 'B', 9.5);
    $pdf->Cell(190, 9, $pdf->txt('TOTAL DE PERSONAL LISTADO: ' . $contador), 1, 1, 'C', true);
} else {
    $pdf->SetFillColor(255, 255, 255);
    $pdf->Cell(190, 9, $pdf->txt('No se encontró personal con los filtros seleccionados.'), 'LRB', 1, 'C', true);
}

if (ob_get_length()) {
    ob_end_clean();
}

$pdf->Output('I', 'Reporte_Personal_' . date('Y-m-d') . '.pdf');
?>
