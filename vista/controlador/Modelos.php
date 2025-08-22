<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once('../modelo/conexion.php');

class ModelosController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function registrarModelo($nmodelo) {
        try {
            $sql = "INSERT INTO modelo (nmodelo) VALUES ($1)";
            $resultado = pg_query_params($this->conexion, $sql, [$nmodelo]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al registrar modelo: " . $e->getMessage());
            return false;
        }
    }

    public function modificarModelo($id, $nmodelo) {
        try {
            $sql = "UPDATE modelo SET nmodelo = $1 WHERE id = $2";
            $resultado = pg_query_params($this->conexion, $sql, [$nmodelo, $id]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al modificar modelo: " . $e->getMessage());
            return false;
        }
    }


    public function obtenerModelos() {
        try {
            $sql = "SELECT
                        m.id,
                        m.nmodelo
                    FROM modelo m
                    ORDER BY m.id ASC";
            $resultado = pg_query($this->conexion, $sql);

            $modelos = [];
            if ($resultado) {
                while ($row = pg_fetch_assoc($resultado)) {
                    $modelos[] = $row;
                }
                pg_free_result($resultado);
            }
            return $modelos;
        } catch (Exception $e) {
            error_log("Error al obtener modelos: " . $e->getMessage());
            return [];
        }
    }

    public function obtenerModeloPorid($id) {
        try {
            $sql = "SELECT
                        m.id,
                        m.nmodelo
                    FROM modelo m
                    WHERE m.id = $1";
            $resultado = pg_query_params($this->conexion, $sql, [$id]);

            if ($resultado && pg_num_rows($resultado) > 0) {
                return pg_fetch_assoc($resultado);
            } else {
                return null;
            }
        } catch (Exception $e) {
            error_log("Error al obtener modelo por ID: " . $e->getMessage());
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
$controller = new ModelosController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['accion'])) {
        enviarRespuesta(false, 'Acción no especificada');
    }

    switch ($input['accion']) {
        case 'registrar':
            if (!isset($input['nmodelo']) || trim($input['nmodelo']) === '') {
                enviarRespuesta(false, 'El nombre del modelo es obligatorio');
            }
            $resultado = $controller->registrarModelo($input['nmodelo']);
            enviarRespuesta($resultado, $resultado ? 'Modelo registrado exitosamente' : 'Error al registrar modelo');
            break;

        case 'modificar':
            $resultado = $controller->modificarModelo(
                $input['modid_modelo'],
                $input['modnmodelo'],
            );
            enviarRespuesta($resultado, $resultado ? 'Modelo modificado correctamente' : 'Error al modificar modelo');
            break;

        case 'listar':
            $resultado = $controller->obtenerModelos();
            enviarRespuesta(true, 'Lista de Modelos', $resultado);
            break;

        case 'verPorid':
            $modelo = $controller->obtenerModeloPorid($input['id_modelo']);
            enviarRespuesta(!!$modelo, $modelo ? 'Modelo encontrado' : 'Modelo no encontrado', $modelo);
            break;

        default:
            enviarRespuesta(false, 'Acción no válida');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['id_modelo'])) {
        $modelo = $controller->obtenerModeloPorid($_GET['id_modelo']);
        enviarRespuesta(!!$modelo, $modelo ? 'Modelo encontrado' : 'Modelo no encontrado', $modelo);
    }
}
