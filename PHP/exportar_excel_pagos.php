<?php
session_start();
if (!isset($_SESSION['usuario_nombre'])) {
    header("Location: ../html/login.php");
    exit();
}

require_once '../vendor/autoload.php';
require_once 'conexion.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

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
    $where .= " AND (clientes.nombre LIKE :busqueda OR clientes.apellido LIKE :busqueda) ";
    $params[':busqueda'] = "%$busqueda%";
}

if ($f_estado === 'Completado') {
    $where .= " AND (pagos.estado = 'Completado' OR pagos.estado IS NULL) ";
} elseif ($f_estado === 'Anulado') {
    $where .= " AND pagos.estado = 'Anulado' ";
}

if ($f_metodo !== 'Todos' && $f_metodo !== '') {
    $where .= " AND pagos.metodo_pago = :metodo ";
    $params[':metodo'] = $f_metodo;
}

if ($sql_desde !== '' && $sql_hasta !== '') {
    $where .= " AND pagos.fecha_pago BETWEEN :f_desde AND :f_hasta ";
    $params[':f_desde'] = $sql_desde . ' 00:00:00';
    $params[':f_hasta'] = $sql_hasta . ' 23:59:59';
}

// 1. Crear el libro y configurar la hoja activa
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Historial de Pagos');

// 2. Título principal combinado (Columnas A hasta F)
$sheet->mergeCells('A1:F1');
$sheet->setCellValue('A1', 'HISTORIAL DE PAGOS - PLANETA FÚTBOL / PÁDEL');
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

// Subtítulo con filtros aplicados y fecha de emisión
$infoRango = ($sql_desde !== '' && $sql_hasta !== '')
    ? 'Período: ' . date('d/m/Y', strtotime($sql_desde)) . ' al ' . date('d/m/Y', strtotime($sql_hasta))
    : 'Todos los períodos';
$infoFiltros = "$infoRango | Estado: $f_estado | Método: $f_metodo" . ($busqueda !== '' ? " | Cliente: $busqueda" : '') . ' | Generado: ' . date('d/m/Y H:i');

$sheet->mergeCells('A2:F2');
$sheet->setCellValue('A2', $infoFiltros);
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
$cabeceras = [
    'Nro de Pago',
    'Monto Pagado',
    'Método de Pago',
    'Fecha de Pago',
    'Cliente',
    'Cancha Reservada'
];
$sheet->fromArray($cabeceras, null, 'A4');

$sheet->getStyle('A4:F4')->applyFromArray([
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

// 4. Consulta SQL filtrada y carga de filas (a partir de la fila 5)
$sql = "SELECT pagos.idpagos, pagos.monto, pagos.metodo_pago, pagos.fecha_pago, clientes.nombre, clientes.apellido, cancha.tipo_cancha 
        FROM pagos 
        INNER JOIN reservas ON pagos.reservas_idreservas = reservas.idreservas 
        INNER JOIN clientes ON reservas.clientes_idclientes = clientes.idclientes 
        INNER JOIN cancha ON reservas.cancha_idcancha = cancha.idcancha 
        $where
        ORDER BY pagos.idpagos DESC";

$stmtPagos = $conexion->prepare($sql);
$stmtPagos->execute($params);
$fila = 5;

while ($f = $stmtPagos->fetch(PDO::FETCH_ASSOC)) {
    $fechaFormateada = !empty($f['fecha_pago']) ? date('d/m/Y H:i', strtotime($f['fecha_pago'])) : '-';

    $sheet->setCellValue('A' . $fila, '#' . $f['idpagos']);
    $sheet->setCellValue('B' . $fila, (float)$f['monto']);
    $sheet->setCellValue('C' . $fila, ucfirst($f['metodo_pago']));
    $sheet->setCellValue('D' . $fila, $fechaFormateada);
    $sheet->setCellValue('E' . $fila, $f['nombre'] . ' ' . $f['apellido']);
    $sheet->setCellValue('F' . $fila, $f['tipo_cancha']);

    $sheet->getStyle('B' . $fila)->getNumberFormat()->setFormatCode('$ #,##0.00');

    $colorFondo = ($fila % 2 === 0) ? 'F4F2F8' : 'FFFFFF';

    $sheet->getStyle("A{$fila}:F{$fila}")->applyFromArray([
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
}

// 5. Fila de Total Recaudado al final
if ($fila > 5) {
    $ultimaFilaDatos = $fila - 1;
    $sheet->setCellValue('A' . $fila, 'TOTAL RECAUDADO');
    $sheet->setCellValue('B' . $fila, "=SUM(B5:B{$ultimaFilaDatos})");
    $sheet->getStyle('B' . $fila)->getNumberFormat()->setFormatCode('$ #,##0.00');

    $sheet->getStyle("A{$fila}:F{$fila}")->applyFromArray([
        'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '2B1B54']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5DFF2']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        'borders' => [
            'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '2B1B54']],
            'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '2B1B54']]
        ]
    ]);
    $sheet->getRowDimension($fila)->setRowHeight(24);
} else {
    $sheet->mergeCells('A5:F5');
    $sheet->setCellValue('A5', 'No hay pagos registrados para los filtros seleccionados.');
    $sheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
}

// 6. Autoajustar el ancho de las columnas
foreach (range('A', 'F') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// 7. Descargar el archivo .xlsx
if (ob_get_length()) {
    ob_end_clean();
}

$nombreArchivo = 'Historial_Pagos_' . date('Y-m-d') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>
