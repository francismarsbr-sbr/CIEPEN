<?php
require_once('../modelo/conexion.php');

class EquipoController {
    protected $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function registrar($nequipo, $serial, $id_modelo, $id_marca, $id_tipo, $categoria_id, $tiempo_uso_limite, $extra = []) {
        error_log("Datos recibidos: " . print_r($extra, true));

        $checkSql = "SELECT 1 FROM equipo WHERE nequipo = $1 LIMIT 1";
        $checkResult = pg_query_params($this->conexion, $checkSql, [$nequipo]);

        if (pg_num_rows($checkResult) > 0) {
            return false;
        }

        pg_query($this->conexion, "BEGIN");

        try {
            $id_estatus = 1;

            $sql = "INSERT INTO equipo (nequipo, serial, id_modelo, id_marca, id_tipo, categoria_id, tiempo_uso_limite, id_estatus)
                    VALUES ($1, $2, $3, $4, $5, $6, $7, $8) RETURNING id";
            $res = pg_query_params($this->conexion, $sql, [
                $nequipo, $serial, $id_modelo, $id_marca, $id_tipo, $categoria_id, $tiempo_uso_limite, $id_estatus
            ]);

            if (!$res || pg_num_rows($res) === 0) {
                throw new Exception("No se pudo insertar el equipo.");
            }

            $row = pg_fetch_assoc($res);
            $idEquipo = $row['id'];

            switch ($id_tipo) {
                case "1":
                    $voltaje = $extra['voltaje'] ?? null;
                    $potencia = $extra['potencia'] ?? null;
                    $consumo = $extra['consumo'] ?? null;
                    $rpm = $extra['rpm'] ?? null;
                    $frecuencia = $extra['frecuencia'] ?? null;
                    $sql = "INSERT INTO electrico (id_equipo, voltaje, potencia, consumo, rpm, frecuencia)
                            VALUES ($1, $2, $3, $4, $5, $6)";
                    pg_query_params($this->conexion, $sql, [$idEquipo, $voltaje, $potencia, $consumo, $rpm, $frecuencia]);
                    break;

                case "2":
                    $rvm = $extra['rvm'] ?? null;
                    if (empty($rvm)) {
                        error_log("Error: 'rvm' es obligatorio para el tipo 'Mecánico'.");
                        throw new Exception("El valor de 'rvm' es obligatorio para el tipo Mecánico.");
                    }
                    $sql = "INSERT INTO mecanico (id_equipo, rvm) VALUES ($1, $2)";
                    pg_query_params($this->conexion, $sql, [$idEquipo, $rvm]);
                    break;

                case "3":
                    $voltaje = $extra['voltaje'] ?? null;
                    $consumo = $extra['consumo'] ?? null;
                    $btu = $extra['btu'] ?? null;
                    $sql = "INSERT INTO refrigeracion (id_equipo, voltaje, consumo, btu) VALUES ($1, $2, $3, $4)";
                    pg_query_params($this->conexion, $sql, [$idEquipo, $voltaje, $consumo, $btu]);
                    break;
            }

            if ($idEquipo) {
                if (isset($extra['componentes']) && is_array($extra['componentes'])) {
                    foreach ($extra['componentes'] as $idComponente) {
                        $sqlPuente = "INSERT INTO equipo_componente (id_equipo, id_componente) VALUES ($1, $2)";
                        pg_query_params($this->conexion, $sqlPuente, [$idEquipo, $idComponente]);
                    }
                }
                pg_query($this->conexion, "COMMIT");
                return $idEquipo;
            } else {
                pg_query($this->conexion, "ROLLBACK");
                return false;
            }
        } catch (Exception $e) {
            pg_query($this->conexion, "ROLLBACK");
            error_log("Error al registrar el equipo: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerComponentesPorEquipo($idEquipo) {
        $sql = "SELECT id_componente FROM equipo_componente WHERE id_equipo = $1";
        $res = pg_query_params($this->conexion, $sql, [$idEquipo]);
        $componentes = [];
        while ($row = pg_fetch_assoc($res)) {
            $componentes[] = $row['id_componente'];
        }
        return $componentes;
    }

    public function modificar($id, $nequipo, $serial, $id_modelo, $id_marca, $id_tipo, $categoria_id, $tiempo_uso_limite, $id_estatus) {
        $sql = "UPDATE equipo SET nequipo=$1, serial=$2, id_modelo=$3, id_marca=$4, id_tipo=$5, categoria_id=$6, tiempo_uso_limite=$7, id_estatus=$8 WHERE id=$9";
        return pg_query_params($this->conexion, $sql, [
            $nequipo, $serial, $id_modelo, $id_marca, $id_tipo, $categoria_id, $tiempo_uso_limite, $id_estatus, $id
        ]) !== false;
    }

    public function cambiarEstatus($id, $nuevoEstatus) {
        $sql = "UPDATE equipo SET id_estatus = $1 WHERE id = $2";
        return pg_query_params($this->conexion, $sql, [$nuevoEstatus, $id]) !== false;
    }

    public function obtenerTodos() {
        $sql = "SELECT e.id, e.nequipo, e.serial,
                       mo.nmodelo, ma.nmarca, t.ntipo, es.nestatus AS estatus,
                       e.id_modelo, e.id_marca, e.id_tipo, e.id_estatus, e.categoria_id
                FROM equipo e
                LEFT JOIN modelo mo ON e.id_modelo = mo.id
                LEFT JOIN marca ma ON e.id_marca = ma.id
                LEFT JOIN tipo t ON e.id_tipo = t.id_tipo
                LEFT JOIN estatus es ON e.id_estatus = es.id_estatus
                LEFT JOIN categoria ca ON e.categoria_id = ca.id
                ORDER BY e.id ASC";
        $res = pg_query($this->conexion, $sql);
        $datos = [];
        while ($row = pg_fetch_assoc($res)) {
            $datos[] = $row;
        }
        return $datos;
    }

    public function asignarComponentes($idEquipo, $componentes) {
        foreach ($componentes as $idComp) {
            $ok1 = pg_query_params($this->conexion,
                "INSERT INTO equipo_componente (id_equipo, id_componente, fecha_asignacion)
                 VALUES ($1, $2, NOW())",
                [$idEquipo, $idComp]
            );

            $ok2 = pg_query_params($this->conexion,
                "UPDATE componente SET estado = 'asignado' WHERE id = $1 AND estado != 'asignado'",
                [$idComp]
            );

            if (!$ok1 || !$ok2) {
                return "Error al asignar componente con ID $idComp";
            }
        }

        return true;
    }
    public function obtenerTodosLosComponentes() {
    $sql = "SELECT id, nombre, estado FROM componente";
    $res = pg_query($this->conexion, $sql);
    $componentes = [];

    while ($row = pg_fetch_assoc($res)) {
        $componentes[] = $row;
    }

    return $componentes;
}

    public function obtenerPorId($id) {
        $sql = "SELECT e.*, mo.nmodelo, ma.nmarca, t.ntipo, ca.id AS categoria_id, ca.nombre AS nombre_categoria, es.nestatus AS nombre_estatus
                FROM equipo e
                LEFT JOIN modelo mo ON e.id_modelo = mo.id
                LEFT JOIN marca ma ON e.id_marca = ma.id
                LEFT JOIN tipo t ON e.id_tipo = t.id_tipo
                LEFT JOIN estatus es ON e.id_estatus = es.id_estatus
                LEFT JOIN categoria ca ON e.categoria_id = ca.id
                WHERE e.id = $1";
        $res = pg_query_params($this->conexion, $sql, [$id]);
        if (!$res) return false;
        return pg_fetch_assoc($res);
    }

    public function actualizarComponentesEquipo(int $idEquipo, array $componentes): bool {
        pg_query($this->conexion, "BEGIN");
        try {
            $this->eliminarComponentesEquipoInterno($idEquipo);
            foreach ($componentes as $idComponente) {
                $this->agregarComponenteEquipoInterno($idEquipo, $idComponente);
            }
            pg_query($this->conexion, "COMMIT");
            return true;
        } catch (Exception $e) {
            pg_query($this->conexion, "ROLLBACK");
            error_log("Error al actualizar componentes del equipo: " . $e->getMessage());
            return false;
        }
    }

    private function eliminarComponentesEquipoInterno(int $idEquipo): bool {
        $sqlDelete = "DELETE FROM equipo_componente WHERE id_equipo = $1";
        return pg_query_params($this->conexion, $sqlDelete, [$idEquipo]) !== false;
    }

    private function agregarComponenteEquipoInterno(int $idEquipo, int $idComponente): bool {
        $sqlInsert = "INSERT INTO equipo_componente (id_equipo, id_componente) VALUES ($1, $2)";
        return pg_query_params($this->conexion, $sqlInsert, [$idEquipo, $idComponente]) !== false;
    }
}

$controller = new EquipoController();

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
            $ok = $controller->registrar(
                $input['nequipo'],
                $input['serial'],
                $input['id_modelo'],
                $input['id_marca'],
                $input['id_tipo'],
                $input['categoria_id'],
                $input['tiempo_uso_limite'],
                $input
            );
            respuesta($ok, $ok ? 'Equipo registrado correctamente' : 'Error al registrar');
            break;

        case 'modificar':
            $ok = $controller->modificar(
                $input['id'], $input['nequipo'], $input['serial'],
                $input['id_modelo'], $input['id_marca'], $input['id_tipo'], $input['categoria_id'],
                $input['tiempo_uso_limite'], $input['id_estatus']
            );
            respuesta($ok, $ok ? 'Equipo modificado correctamente' : 'Error al modificar');
            break;

        case 'cambiarEstatus':
            $ok = $controller->cambiarEstatus($input['id'], $input['nuevoEstatus']);
            respuesta($ok, $ok ? 'Estatus actualizado' : 'Error al cambiar estatus');
            break;

        case 'asignarComponentes':
            if (!isset($input['id_equipo'], $input['componentes']) || !is_array($input['componentes'])) {
                respuesta(false, 'Faltan datos para asignar componentes');
            }

            $idEquipo = $input['id_equipo'];
            $componentes = $input['componentes'];

            $resultado = $controller->asignarComponentes($idEquipo, $componentes);

            if ($resultado === true) {
                respuesta(true, 'Componentes asignados correctamente');
            } else {
                respuesta(false, $resultado);
            }
            break;

    case 'listarComponentes':
    $componentes = $controller->obtenerTodosLosComponentes();

    // Si se pasa un id_equipo, también marcamos los que ya están asignados a él
    if (isset($input['id_equipo'])) {
        $asignados = $controller->obtenerComponentesPorEquipo($input['id_equipo']);
        foreach ($componentes as &$comp) {
            $comp['asignado_a_este'] = in_array($comp['id'], $asignados);
        }
    }

    respuesta(true, 'Lista de componentes', $componentes);
    break;
        case 'listar':
            $equipo = $controller->obtenerTodos();
            respuesta(true, 'Lista de equipos', $equipo);
            break;

        case 'obtenerComponentesEquipo':
            if (isset($input['id_equipo'])) {
                $componentes = $controller->obtenerComponentesPorEquipo($input['id_equipo']);
                respuesta(true, 'Componentes asociados al equipo', $componentes);
            } else {
                respuesta(false, 'ID de equipo no proporcionado');
            }
            break;

        case 'modificarEquipoConComponentes':
            if (isset($input['id_equipo'])) {
                $idEquipo = $input['id_equipo'];
                $componentes = $input['componentes'] ?? [];

                $componentesActualizados = $controller->actualizarComponentesEquipo($idEquipo, $componentes);

                $ok = $controller->modificar(
                    $idEquipo,
                    $input['nequipo'],
                    $input['serial'],
                    $input['id_modelo'],
                    $input['id_marca'],
                    $input['id_tipo'],
                    $input['categoria_id'],
                    $input['tiempo_limite_uso'],
                    $input['estatus']
                );

                if ($ok && $componentesActualizados) {
                    respuesta(true, 'Equipo y sus componentes modificados correctamente');
                } else {
                    respuesta(false, 'Error al modificar el equipo y/o sus componentes');
                }
            } else {
                respuesta(false, 'ID de equipo no proporcionado');
            }
            break;

        case 'verPorId':
            $equipo = $controller->obtenerPorId($input['id']);
            respuesta(!!$equipo, $equipo ? 'Equipo encontrado' : 'No encontrado', $equipo);
            break;

        default:
            respuesta(false, 'Acción no válida');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $equipo = $controller->obtenerPorId($_GET['id']);
    respuesta(!!$equipo, $equipo ? 'Equipo encontrado' : 'No encontrado', $equipo);
}
