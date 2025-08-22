<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once('../modelo/conexion.php');

class FuncionController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function registrarFuncion($nfuncion, $descripcion, $modulo) {
        try {
            $estatusActivo = 1;
            $sql = "INSERT INTO funcion (nfuncion, descripcion, modulo, id_estatus) VALUES ($1, $2, $3, $4)";
            $resultado = pg_query_params($this->conexion, $sql, [$nfuncion, $descripcion, $modulo, $estatusActivo]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al registrar Permiso: " . $e->getMessage());
            return false;
        }
    }

    public function modificarFuncion($id, $nfuncion, $modulo, $descripcion, $id_estatus) {
        try {
            $sql = "UPDATE funcion SET nfuncion = $1, descripcion = $2, modulo = $3, id_estatus = $4 WHERE id = $5";
            $resultado = pg_query_params($this->conexion, $sql, [$nfuncion, $descripcion, $modulo, $id_estatus, $id]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al modificar el Permiso: " . $e->getMessage());
            return false;
        }
    }

    public function cambiarEstatusPorid($id, $nuevoEstatus) {
        try {
            $sql = "UPDATE funcion SET id_estatus = $1 WHERE id = $2";
            $resultado = pg_query_params($this->conexion, $sql, [$nuevoEstatus, $id]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al cambiar estatus: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerTodosParaSelect() {
        $sql = "SELECT id, nfuncion FROM funcion ORDER BY nfuncion ASC";
        $res = pg_query($this->conexion, $sql);
        $datos = [];
        while ($row = pg_fetch_assoc($res)) {
            $datos[] = $row;
        }
        return $datos;
    }

    public function obtenerFuncion($limite = null, $offset = null) {
        try {
            $sql = "SELECT f.id, f.nfuncion, f.descripcion, f.id_estatus, e.nestatus, f.modulo
                    FROM funcion f
                    LEFT JOIN estatus e ON f.id_estatus = e.id_estatus
                    ORDER BY f.id ASC";

            if ($limite !== null && $offset !== null) {
                $sql .= " LIMIT $1 OFFSET $2";
                $resultado = pg_query_params($this->conexion, $sql, [$limite, $offset]);
            } else {
                $resultado = pg_query($this->conexion, $sql);
            }

            $funciones = [];
            if ($resultado) {
                while ($row = pg_fetch_assoc($resultado)) {
                    $funciones[] = $row;
                }
                pg_free_result($resultado);
            }

            return $funciones;
        } catch (Exception $e) {
            error_log("Error al obtener funciones: " . $e->getMessage());
            return [];
        }
    }

    public function contarFunciones() {
        try {
            $sql = "SELECT COUNT(*) AS total FROM funcion";
            $res = pg_query($this->conexion, $sql);
            $row = pg_fetch_assoc($res);
            return intval($row['total']);
        } catch (Exception $e) {
            error_log("Error al contar funciones: " . $e->getMessage());
            return 0;
        }
    }

    public function obtenerFuncionPorid($id) {
        try {
            $sql = "SELECT f.id, f.nfuncion, f.descripcion, f.modulo, f.id_estatus, e.nestatus AS nombre_estatus
                    FROM funcion f
                    LEFT JOIN estatus e ON f.id_estatus = e.id_estatus
                    WHERE f.id = $1";
            $resultado = pg_query_params($this->conexion, $sql, [$id]);
            return ($resultado && pg_num_rows($resultado) > 0) ? pg_fetch_assoc($resultado) : null;
        } catch (Exception $e) {
            error_log("Error al obtener funcion por ID: " . $e->getMessage());
            return null;
        }
    }

    public function obtenerFuncionesAgrupadasPorModulo() {
        try {
            $sql = "SELECT f.id, f.nfuncion, f.descripcion, f.id_estatus, e.nestatus, f.modulo
                    FROM funcion f
                    LEFT JOIN estatus e ON f.id_estatus = e.id_estatus
                    ORDER BY f.modulo, f.nfuncion";
            $resultado = pg_query($this->conexion, $sql);
            $agrupadas = [];
            while ($row = pg_fetch_assoc($resultado)) {
                $modulo = $row['modulo'] ?: 'Sin Módulo';
                $agrupadas[$modulo][] = $row;
            }
            return $agrupadas;
        } catch (Exception $e) {
            error_log("Error al obtener funciones agrupadas: " . $e->getMessage());
            return [];
        }
    }

    public function listarFuncionesParaCargo($id_cargo) {
        try {
            $sql = "SELECT f.id, f.nfuncion, f.descripcion,
                           CASE WHEN cf.funcion_id IS NOT NULL THEN TRUE ELSE FALSE END AS asignado
                    FROM funcion f
                    LEFT JOIN cargo_funcion cf ON cf.funcion_id = f.id AND cf.cargo_id = $1
                    ORDER BY f.nfuncion ASC";
            $result = pg_query_params($this->conexion, $sql, [$id_cargo]);
            $funciones = [];
            while ($row = pg_fetch_assoc($result)) {
                $funciones[] = [
                    'id' => $row['id'],
                    'nfuncion' => $row['nfuncion'],
                    'descripcion' => $row['descripcion'],
                    'asignado' => $row['asignado'] === 't'
                ];
            }
            return $funciones;
        } catch (Exception $e) {
            error_log("Error al listar funciones para cargo: " . $e->getMessage());
            return [];
        }
    }

    public function asignarPermisos($id_cargo, $permisos) {
        $conn = Conexion::conectar();
        try {
            pg_query($conn, 'BEGIN');

            $deleteQuery = "DELETE FROM cargo_funcion WHERE cargo_id = $1";
            $deleteResult = pg_query_params($conn, $deleteQuery, [$id_cargo]);

            if (!$deleteResult) {
                throw new Exception("Error al eliminar permisos anteriores.");
            }

            if (!empty($permisos)) {
                $insertQuery = "INSERT INTO cargo_funcion (cargo_id, funcion_id) VALUES ($1, $2)";
                foreach ($permisos as $funcion_id) {
                    $insertResult = pg_query_params($conn, $insertQuery, [$id_cargo, intval($funcion_id)]);
                    if (!$insertResult) {
                        throw new Exception("Error al insertar permiso: $funcion_id");
                    }
                }
            }

            pg_query($conn, 'COMMIT');
            return ['success' => true, 'message' => 'Permisos asignados correctamente'];
        } catch (Exception $e) {
            pg_query($conn, 'ROLLBACK');
            error_log("Error en asignarPermisos: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al asignar permisos: ' . $e->getMessage()];
        }
    }
}

// ========== RESPUESTA JSON ==========

function enviarRespuesta($exito, $mensaje, $datos = null) {
    echo json_encode([
        'success' => $exito,
        'message' => $mensaje,
        'data' => $datos
    ]);
    exit;
}

// ========== PETICIONES ==========

$controller = new FuncionController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['accion'])) {
        enviarRespuesta(false, 'Acción no especificada');
    }

    switch ($input['accion']) {
        case 'registrar':
            $res = $controller->registrarFuncion(
                $input['nfuncion'],
                $input['descripcion'],
                $input['modulo']
            );
            enviarRespuesta($res, $res ? 'Permiso registrado exitosamente' : 'Error al registrar el permiso');
            break;

        case 'modificar':
            $res = $controller->modificarFuncion(
                $input['modid_funcion'],
                $input['modnfuncion'],
                $input['modmodulo'],
                $input['moddescripcion'],
                $input['modestatus']
            );
            enviarRespuesta($res, $res ? 'Permiso modificado correctamente' : 'Error al modificar el permiso');
            break;

        case 'cambiarEstatus':
            $res = $controller->cambiarEstatusPorid($input['id_funcion'], $input['nuevoEstatus']);
            enviarRespuesta($res, $res ? 'Estatus actualizado correctamente' : 'Error al cambiar estatus');
            break;

        case 'listar':
            $res = $controller->obtenerFuncion();
            enviarRespuesta(true, 'Lista de Permisos', $res);
            break;

        case 'listarParaSelect':
            $res = $controller->obtenerTodosParaSelect();
            enviarRespuesta(true, 'Lista de Permisos para Select', $res);
            break;

        case 'listarAgrupadoPorModulo':
            $res = $controller->obtenerFuncionesAgrupadasPorModulo();
            enviarRespuesta(true, 'Permisos agrupados por módulo', $res);
            break;

        case 'listarPaginado':
            $pagina = isset($input['pagina']) ? (int)$input['pagina'] : 1;
            $limite = isset($input['limite']) ? (int)$input['limite'] : 10;
            $offset = ($pagina - 1) * $limite;
            $datos = $controller->obtenerFuncion($limite, $offset);
            $total = $controller->contarFunciones();
            enviarRespuesta(true, 'Lista paginada de Permisos', [
                'datos' => $datos,
                'total' => $total,
                'pagina' => $pagina,
                'limite' => $limite
            ]);
            break;

        case 'verPorid':
            $funcion = $controller->obtenerFuncionPorid($input['id_funcion']);
            enviarRespuesta(!!$funcion, $funcion ? 'Permiso encontrado' : 'Permiso no encontrado', $funcion);
            break;

        case 'listarParaCargo':
            if (!isset($input['id_cargo'])) {
                enviarRespuesta(false, 'ID de cargo no especificado');
            }
            $res = $controller->listarFuncionesParaCargo($input['id_cargo']);
            enviarRespuesta(true, 'Permisos por cargo', $res);
            break;

        case 'asignarPermisos':
            if (!isset($input['id_cargo']) || !isset($input['permisos'])) {
                enviarRespuesta(false, 'Datos incompletos para asignar permisos');
            }
            $res = $controller->asignarPermisos($input['id_cargo'], $input['permisos']);
            enviarRespuesta($res['success'], $res['message']);
            break;

        default:
            enviarRespuesta(false, 'Acción no válida');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['id_funcion'])) {
        $funcion = $controller->obtenerFuncionPorid($_GET['id_funcion']);
        enviarRespuesta(!!$funcion, $funcion ? 'Permiso encontrado' : 'Permiso no encontrado', $funcion);
    }
}
