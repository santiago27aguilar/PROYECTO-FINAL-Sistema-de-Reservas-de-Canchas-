<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['usuario_rol']) || !in_array(strtolower($_SESSION['usuario_rol']), ['duenio', 'dueño'])) {
    exit("Acceso denegado");
}

error_reporting(0);
ini_set('display_errors', 0);

require_once '../vendor/autoload.php';
require_once 'conexion.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$f_rol    = isset($_GET['f_rol']) ? trim($_GET['f_rol']) : 'Todos';
$f_estado = isset($_GET['f_estado']) ? trim($_GET['f_estado']) : 'Todos';

// 1. Crear el libro y configurar la hoja activa
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Listado de Personal');

// 2. Título principal combinado (Columnas A hasta D)
$sheet->mergeCells('A1:D1');
$sheet->setCellValue('A1', 'LISTADO DEL PERSONAL REGISTRADO - PLANETA FÚTBOL / PÁDEL');
$sheet->getStyle('A1')->applyFromArray([
    'font' => [
        'bold' => true,
        'size' => 14,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '2B1B54']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ]
]);
$sheet->getRowDimension(1)->setRowHeight(32);

// Subtítulo con descripción clara de los filtros aplicados
$detallesFiltro = [];
if ($busqueda !== '') {
    $detallesFiltro[] = 'Búsqueda: "' . $busqueda . '"';
}
if ($f_rol !== '' && $f_rol !== 'Todos') {
    $nombreRol = (strtolower($f_rol) === 'duenio') ? 'Dueño' : ucfirst($f_rol);
    $detallesFiltro[] = 'Rol: ' . $nombreRol;
} else {
    $detallesFiltro[] = 'Rol: Todos los roles';
}

if ($f_estado === 'Activo') {
    $detallesFiltro[] = 'Estado: Activos';
} elseif ($f_estado === 'Inactivo') {
    $detallesFiltro[] = 'Estado: Suspendidos (Inactivos)';
} else {
    $detallesFiltro[] = 'Estado: Todos los empleados';
}

$subtitulo = 'Generado el: ' . date('d/m/Y H:i') . ' hs  |  ' . implode('  •  ', $detallesFiltro);

$sheet->mergeCells('A2:D2');
$sheet->setCellValue('A2', $subtitulo);
$sheet->getStyle('A2')->applyFromArray([
    'font' => [
        'italic' => false,
        'size' => 10,
        'color' => ['rgb' => '555555']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ]
]);
$sheet->getRowDimension(2)->setRowHeight(20);

// 3. Cabeceras de la tabla (Fila 4)
$cabeceras = ['Usuario', 'Rol', 'Correo', 'Estado'];
$sheet->fromArray($cabeceras, null, 'A4');

$sheet->getStyle('A4:D4')->applyFromArray([
    'font' => [
        'bold' => true,
        'size' => 11,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '2B1B54']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => '000000']
        ]
    ]
]);
$sheet->getRowDimension(4)->setRowHeight(24);

// 4. Consulta SQL filtrada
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

$fila = 5;
$totalPersonal = 0;

while ($u = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $correo = !empty($u['correo']) ? $u['correo'] : '-';
    $rol    = ucfirst($u['rol']);
    $estado = (strtolower($u['estado']) === 'inactivo') ? 'Suspendido (Inactivo)' : 'Activo';

    $sheet->setCellValue('A' . $fila, $u['nombre']);
    $sheet->setCellValue('B' . $fila, $rol);
    $sheet->setCellValue('C' . $fila, $correo);
    $sheet->setCellValue('D' . $fila, $estado);

    $colorFondo = ($fila % 2 === 0) ? 'F4F2F8' : 'FFFFFF';

    $sheet->getStyle("A{$fila}:D{$fila}")->applyFromArray([
        'font' => ['name' => 'Arial', 'size' => 10],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => $colorFondo]
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['rgb' => 'CCCCCC']
            ]
        ]
    ]);
    $sheet->getRowDimension($fila)->setRowHeight(20);
    $fila++;
    $totalPersonal++;
}

// 5. Fila de resumen al final
if ($totalPersonal > 0) {
    $sheet->mergeCells("A{$fila}:D{$fila}");
    $sheet->setCellValue("A{$fila}", "TOTAL DE PERSONAL LISTADO: {$totalPersonal}");
    $sheet->getStyle("A{$fila}:D{$fila}")->applyFromArray([
        'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '2B1B54']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5DFF2']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders' => [
            'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '2B1B54']],
            'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '2B1B54']]
        ]
    ]);
    $sheet->getRowDimension($fila)->setRowHeight(24);
} else {
    $sheet->mergeCells('A5:D5');
    $sheet->setCellValue('A5', 'No se encontró personal con los filtros seleccionados.');
    $sheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
}

// 6. Autoajustar el ancho de las columnas
foreach (range('A', 'D') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// 7. Limpiar buffer y descargar archivo .xlsx
if (ob_get_length()) {
    ob_end_clean();
}

$nombreArchivo = 'Reporte_Personal_' . date('Y-m-d') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>
