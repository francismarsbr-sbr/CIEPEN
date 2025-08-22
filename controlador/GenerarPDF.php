<?php
require_once(__DIR__ . '/../libs/tcpdf/tcpdf.php'); // Ajusta esta ruta si es necesario

// Leer datos JSON desde JS
$input = json_decode(file_get_contents("php://input"), true);

// Validar entrada
if (!isset($input['data']) || !is_array($input['data']) || count($input['data']) === 0 || empty($input['titulo'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Datos o título faltante']);
    exit;
}

$titulo = $input['titulo'];
$datos = $input['data'];
$columnas = array_keys($datos[0]);
file_put_contents(__DIR__ . "/debug_pdf_data.json", json_encode($datos, JSON_PRETTY_PRINT));

// Alias personalizados para encabezados
$aliasColumnas = [
    'id' => 'ID',
    'nmarca' => 'Nombre',
    'nombre' => 'Nombre',
    'fecha' => 'Fecha',
    'tecnico' => 'Técnico',
    'estado' => 'Estado',
    'id_equipo' => 'ID Equipo',
    'tipo' => 'Tipo',
    'ubicacion' => 'Ubicación',
    'id_consumible' => 'ID',
    'tipo_movimiento' => 'Movimiento',
    'id_repuesto' => 'ID',
    'stock' => 'Stock',
    // Agrega más si lo deseas
];

// Crear PDF
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Configuración general
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Sistema');
$pdf->SetTitle($titulo);
$pdf->SetMargins(15, 20, 15);
$pdf->SetAutoPageBreak(TRUE, 15);
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 10);

// Agregar logo (ajusta la ruta si es necesario)
$logoPath = realpath(__DIR__ . '/../vista/images/ciepe2.jpg');
if (file_exists($logoPath)) {
    $pdf->Image($logoPath, 15, 10, 30);
}

// Título
$html = '<h2 style="text-align:center;">' . htmlspecialchars($titulo) . '</h2><br><br>';
$html .= '<table border="1" cellpadding="4"><thead><tr>';

// Encabezados de tabla
foreach ($columnas as $col) {
    $nombreColumna = isset($aliasColumnas[$col]) ? $aliasColumnas[$col] : ucfirst($col);
    $html .= '<th style="background-color:#e0e0e0;">' . htmlspecialchars($nombreColumna) . '</th>';
}
$html .= '</tr></thead><tbody>';

// Filas de datos
foreach ($datos as $fila) {
    $html .= '<tr>';
    foreach ($columnas as $col) {
        $valor = isset($fila[$col]) ? htmlspecialchars($fila[$col]) : '';
        $html .= '<td>' . $valor . '</td>';
    }
    $html .= '</tr>';
}

$html .= '</tbody></table>';

// Escribir contenido al PDF
$pdf->writeHTML($html, true, false, true, false, '');

// Salida del PDF
$pdf->Output('Reporte_' . date('Ymd_His') . '.pdf', 'I');
