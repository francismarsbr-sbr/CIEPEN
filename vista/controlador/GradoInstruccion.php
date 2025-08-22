<?php
require_once('../modelo/conexion.php');

class GradoInstruccionController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function registrarGrado($ngradoinst) {
        try {
            $id_estatus = 1; // Estatus activo por defecto
            $sql = "INSERT INTO grado_instruccion (ngradoinst, id_estatus) VALUES ($1, $2)";
            $resultado = pg_query_params($this->conexion, $sql, [$ngradoinst, $id_estatus]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al registrar grado: " . $e->getMessage());
            return false;
        }
    }

    public function modificarGrado($id, $ngradoinst, $id_estatus) {
        try {
            $sql = "UPDATE grado_instruccion SET ngradoinst = $1, id_estatus = $2 WHERE id = $3";
            $resultado = pg_query_params($this->conexion, $sql, [$ngradoinst, $id_estatus, $id]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al modificar grado: " . $e->getMessage());
            return false;
        }
    }

    public function cambiarEstatus($id, $nuevoEstatus) {
        try {
            $sql = "UPDATE grado_instruccion SET id_estatus = $1 WHERE id = $2";
            $resultado = pg_query_params($this->conexion, $sql, [$nuevoEstatus, $id]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al cambiar estatus: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerGradoPorId($id) {
        $sql = "SELECT g.id, g.ngradoinst, g.id_estatus, e.nestatus AS nombre_estatus
                FROM grado_instruccion g
                LEFT JOIN estatus e ON g.id_estatus = e.id_estatus
                WHERE g.id = $1";
        $resultado = pg_query_params($this->conexion, $sql, [$id]);
        return pg_fetch_assoc($resultado);
    }

    public function obtenerGrados() {
        $sql = "SELECT g.id, g.ngradoinst, COALESCE(e.nestatus, 'Sin estatus') AS estatus, g.id_estatus
                FROM grado_instruccion g
                LEFT JOIN estatus e ON g.id_estatus = e.id_estatus
                ORDER BY g.id ASC";
        $resultado = pg_query($this->conexion, $sql);
        $grados = [];

        while ($row = pg_fetch_assoc($resultado)) {
            $grados[] = $row;
        }

        return $grados;
    }
}

// Controlador de solicitudes
$controller = new GradoInstruccionController();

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
        case 'registrar':
            if (!isset($input['ngradoinst'])) {
                respuesta(false, 'Faltan campos requeridos');
            }
            $resultado = $controller->registrarGrado($input['ngradoinst']);
            respuesta($resultado, $resultado ? 'Grado registrado correctamente' : 'Error al registrar grado');
            break;

        case 'modificar':
            $resultado = $controller->modificarGrado($input['modid_grado'], $input['modngradoinst'], $input['modestatus']);
            respuesta($resultado, $resultado ? 'Grado modificado correctamente' : 'Error al modificar grado');
            break;

        case 'cambiarEstatus':
            $resultado = $controller->cambiarEstatus($input['id_grado'], $input['nuevoEstatus']);
            respuesta($resultado, $resultado ? 'Estatus actualizado correctamente' : 'Error al actualizar estatus');
            break;

        case 'listar':
            $grados = $controller->obtenerGrados();
            respuesta(true, 'Lista de Grados de Instrucción', $grados);
            break;

        case 'verPorId':
            $grado = $controller->obtenerGradoPorId($input['id_grado']);
            respuesta(!!$grado, $grado ? 'Grado encontrado' : 'No encontrado', $grado);
            break;

        default:
            respuesta(false, 'Acción no válida');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id_grado'])) {
    $grado = $controller->obtenerGradoPorId($_GET['id_grado']);
    respuesta(!!$grado, $grado ? 'Grado encontrado' : 'No encontrado', $grado);
}
