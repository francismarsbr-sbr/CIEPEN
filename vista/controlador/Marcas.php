<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once('../modelo/conexion.php');

class MarcasController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar(); // Debe retornar una conexión pg_connect
    }

    public function registrarMarca($nmarca) {
        try {
            $sql = "INSERT INTO marca (nmarca) VALUES ($1)";
            $result = pg_query_params($this->conexion, $sql, [$nmarca]);
            return $result !== false;
        } catch (Exception $m) {
            error_log("Excepción al registrar marca: " . $m->getMessage());
            return false;
        }
    }

public function obtenerMarcas() {
    try {
        $sql = "SELECT
                    m.id AS id,
                    m.nmarca
                FROM marca m
                ORDER BY m.id ASC";

        $resultado = pg_query($this->conexion, $sql);

        $marcas = [];
        if ($resultado) {
            while ($row = pg_fetch_assoc($resultado)) {
                $marcas[] = $row;
            }
            pg_free_result($resultado);
        }

        return $marcas;
    } catch (Exception $e) {
        error_log("Excepción al obtener marcas: " . $e->getMessage());
        return [];
    }
}

    public function obtenerMarcaPorid($id_marca) {
        try {
            $sql = "SELECT
                        m.id AS id,
                        m.nmarca
                    FROM marca m
                    WHERE m.id = $1";
    
            $resultado = pg_query_params($this->conexion, $sql, [$id_marca]);
    
            if ($resultado && pg_num_rows($resultado) > 0) {
                return pg_fetch_assoc($resultado);
            } else {
                return null;
            }
        } catch (Exception $e) {
            error_log("Error al obtener marca por ID: " . $e->getMessage());
            return null;
        }
    }

    public function modificarMarca($id, $nmarca) {
        try {
            $sql = "UPDATE marca SET nmarca = $1 WHERE id = $2";
            $resultado = pg_query_params($this->conexion, $sql, [$nmarca, $id]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al modificar marca: " . $e->getMessage());
            return false;
        }
    }

    

    public function obtenerModelos() {
        $sql = "SELECT id_modelo, nmodelo FROM modelo ORDER BY nmodelo ASC";
        $resultado = pg_query($this->conexion, $sql);
        $modelos = [];
        while ($row = pg_fetch_assoc($resultado)) {
            $modelos[] = $row;
        }
        return $modelos;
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

$controller = new MarcasController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['accion'])) {
        enviarRespuesta(false, 'Acción no especificada');
    }

    switch ($input['accion']) {
        case 'registrar':
            if (!isset($input['nmarca']) || trim($input['nmarca']) === '') {
                enviarRespuesta(false, "Campo requerido faltante: nmarca");
            }

            $resultado = $controller->registrarMarca($input['nmarca']);
            enviarRespuesta($resultado, $resultado ? 'Marca registrada exitosamente' : 'Error al registrar Marca');
            break;

        case 'modificar':
            $id = $input['modid_marca'];
            $nmarca = $input['modnmarca'];
        
            $resultado = $controller->modificarMarca($id, $nmarca);
            enviarRespuesta($resultado, $resultado ? 'Marca modificada correctamente' : 'Error al modificar marca');
            break;

        case 'listar':
            $resultado = $controller->obtenerMarcas();
            enviarRespuesta(true, 'Lista de Marcas', $resultado);
            break;

        case 'verPorid':
            if (empty($input['id_marca'])) {
                enviarRespuesta(false, 'id no proporcionado');
            }
            $marca = $controller->obtenerMarcaPorid($input['id_marca']);
            enviarRespuesta(!!$marca, $marca ? 'Marca encontrada' : 'Marca no encontrada', $marca);
            break;

        default:
            enviarRespuesta(false, 'Acción no válida');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['id_marca'])) {
        $id_marca = $_GET['id_marca'] ?? '';
        $marca = $controller->obtenerMarcaPorid($id_marca);
        enviarRespuesta(!!$marca, $marca ? 'Marca encontrada' : 'Marca no encontrada', $marca);
    }
}
