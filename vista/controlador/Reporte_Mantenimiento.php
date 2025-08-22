<?php
require_once(__DIR__ . '/../libs/tcpdf/tcpdf.php');

// Conexión a PostgreSQL
$conn = pg_connect("host=localhost dbname=ciepe3 user=postgres password=12345678");
if (!$conn) {
    die("Error al conectar a la base de datos.");
}

// Consulta con JOINs
$query = "SELECT m.id, e.nequipo, e.serial, tm.ntmantenimiento AS ntipo_mantenimiento,
                           m.fecha AS fecha, m.observaciones, m.estatus_mant,
                           m.id_equipo, m.id_tipo_mantenimiento
                 FROM mantenimiento m
                 LEFT JOIN equipo e ON m.id_equipo = e.id 
                 LEFT JOIN tipo_mantenimiento tm ON m.id_tipo_mantenimiento = tm.id
ORDER BY m.id;
";
$result = pg_query($conn, $query);
if (!$result) {
    die("Error al ejecutar la consulta.");
}

// Crear PDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('CIEPEN');
$pdf->SetTitle('Reporte de Mantenimientos');
$pdf->SetMargins(15, 20, 15);
$pdf->AddPage();

// Agregar logo (ajusta la ruta a tu imagen)
$logoPath = realpath(__DIR__ . '/../vista/images/ciepe2.jpg');
if (file_exists($logoPath)) {
    $pdf->Image($logoPath, 15, 10, 30);  
}


$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 15, 'Reporte de Mantenimientos', 0, 1, 'C');


$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 10, 'Fecha: ' . date('d/m/Y'), 0, 1, 'C');


$pdf->Ln(5);

// Generar tabla en HTML
$html = '<table border="1" cellspacing="3" cellpadding="4">
    <tr style="background-color:#f2f2f2;">
        <th>ID</th>
        <th>Equipo</th>
        <th>Serial</th>
        <th>Tipo de Mantenimiento</th>
        <th>Fecha</th>
        <th>Observaciones</th>
        <th>Estatus</th>
    </tr>';
while ($row = pg_fetch_assoc($result)) {
    $html .= '<tr>';
    $html .= '<td>'.$row['id'].'</td>';
    $html .= '<td>'.$row['nequipo'].'</td>';
    $html .= '<td>'.$row['serial'].'</td>';
    $html .= '<td>'.$row['ntipo_mantenimiento'].'</td>';
    $html .= '<td>'.$row['fecha'].'</td>';
    $html .= '<td>'.$row['observaciones'].'</td>';
    $html .= '<td>'.$row['estatus_mant'].'</td>';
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
$pdf->Output('reporte_equipos.pdf', 'I');
exit;
?>

