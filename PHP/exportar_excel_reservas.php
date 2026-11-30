<?php
require_once '../vendor/autoload.php';
require_once 'conexion.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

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

// Texto descriptivo del filtro activo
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

// 1. Crear el libro y configurar la hoja activa
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Listado de Reservas');

// 2. Título principal combinado (Columnas A hasta G)
$sheet->mergeCells('A1:G1');
$sheet->setCellValue('A1', 'REPORTE DE RESERVAS - PLANETA FÚTBOL / PÁDEL');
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

// Subtítulo con filtro aplicado y fecha de emisión
$sheet->mergeCells('A2:G2');
$sheet->setCellValue('A2', $resumenFiltro . '  |  Generado el: ' . date('d/m/Y H:i') . ' hs');
$sheet->getStyle('A2')->applyFromArray([
    'font' => [
        'bold' => true,
        'size' => 10,
        'color' => ['rgb' => '2B1B54']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'F4F2F8']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ]
]);
$sheet->getRowDimension(2)->setRowHeight(22);

// 3. Cabeceras de la tabla (Fila 4)
$cabeceras = [
    'Cliente',
    'Cancha',
    'Fecha',
    'Horario Inicio',
    'Horario Fin',
    'Estado',
    'WhatsApp/Tel'
];
$sheet->fromArray($cabeceras, null, 'A4');

$sheet->getStyle('A4:G4')->applyFromArray([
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
$sql = "SELECT c.nombre, c.apellido, ca.tipo_cancha, r.hora_inicio, r.hora_fin, r.estado, c.telefono 
        FROM reservas r 
        LEFT JOIN clientes c ON r.clientes_idclientes = c.idclientes 
        JOIN cancha ca ON r.cancha_idcancha = ca.idcancha 
        $where_sql 
        ORDER BY r.hora_inicio ASC";

$stmt = $conexion->prepare($sql);
$stmt->execute($params);

$fila = 5;
$totalReservas = 0;

while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $nombreCompleto = trim(($r['nombre'] ?? '') . ' ' . ($r['apellido'] ?? ''));
    if ($nombreCompleto === '') {
        $nombreCompleto = 'Sin cliente registrado';
    }

    $estado = strtoupper($r['estado'] ?? 'PENDIENTE');
    $telefono = !empty($r['telefono']) ? (string)$r['telefono'] : '-';

    $sheet->setCellValue('A' . $fila, $nombreCompleto);
    $sheet->setCellValue('B' . $fila, $r['tipo_cancha']);
    $sheet->setCellValue('C' . $fila, date('d-m-Y', strtotime($r['hora_inicio'])));
    $sheet->setCellValue('D' . $fila, date('H:i', strtotime($r['hora_inicio'])) . ' hs');
    $sheet->setCellValue('E' . $fila, date('H:i', strtotime($r['hora_fin'])) . ' hs');
    $sheet->setCellValue('F' . $fila, $estado);
    $sheet->setCellValueExplicit('G' . $fila, $telefono, DataType::TYPE_STRING);

    $colorFondo = ($fila % 2 === 0) ? 'F4F2F8' : 'FFFFFF';

    $sheet->getStyle("A{$fila}:G{$fila}")->applyFromArray([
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
    $totalReservas++;
}

// 5. Fila de resumen al final
if ($totalReservas > 0) {
    $sheet->mergeCells("A{$fila}:G{$fila}");
    $sheet->setCellValue("A{$fila}", "TOTAL DE RESERVAS EXPORTADAS: {$totalReservas}");
    $sheet->getStyle("A{$fila}:G{$fila}")->applyFromArray([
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
    $sheet->mergeCells('A5:G5');
    $sheet->setCellValue('A5', 'No se encontraron reservas para el período y estado seleccionados.');
    $sheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
}

// 6. Autoajustar el ancho de las columnas
foreach (range('A', 'G') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// 7. Limpiar buffer y descargar archivo .xlsx
if (ob_get_length()) {
    ob_end_clean();
}

$nombreArchivo = 'Reporte_Reservas_' . date('Y-m-d') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>
