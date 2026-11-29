<?php
require_once '../vendor/autoload.php';
require_once 'conexion.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$f_estado = isset($_GET['f_estado']) ? trim($_GET['f_estado']) : 'Activo';

$where_estado = "";
$etiqueta_estado = "Todos";
if ($f_estado === 'Activo') {
    $where_estado = " AND estado = 'Activo'";
    $etiqueta_estado = "Solo Activos";
} elseif ($f_estado === 'Inactivo') {
    $where_estado = " AND estado = 'Inactivo'";
    $etiqueta_estado = "Suspendidos";
}

// 1. Crear el libro y configurar la hoja activa
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Listado de Clientes');

// 2. Título principal combinado (Columnas A hasta E)
$sheet->mergeCells('A1:E1');
$sheet->setCellValue('A1', 'LISTADO DE CLIENTES (' . mb_strtoupper($etiqueta_estado, 'UTF-8') . ') - PLANETA FÚTBOL / PÁDEL');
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

// Subtítulo centrado
$subtitulo = 'Generado el: ' . date('d/m/Y H:i') . '  |  Estado: ' . $etiqueta_estado;
if ($busqueda !== '') {
    $subtitulo .= '  |  Búsqueda: "' . $busqueda . '"';
}

$sheet->mergeCells('A2:E2');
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
$cabeceras = ['Nombre', 'Apellido', 'DNI', 'Teléfono', 'Correo'];
$sheet->fromArray($cabeceras, null, 'A4');

$sheet->getStyle('A4:E4')->applyFromArray([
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

// 4. Consulta SQL y carga de filas (a partir de la fila 5)
$sql = "SELECT nombre, apellido, dni, telefono, correo FROM clientes 
        WHERE (dni LIKE :busqueda OR nombre LIKE :busqueda OR apellido LIKE :busqueda) $where_estado
        ORDER BY apellido ASC, nombre ASC";
$stmt = $conexion->prepare($sql);
$stmt->execute([':busqueda' => "%$busqueda%"]);

$fila = 5;
$totalClientes = 0;

while ($c = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $sheet->setCellValue('A' . $fila, $c['nombre']);
    $sheet->setCellValue('B' . $fila, $c['apellido']);
    $sheet->setCellValueExplicit('C' . $fila, (string)$c['dni'], DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('D' . $fila, (string)$c['telefono'], DataType::TYPE_STRING);
    $sheet->setCellValue('E' . $fila, $c['correo']);

    $colorFondo = ($fila % 2 === 0) ? 'F4F2F8' : 'FFFFFF';

    $sheet->getStyle("A{$fila}:E{$fila}")->applyFromArray([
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
    $totalClientes++;
}

// 5. Fila de resumen al final
if ($totalClientes > 0) {
    $sheet->mergeCells("A{$fila}:E{$fila}");
    $sheet->setCellValue("A{$fila}", "TOTAL DE CLIENTES LISTADOS: {$totalClientes}");
    $sheet->getStyle("A{$fila}:E{$fila}")->applyFromArray([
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
    $sheet->mergeCells('A5:E5');
    $sheet->setCellValue('A5', 'No se encontraron clientes para este filtro.');
    $sheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
}

// 6. Autoajustar el ancho de las columnas
foreach (range('A', 'E') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// 7. Limpiar buffer y descargar archivo .xlsx
if (ob_get_length()) {
    ob_end_clean();
}

$sufijoArchivo = ($f_estado === 'Inactivo') ? 'Suspendidos' : (($f_estado === 'Activo') ? 'Activos' : 'Todos');
$nombreArchivo = 'Reporte_Clientes_' . $sufijoArchivo . '_' . date('Y-m-d') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
