<?php
require_once(__DIR__ . '/../libs/tcpdf/tcpdf.php');

// Conexión a PostgreSQL
$conn = pg_connect("host=localhost dbname=ciepe3 user=postgres password=12345678");
if (!$conn) {
    die("Error al conectar a la base de datos.");
}

// Consulta con JOINs
$query = "SELECT p.id, p.nombre, p.apellido, p.cedula, p.direccion, p.correo, 
                       g.ngradoinst AS grado, c.ncargo AS cargo, p.nombre_usuario, 
                       e.nestatus AS estatus, p.id_estatus, p.id_grado_instruccion, p.id_cargo
                FROM persona p
                LEFT JOIN grado_instruccion g ON p.id_grado_instruccion = g.id
                LEFT JOIN cargo c ON p.id_cargo = c.id
                LEFT JOIN estatus e ON p.id_estatus = e.id_estatus
                ORDER BY p.id ASC";
$result = pg_query($conn, $query);
if (!$result) {
    die("Error al ejecutar la consulta.");
}

// Crear PDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('CIEPEN');
$pdf->SetTitle('Reporte de Usuarios');
$pdf->SetMargins(15, 20, 15);
$pdf->AddPage();

// Agregar logo (ajusta la ruta a tu imagen)
$logoPath = realpath(__DIR__ . '/../vista/images/ciepe2.jpg');
if (file_exists($logoPath)) {
    $pdf->Image($logoPath, 15, 10, 30);  
}


$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 15, 'Reporte de Usuarios', 0, 1, 'C');


$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 10, 'Fecha: ' . date('d/m/Y'), 0, 1, 'C');


$pdf->Ln(5);

// Generar tabla en HTML
$html = '<table border="1" cellspacing="3" cellpadding="4">
    <tr style="background-color:#f2f2f2;">
        <th>ID</th>
        <th>Nombre</th>
        <th>Apellido</th>
        <th>Cedula</th>
        <th>Direccion</th>
        <th>Cargo</th>
        <th>Usuario</th>
        <th>Estatus</th>
    </tr>';
while ($row = pg_fetch_assoc($result)) {
    $html .= '<tr>';
    $html .= '<td>'.$row['id'].'</td>';
    $html .= '<td>'.$row['nombre'].'</td>';
    $html .= '<td>'.$row['apellido'].'</td>';
    $html .= '<td>'.$row['cedula'].'</td>';
    $html .= '<td>'.$row['direccion'].'</td>';
    $html .= '<td>'.$row['cargo'].'</td>';
    $html .= '<td>'.$row['nombre_usuario'].'</td>';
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
$pdf->Output('reporte_equipos.pdf', 'I');
exit;
?>

