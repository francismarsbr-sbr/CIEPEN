<?php
require_once('../modelo/conexion.php');

class TipoController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

     public function registrarTipo($ntipo) {
        try {
           
            $sql = "INSERT INTO tipo (ntipo) VALUES ($1)";
            $result = pg_query_params($this->conexion, $sql, [$ntipo]);
            return $result !== false;
        } catch (Exception $m) {
            error_log("Excepción al registrar tipo: " . $n->getMessage());
            return false;
        }
    }

    public function modificarTipo($id, $ntipo) {
        $sql = "UPDATE tipo SET ntipo = $1 WHERE id_tipo = $2";
        return pg_query_params($this->conexion, $sql, [$ntipo, $id]) !== false;
    }


    public function obtenerTipos() {
        $sql = "SELECT t.id_tipo, t.ntipo
                FROM tipo t
                ORDER BY t.id_tipo ASC";
        $res = pg_query($this->conexion, $sql);
        $datos = [];
        while ($row = pg_fetch_assoc($res)) {
            $datos[] = $row;
        }
        return $datos;
    }

    public function obtenerTipoPorId($id) {
        $sql = "SELECT t.ntipo 
                FROM tipo t
                WHERE t.id_tipo = $1";
        $res = pg_query_params($this->conexion, $sql, [$id]);
        return pg_fetch_assoc($res);
    }
}

// --- Función para respuestas JSON ---
function respuesta($success, $message, $data = null) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// --- Controlador principal ---
$controller = new TipoController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['accion'])) respuesta(false, 'Acción no especificada');

    switch ($input['accion']) {
        case 'registrar':
            if (empty($input['ntipo'])) {
                respuesta(false, 'Faltan datos requeridos');
            }
            $ok = $controller->registrarTipo($input['ntipo']);
            respuesta($ok, $ok ? 'Tipo registrado correctamente' : 'Error al registrar');
            break;

        case 'modificar':
            $ok = $controller->modificarTipo($input['modid_tipo'], $input['modntipo']);
            respuesta($ok, $ok ? 'Tipo modificado correctamente' : 'Error al modificar');
            break;

        case 'listar':
            $tipos = $controller->obtenerTipos();
            respuesta(true, 'Lista de tipos', $tipos);
            break;

        case 'verPorId':
            $tipo = $controller->obtenerTipoPorId($input['id']);
            respuesta(!!$tipo, $tipo ? 'Tipo encontrado' : 'No encontrado', $tipo);
            break;

        default:
            respuesta(false, 'Acción no válida');
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id_tipo'])) {
    $tipo = $controller->obtenerTipoPorId($_GET['id_tipo']);
    respuesta(!!$tipo, $tipo ? 'Tipo encontrado' : 'Tipo no encontrado', $tipo);
}
