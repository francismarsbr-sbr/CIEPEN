<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once('../modelo/conexion.php');

class CargosController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function registrarCargo($ncargo, $id_estatus) {
        try {
            $sql = "INSERT INTO cargo (ncargo, id_estatus) VALUES ($1, $2)";
            $resultado = pg_query_params($this->conexion, $sql, [$ncargo, $id_estatus]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al registrar cargo: " . $e->getMessage());
            return false;
        }
    }

    public function modificarCargo($id, $ncargo, $id_estatus) {
        try {
            $sql = "UPDATE cargo SET ncargo = $1, id_estatus = $2 WHERE id = $3";
            $resultado = pg_query_params($this->conexion, $sql, [$ncargo, $id_estatus, $id]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al modificar cargo: " . $e->getMessage());
            return false;
        }
    }

    public function cambiarEstatusPorid($id, $nuevoEstatus) {
        try {
            $sql = "UPDATE cargo SET id_estatus = $1 WHERE id = $2";
            $resultado = pg_query_params($this->conexion, $sql, [$nuevoEstatus, $id]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al cambiar estatus: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerCargos() {
        try {
            $sql = "SELECT
                        c.id,
                        c.ncargo,
                        COALESCE(e.nestatus, 'Sin estatus') AS estatus,
                        c.id_estatus
                    FROM cargo c
                    LEFT JOIN estatus e ON c.id_estatus = e.id_estatus
                    ORDER BY c.id ASC";

            $resultado = pg_query($this->conexion, $sql);
            $cargos = [];

            if ($resultado) {
                while ($row = pg_fetch_assoc($resultado)) {
                    $cargos[] = $row;
                }
                pg_free_result($resultado);
            }

            return $cargos;
        } catch (Exception $e) {
            error_log("Error al obtener cargos: " . $e->getMessage());
            return [];
        }
    }
    public function asignarPermisos($cargo_id, $permisos = []) {
    try {
        // Primero eliminamos los permisos actuales (opcional según lógica)
        $sqlEliminar = "DELETE FROM cargo_funcion WHERE cargo_id = $1";
        pg_query_params($this->conexion, $sqlEliminar, [$cargo_id]);

        // Insertamos los permisos nuevos
        foreach ($permisos as $funcion_id) {
            $sqlInsert = "INSERT INTO cargo_funcion (cargo_id, funcion_id) VALUES ($1, $2)";
            pg_query_params($this->conexion, $sqlInsert, [$cargo_id, $funcion_id]);
        }
        return true;
    } catch (Exception $e) {
        error_log("Error al asignar permisos: " . $e->getMessage());
        return false;
    }
}
public function obtenerPermisosPorCargo($id_cargo) {
    try {
        $sql = "SELECT f.id_funcion, f.nombre_funcion
                FROM funcion f
                INNER JOIN cargo_funcion cf ON f.id_funcion = cf.id_funcion
                WHERE cf.id_cargo = $1";
        $resultado = pg_query_params($this->conexion, $sql, [$id_cargo]);
        $permisos = [];
        if ($resultado) {
            while ($row = pg_fetch_assoc($resultado)) {
                $permisos[] = $row;
            }
            pg_free_result($resultado);
        }
        return $permisos;
    } catch (Exception $e) {
        error_log("Error al obtener permisos: " . $e->getMessage());
        return [];
    }
}

    public function obtenerCargoPorid($id) {
        try {
            $sql = "SELECT
                        c.id,
                        c.ncargo,
                        c.id_estatus,
                        e.nestatus AS nombre_estatus
                    FROM cargo c
                    LEFT JOIN estatus e ON c.id_estatus = e.id_estatus
                    WHERE c.id = $1";

            $resultado = pg_query_params($this->conexion, $sql, [$id]);

            if ($resultado && pg_num_rows($resultado) > 0) {
                return pg_fetch_assoc($resultado);
            } else {
                return null;
            }
        } catch (Exception $e) {
            error_log("Error al obtener cargo por ID: " . $e->getMessage());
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
$controller = new CargosController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['accion'])) {
        enviarRespuesta(false, 'Acción no especificada');
    }

    switch ($input['accion']) {
        case 'registrar':
            $resultado = $controller->registrarCargo($input['ncargo'], $input['id_estatus']);
            enviarRespuesta($resultado, $resultado ? 'Cargo registrado exitosamente' : 'Error al registrar cargo');
            break;

        case 'modificar':
            $resultado = $controller->modificarCargo(
                $input['modid_cargo'],
                $input['modncargo'],
                $input['modestatus']
            );
            enviarRespuesta($resultado, $resultado ? 'Cargo modificado correctamente' : 'Error al modificar cargo');
            break;

        case 'cambiarEstatus':
            $resultado = $controller->cambiarEstatusPorid($input['id_cargo'], $input['nuevoEstatus']);
            enviarRespuesta($resultado, $resultado ? 'Estatus actualizado correctamente' : 'Error al cambiar estatus');
            break;

        case 'listar':
            $resultado = $controller->obtenerCargos();
            enviarRespuesta(true, 'Lista de Cargos', $resultado);
            break;

        case 'verPorid':
            $cargo = $controller->obtenerCargoPorid($input['id_cargo']);
            enviarRespuesta(!!$cargo, $cargo ? 'Cargo encontrado' : 'Cargo no encontrado', $cargo);
            break;
            case 'asignarPermisos':
    $resultado = $controller->asignarPermisos($input['id_cargo'], $input['permisos']);
    enviarRespuesta($resultado, $resultado ? 'Permisos asignados correctamente' : 'Error al asignar permisos');
    break;

    case 'obtenerPermisos':
    $permisos = $controller->obtenerPermisosPorCargo($input['id_cargo']);
    enviarRespuesta(true, 'Permisos obtenidos', $permisos);
    break;

        default:
            enviarRespuesta(false, 'Acción no válida');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['id_cargo'])) {
        $cargo = $controller->obtenerCargoPorid($_GET['id_cargo']);
        enviarRespuesta(!!$cargo, $cargo ? 'Cargo encontrado' : 'Cargo no encontrado', $cargo);
    }
}
