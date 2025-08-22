<?php
require_once('../modelo/conexion.php');

class OrdenController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function registrar($id_investigador, $id_equipo, $id_incidencia, $fecha, $hora, $observacion) {
        // Usamos el valor 1 como ID del estatus "pendiente"
        $sql = "INSERT INTO orden_servicio (id_investigador, id_equipo, id_incidencia, fecha, hora, observacion, estatus_orden_id) 
                VALUES ($1, $2, $3, $4, $5, $6, $7)";
        
        // Agregamos el ID 1 al final del arreglo de parámetros
        $result = pg_query_params($this->conexion, $sql, [
            $id_investigador, 
            $id_equipo, 
            $id_incidencia, 
            $fecha, 
            $hora, 
            $observacion, 
            1 // ID de "pendiente"
        ]);
        
        return $result !== false;
    }

    public function modificar($id, $id_investigador, $id_equipo, $id_incidencia, $fecha, $hora, $observacion) {
        $sql = "UPDATE orden_servicio 
                SET id_investigador=$1, id_equipo=$2, id_incidencia=$3, fecha=$4, hora=$5, observacion=$6 
                WHERE id=$7";
        return pg_query_params($this->conexion, $sql, [$id_investigador, $id_equipo, $id_incidencia, $fecha, $hora, $observacion, $id]) !== false;
    }

    public function obtenerTodos() {
        $filtroInvestigador = isset($_POST['filtroInvestigador']) ? pg_escape_string($_POST['filtroInvestigador']) : '';
        $filtroEquipo = isset($_POST['filtroEquipo']) ? pg_escape_string($_POST['filtroEquipo']) : '';
        $filtroIncidencia = isset($_POST['filtroIncidencia']) ? pg_escape_string($_POST['filtroIncidencia']) : '';

        $sql = "SELECT o.id, p.nombre || ' ' || p.apellido AS investigador, e.nequipo, i.nincidencia,
                       o.fecha, o.hora, o.observacion, o.estatus_orden_id,
                       o.id_investigador, o.id_equipo, o.id_incidencia
                FROM orden_servicio o
                LEFT JOIN persona p ON o.id_investigador = p.id 
                LEFT JOIN equipo e ON o.id_equipo = e.id
                LEFT JOIN incidencia i ON o.id_incidencia = i.id
                WHERE 1=1";

        if ($filtroInvestigador) {
            $sql .= " AND LOWER(p.nombre || ' ' || p.apellido) LIKE LOWER('%" . $filtroInvestigador . "%')";
        }
        if ($filtroEquipo) {
            $sql .= " AND LOWER(e.nequipo) LIKE LOWER('%" . $filtroEquipo . "%')";
        }
        if ($filtroIncidencia) {
            $sql .= " AND LOWER(i.nincidencia) LIKE LOWER('%" . $filtroIncidencia . "%')";
        }

        $sql .= " ORDER BY o.fecha ASC";
        $res = pg_query($this->conexion, $sql);

        $datos = [];
        while ($row = pg_fetch_assoc($res)) {
            $datos[] = $row;
        }

        return $datos;
    }

    public function obtenerPorId($id) {
        $sql = "SELECT o.*, p.nombre || ' ' || p.apellido AS investigador, e.nequipo, i.nincidencia
                FROM orden_servicio o
                LEFT JOIN persona p ON o.id_investigador = p.id
                LEFT JOIN equipo e ON o.id_equipo = e.id
                LEFT JOIN incidencia i ON o.id_incidencia = i.id
                WHERE o.id = $1";
        $res = pg_query_params($this->conexion, $sql, [$id]);
        return $res ? pg_fetch_assoc($res) : false;
    }

    public function actualizarEstatus($id_orden, $nuevo_estatus_nombre) {
        // Mapeo de nombres a IDs
        $estatus_map = [
            'pendiente' => 1,
            'en espera' => 2,
            'procesado' => 3
        ];
    
        // Validación: Verificamos que el estatus ingresado exista
        if (!isset($estatus_map[$nuevo_estatus_nombre])) {
            return false; // O lanza una excepción si prefieres
        }
    
        // Obtenemos el ID correspondiente
        $nuevo_estatus_id = $estatus_map[$nuevo_estatus_nombre];
    
        // Ejecutamos la actualización
        $sql = "UPDATE orden_servicio SET estatus_orden_id = $1 WHERE id = $2";
        $result = pg_query_params($this->conexion, $sql, [$nuevo_estatus_id, $id_orden]);
    
        return $result !== false ? $nuevo_estatus_nombre : false;
    }
}

$controller = new OrdenController();

function respuesta($success, $message, $data = null) {
    header('Content-Type: application/json');
    try {
        $response = ['success' => $success, 'message' => $message, 'data' => $data];
        echo json_encode($response, JSON_THROW_ON_ERROR);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al procesar la respuesta']);
    }
    exit;
}

// Obtener datos tanto de POST como de input JSON
try {
    $input = json_decode(file_get_contents("php://input"), true, 512, JSON_THROW_ON_ERROR) ?? [];
} catch (Exception $e) {
    $input = [];
}
$postData = $_POST ?? [];
$data = array_merge($input, $postData);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($data['accion'])) {
        switch ($data['accion']) {
            case 'listar':
                $ordenes = $controller->obtenerTodos();
                respuesta(true, 'Órdenes obtenidas', $ordenes);
                break;
            case 'obtener':
                $id = $data['id'] ?? null;
                $o = $controller->obtenerPorId($id);
                respuesta((bool)$o, $o ? 'Orden encontrada' : 'No encontrada', $o);
                break;
            case 'actualizarEstatus':
                if (isset($data['id']) && isset($data['estatus'])) {
                    $ok = $controller->actualizarEstatus($data['id'], $data['estatus']);
                    respuesta($ok, $ok ? 'Estatus actualizado correctamente' : 'Error al actualizar estatus');
                } else {
                    respuesta(false, 'Datos incompletos para actualizar estatus');
                }
                break;
            case 'registrar':
                if (isset($data['investigador'], $data['equipo'], $data['incidencia'], $data['fecha'], $data['hora'], $data['observacion'])) {
                    $ok = $controller->registrar($data['investigador'], $data['equipo'], $data['incidencia'], $data['fecha'], $data['hora'], $data['observacion']);
                    respuesta($ok, $ok ? 'Registrado correctamente' : 'Error al registrar');
                } else {
                    respuesta(false, 'Datos incompletos para registrar');
                }
                break;
            case 'modificar':
                if (isset($data['modid'], $data['modinvestigador'], $data['modequipo'], $data['modincidencia'], $data['modfecha'], $data['modhora'], $data['modobservacion'])) {
                    $ok = $controller->modificar($data['modid'], $data['modinvestigador'], $data['modequipo'], $data['modincidencia'], $data['modfecha'], $data['modhora'], $data['modobservacion']);
                    respuesta($ok, $ok ? 'Modificado correctamente' : 'Error al modificar');
                } else {
                    respuesta(false, 'Datos incompletos para modificar');
                }
                break;
            default:
                respuesta(false, 'Acción no válida');
        }
    } else {
        respuesta(false, 'No se recibió ninguna acción');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $o = $controller->obtenerPorId($_GET['id']);
    respuesta((bool)$o, $o ? 'Orden encontrada' : 'No encontrada', $o);
} else {
    respuesta(false, 'Método no permitido');
}
?>
