<?php
require_once(__DIR__ . '/../libs/tcpdf/tcpdf.php');

// Conexión a PostgreSQL
$conn = pg_connect("host=localhost dbname=ciepe3 user=postgres password=12345678");
if (!$conn) {
    die("Error al conectar a la base de datos.");
}

// Consulta con JOINs
$query = "SELECT 
    c.id, 
    c.nconsumible, 
    c.cantidad, 
    c.id_marca,
    ma.nmarca,
    c.estatus
FROM consumible c
LEFT JOIN marca ma ON c.id_marca = ma.id
ORDER BY c.id ASC;
";
$result = pg_query($conn, $query);
if (!$result) {
    die("Error al ejecutar la consulta.");
}

// Crear PDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('CIEPEN');
$pdf->SetTitle('Reporte de Consumibles');
$pdf->SetMargins(15, 20, 15);
$pdf->AddPage();

// Agregar logo (ajusta la ruta a tu imagen)
$logoPath = realpath(__DIR__ . '/../vista/images/ciepe2.jpg');
if (file_exists($logoPath)) {
    $pdf->Image($logoPath, 15, 10, 30);  
}


$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 15, 'Reporte de Consumible', 0, 1, 'C');


$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 10, 'Fecha: ' . date('d/m/Y'), 0, 1, 'C');


$pdf->Ln(5);

// Generar tabla en HTML
$html = '<table border="1" cellspacing="3" cellpadding="4">
    <tr style="background-color:#f2f2f2;">
        <th>ID</th>
        <th>Nombre</th>
        <th>Cantidad</th>
        <th>Marca</th>
        <th>Estatus</th>
    </tr>';
while ($row = pg_fetch_assoc($result)) {
    $html .= '<tr>';
    $html .= '<td>'.$row['id'].'</td>';
    $html .= '<td>'.$row['nconsumible'].'</td>';
    $html .= '<td>'.$row['cantidad'].'</td>';
    $html .= '<td>'.$row['nmarca'].'</td>';
     $html .= '<td>'.$row['estatus'].'</td>';
    $html .= '</tr>';
}
$html .= '</table>';

// Escribir contenido al PDF
$pdf->SetFont('helvetica', '', 10);
$pdf->writeHTML($html, true, false, true, false, '');

// Limpiar el búfer de salida para evitar errores
if (ob_get_contents()) {
    ob_end_clean();
}

// Salida del PDF
$pdf->Output('reporte_consumible.pdf', 'I');
exit;
?>

