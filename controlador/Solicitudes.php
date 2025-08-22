<?php
require_once(__DIR__ . '/../libs/tcpdf/tcpdf.php');
require_once('../modelo/conexion.php');

class SolicitudesController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function listarSolicitudes() {
        try {
            $sql = "SELECT 
                        s.id,
                        s.id_mantenimiento,
                        s.observaciones_solicitud,
                        s.prioridad,
                        s.fecha_limite_requerida,
                        s.fecha_solicitud,
                        s.estatus_solicitud,
                        s.solicitado_por,
                        s.fecha_creacion
                    FROM solicitudes_compra s
                    ORDER BY s.fecha_solicitud DESC";

            $resultado = pg_query($this->conexion, $sql);
            $solicitudes = [];

            while ($row = pg_fetch_assoc($resultado)) {
                $this->actualizarEstatusSiSatisfecha($row['id']);
                $solicitudes[] = $row;
            }

            return $solicitudes;
        } catch (Exception $e) {
            error_log("Error al listar solicitudes: " . $e->getMessage());
            return [];
        }
    }

    public function obtenerDetalleSolicitud($id_solicitud) {
        try {
            $sql = "SELECT 
                        d.tipo_recurso,
                        d.nombre_recurso,
                        d.cantidad,
                        d.satisfecho
                    FROM solicitudes_compra_detalle d
                    WHERE d.id_solicitud = $1";

            $resultado = pg_query_params($this->conexion, $sql, [$id_solicitud]);
            $detalles = [];

            while ($row = pg_fetch_assoc($resultado)) {
                $detalles[] = $row;
            }

            return $detalles;
        } catch (Exception $e) {
            error_log("Error al obtener detalles: " . $e->getMessage());
            return [];
        }
    }

    public function obtenerSolicitudPorId($id_solicitud) {
        try {
            $this->actualizarEstatusSiSatisfecha($id_solicitud);

            $sql = "SELECT 
                        id,
                        id_mantenimiento,
                        observaciones_solicitud,
                        prioridad,
                        fecha_limite_requerida,
                        fecha_solicitud,
                        estatus_solicitud,
                        solicitado_por,
                        fecha_creacion
                    FROM solicitudes_compra
                    WHERE id = $1";

            $resultado = pg_query_params($this->conexion, $sql, [$id_solicitud]);

            if ($resultado && pg_num_rows($resultado) > 0) {
                return pg_fetch_assoc($resultado);
            }

            return null;
        } catch (Exception $e) {
            error_log("Error al obtener solicitud: " . $e->getMessage());
            return null;
        }
    }

    public function descargarPDF($id_solicitud) {
        if (ob_get_length()) {
            ob_end_clean();
        }

        $solicitud = $this->obtenerSolicitudPorId($id_solicitud);
        if (!$solicitud) {
            header("Content-Type: text/plain; charset=utf-8");
            echo "Solicitud no encontrada";
            exit;
        }

        $detalles = $this->obtenerDetalleSolicitud($id_solicitud);

        $pdf = new TCPDF();
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('CIEPEN');
        $pdf->SetTitle('Solicitud #' . $id_solicitud);
        $pdf->SetMargins(15, 20, 15);
        $pdf->AddPage();

        $html = '<h2>Solicitud de Compra</h2>';
        $html .= '<table cellpadding="4">
                    <tr><td><strong>ID:</strong></td><td>' . htmlspecialchars($solicitud['id']) . '</td></tr>
                    <tr><td><strong>Solicitado por:</strong></td><td>' . htmlspecialchars($solicitud['solicitado_por']) . '</td></tr>
                    <tr><td><strong>Fecha solicitud:</strong></td><td>' . htmlspecialchars($solicitud['fecha_solicitud']) . '</td></tr>
                    <tr><td><strong>Prioridad:</strong></td><td>' . htmlspecialchars($solicitud['prioridad']) . '</td></tr>
                    <tr><td><strong>Observaciones:</strong></td><td>' . nl2br(htmlspecialchars($solicitud['observaciones_solicitud'])) . '</td></tr>
                  </table>';

        $html .= '<h3>Detalles</h3>
                  <table border="1" cellpadding="4" cellspacing="0" style="border-collapse: collapse;">
                    <thead>
                      <tr style="background-color:#f2f2f2;">
                        <th><strong>Tipo</strong></th>
                        <th><strong>Nombre</strong></th>
                        <th><strong>Cantidad</strong></th>
                        <th><strong>Satisfecho</strong></th>
                      </tr>
                    </thead><tbody>';

        foreach ($detalles as $detalle) {
            $html .= '<tr>
                        <td>' . htmlspecialchars($detalle['tipo_recurso']) . '</td>
                        <td>' . htmlspecialchars($detalle['nombre_recurso']) . '</td>
                        <td>' . htmlspecialchars($detalle['cantidad']) . '</td>
                        <td>' . ($detalle['satisfecho'] ? '✅' : '❌') . '</td>
                      </tr>';
        }

        $html .= '</tbody></table>';

        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Output('Solicitud_' . $id_solicitud . '.pdf', 'I');
        exit;
    }

    private function actualizarEstatusSiSatisfecha($id_solicitud) {
        $sqlCheck = "SELECT COUNT(*) AS pendientes
                     FROM solicitudes_compra_detalle
                     WHERE id_solicitud = $1 AND satisfecho = false";

        $resCheck = pg_query_params($this->conexion, $sqlCheck, [$id_solicitud]);
        $row = pg_fetch_assoc($resCheck);

        if ($row && intval($row['pendientes']) === 0) {
            $sqlUpdate = "UPDATE solicitudes_compra
                          SET estatus_solicitud = 'completada'
                          WHERE id = $1 AND estatus_solicitud != 'completada'";
            pg_query_params($this->conexion, $sqlUpdate, [$id_solicitud]);
        }
    }
}

function enviarRespuesta($success, $message, $data = null) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data
    ]);
    exit;
}

$controller = new SolicitudesController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['accion'])) {
        enviarRespuesta(false, 'Acción no especificada');
    }

    switch ($input['accion']) {
        case 'listar_solicitudes':
            $data = $controller->listarSolicitudes();
            enviarRespuesta(true, 'Solicitudes listadas correctamente', $data);
            break;

        case 'ver_detalle':
            if (empty($input['id_solicitud'])) {
                enviarRespuesta(false, 'ID de solicitud no proporcionado');
            }

            $data = $controller->obtenerDetalleSolicitud($input['id_solicitud']);
            enviarRespuesta(true, 'Detalle de solicitud obtenido', $data);
            break;

        default:
            enviarRespuesta(false, 'Acción no válida');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['descargar'])) {
    $controller->descargarPDF($_GET['descargar']);
}
