<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once('../modelo/conexion.php');

class TipoController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function registrarTipo($ntipo) {
        try {
            $sql = "INSERT INTO tipo (ntipo) VALUES ($1)";
            $resultado = pg_query_params($this->conexion, $sql, [$ntipo]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al registrar tipo: " . $e->getMessage());
            return false;
        }
    }

    public function modificarTipo($id_tipo, $ntipo) {
        try {
            $sql = "UPDATE tipo SET ntipo = $1 WHERE id_tipo = $2";
            $resultado = pg_query_params($this->conexion, $sql, [$ntipo, $id_tipo]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al modificar tipo: " . $e->getMessage());
            return false;
        }
    }

    public function eliminarTipo($id_tipo) {
        try {
            $sql = "DELETE FROM tipo WHERE id_tipo = $1";
            $resultado = pg_query_params($this->conexion, $sql, [$id_tipo]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al eliminar tipo: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerTipos() {
        try {
            $sql = "SELECT id_tipo, ntipo FROM tipo ORDER BY id_tipo ASC";
            $resultado = pg_query($this->conexion, $sql);
            $tipos = [];

            if ($resultado) {
                while ($row = pg_fetch_assoc($resultado)) {
                    $tipos[] = $row;
                }
                pg_free_result($resultado);
            }

            return $tipos;
        } catch (Exception $e) {
            error_log("Error al obtener tipos: " . $e->getMessage());
            return [];
        }
    }

    public function obtenerTipoPorId($id_tipo) {
        try {
            $sql = "SELECT id_tipo, ntipo FROM tipo WHERE id_tipo = $1";
            $resultado = pg_query_params($this->conexion, $sql, [$id_tipo]);

            if ($resultado && pg_num_rows($resultado) > 0) {
                return pg_fetch_assoc($resultado);
            } else {
                return null;
            }
        } catch (Exception $e) {
            error_log("Error al obtener tipo por ID: " . $e->getMessage());
            return null;
        }
    }
}

function enviarRespuesta($exito, $mensaje, $datos = null) {
    echo json_encode([
        'success' => $exito,
        'message' => $mensaje,
        'data' => $datos
    ]);
    exit;
}

// --- PETICIONES ---
$controller = new TipoController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['accion'])) {
        enviarRespuesta(false, 'Acción no especificada');
    }

    switch ($input['accion']) {
        case 'registrar':
            $resultado = $controller->registrarTipo($input['ntipo']);
            enviarRespuesta($resultado, $resultado ? 'Tipo registrado exitosamente' : 'Error al registrar tipo');
            break;

        case 'modificar':
            $resultado = $controller->modificarTipo(
                $input['id_tipo'],
                $input['ntipo']
            );
            enviarRespuesta($resultado, $resultado ? 'Tipo modificado correctamente' : 'Error al modificar tipo');
            break;

        case 'eliminar':
            $resultado = $controller->eliminarTipo($input['id_tipo']);
            enviarRespuesta($resultado, $resultado ? 'Tipo eliminado correctamente' : 'Error al eliminar tipo');
            break;

        case 'listar':
            $resultado = $controller->obtenerTipos();
            enviarRespuesta(true, 'Lista de Tipos', $resultado);
            break;

        case 'verPorId':
            $tipo = $controller->obtenerTipoPorId($input['id_tipo']);
            enviarRespuesta(!!$tipo, $tipo ? 'Tipo encontrado' : 'Tipo no encontrado', $tipo);
            break;

        default:
            enviarRespuesta(false, 'Acción no válida');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['id_tipo'])) {
        $tipo = $controller->obtenerTipoPorId($_GET['id_tipo']);
        enviarRespuesta(!!$tipo, $tipo ? 'Tipo encontrado' : 'Tipo no encontrado', $tipo);
    }
}
