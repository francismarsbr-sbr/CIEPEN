<?php
require_once('../modelo/conexion.php');

class EstatusController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function obtenerTodos() {
        $sql = "SELECT id_estatus, nestatus FROM estatus ORDER BY id_estatus ASC";
        $res = pg_query($this->conexion, $sql);
        $datos = [];
        while ($row = pg_fetch_assoc($res)) {
            $datos[] = $row;
        }
        return $datos;
    }
}

// --- Manejo de peticiones ---
$controller = new EstatusController();

function respuesta($success, $message, $data = null) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['accion'])) respuesta(false, 'Acción no especificada');

    switch ($input['accion']) {
        case 'listar':
            $estatus = $controller->obtenerTodos();
            respuesta(true, 'Lista de estatus', $estatus);
            break;

        default:
            respuesta(false, 'Acción no válida');
    }
}
?>
