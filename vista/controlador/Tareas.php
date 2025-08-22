<?php
require_once('../modelo/conexion.php');

class TareaController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function registrarTarea($tipo_equipo, $descripcion) {
        try {
            $sql = "INSERT INTO tareas_mantenimiento (tipo_equipo, descripcion) VALUES ($1, $2)";
            $result = pg_query_params($this->conexion, $sql, [$tipo_equipo, $descripcion]);
            return $result !== false;
        } catch (Exception $e) {
            error_log("Error al registrar tarea: " . $e->getMessage());
            return false;
        }
    }

    public function modificarTarea($id, $tipo_equipo, $descripcion) {
        $sql = "UPDATE tareas_mantenimiento SET tipo_equipo = $1, descripcion = $2 WHERE id = $3";
        return pg_query_params($this->conexion, $sql, [$tipo_equipo, $descripcion, $id]) !== false;
    }

    public function obtenerTareas() {
        $sql = "SELECT id, tipo_equipo, descripcion FROM tareas_mantenimiento ORDER BY id ASC";
        $res = pg_query($this->conexion, $sql);
        $datos = [];
        while ($row = pg_fetch_assoc($res)) {
            $datos[] = $row;
        }
        return $datos;
    }
   public function obtenerTareasPorTipo($tipo_equipo) {
    $sql = "SELECT id, descripcion 
            FROM tareas_mantenimiento 
            WHERE LOWER(tipo_equipo) = LOWER($1)";
    
    $res = pg_query_params($this->conexion, $sql, [$tipo_equipo]);

    $datos = [];
    while ($row = pg_fetch_assoc($res)) {
        $datos[] = $row;
    }
    return $datos;
}

    public function obtenerTareaPorId($id) {
        $sql = "SELECT id, tipo_equipo, descripcion FROM tareas_mantenimiento WHERE id = $1";
        $res = pg_query_params($this->conexion, $sql, [$id]);
        return pg_fetch_assoc($res);
    }
}

// Función para respuestas JSON
function respuesta($success, $message, $data = null) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// --- Controlador principal ---
$controller = new TareaController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['accion'])) respuesta(false, 'Acción no especificada');

    switch ($input['accion']) {
        case 'registrar':
            if (empty($input['tipo_equipo']) || empty($input['descripcion'])) {
                respuesta(false, 'Faltan datos requeridos');
            }
            $ok = $controller->registrarTarea($input['tipo_equipo'], $input['descripcion']);
            respuesta($ok, $ok ? 'Tarea registrada correctamente' : 'Error al registrar');
            break;

        case 'modificar':
            $ok = $controller->modificarTarea($input['id'], $input['tipo_equipo'], $input['descripcion']);
            respuesta($ok, $ok ? 'Tarea modificada correctamente' : 'Error al modificar');
            break;

        case 'listar':
            $tareas = $controller->obtenerTareas();
            respuesta(true, 'Lista de tareas', $tareas);
            break;
            case 'tareasPorTipo':
    if (empty($input['tipo_equipo'])) respuesta(false, 'Tipo de equipo requerido');
    $tareas = $controller->obtenerTareasPorTipo($input['tipo_equipo']);
    respuesta(true, 'Tareas cargadas', $tareas);
    break;

        case 'verPorId':
            $tarea = $controller->obtenerTareaPorId($input['id']);
            respuesta(!!$tarea, $tarea ? 'Tarea encontrada' : 'No encontrada', $tarea);
            break;

        default:
            respuesta(false, 'Acción no válida');
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $tarea = $controller->obtenerTareaPorId($_GET['id']);
    respuesta(!!$tarea, $tarea ? 'Tarea encontrada' : 'No encontrada', $tarea);
}
