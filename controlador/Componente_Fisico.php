<?php
ini_set('display_errors', 0);
error_reporting(0);
ini_set('log_errors', 1);
ini_set('error_log', '../logs/php_errors.log');

require_once('../modelo/conexion.php');

class ComponenteController {
    public $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function registrar($serial, $fecha_creacion, $ncomponente, $id_modelo, $id_marca, $id_tipo, $extra = []) {
        pg_query($this->conexion, "BEGIN");

        try {
            $sql = "INSERT INTO componente (codigo_interno, serial, estado, fecha_creacion, ncomponente, id_modelo, id_marca, id_tipo)
                    VALUES (generar_codigo_interno($1), $2, 'disponible', $3, $4, $5, $6, $1) RETURNING id";

            $res = pg_query_params($this->conexion, $sql, [
                $id_tipo,
                $serial,
                $fecha_creacion,
                $ncomponente,
                $id_modelo,
                $id_marca
            ]);

            if (!$res || pg_num_rows($res) === 0) {
                throw new Exception("No se pudo insertar el componente.");
            }

            $row = pg_fetch_assoc($res);
            $id_componente = $row['id'];

            switch ($id_tipo) {
                case "1": // Eléctrico
                    $sql = "INSERT INTO electrico (id_componente, voltaje, potencia, consumo, rpm, frecuencia)
                            VALUES ($1, $2, $3, $4, $5, $6)";
                    pg_query_params($this->conexion, $sql, [
                        $id_componente,
                        $extra['voltaje'] ?? null,
                        $extra['potencia'] ?? null,
                        $extra['consumo'] ?? null,
                        $extra['rpm'] ?? null,
                        $extra['frecuencia'] ?? null
                    ]);
                    break;

                case "2": // Mecánico
                    $rvm = $extra['rvm'] ?? null;
                    if (empty($rvm)) {
                        throw new Exception("El campo 'rvm' es obligatorio para componentes mecánicos.");
                    }
                    $sql = "INSERT INTO mecanico (id_componente, rvm) VALUES ($1, $2)";
                    pg_query_params($this->conexion, $sql, [$id_componente, $rvm]);
                    break;

                case "3": // Refrigeración
                    $sql = "INSERT INTO refrigeracion (id_componente, voltaje, consumo, btu)
                            VALUES ($1, $2, $3, $4)";
                    pg_query_params($this->conexion, $sql, [
                        $id_componente,
                        $extra['voltaje'] ?? null,
                        $extra['consumo'] ?? null,
                        $extra['btu'] ?? null
                    ]);
                    break;
            }

            pg_query($this->conexion, "COMMIT");
            return $id_componente;

        } catch (Exception $e) {
            pg_query($this->conexion, "ROLLBACK");
            error_log("Error al registrar componente: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerTodos() {
        $sql = "
            SELECT 
                c.id,
                c.codigo_interno,
                c.serial,
                c.estado,
                c.fecha_creacion,
                c.ncomponente,
                m.nmarca AS marca,
                mo.nmodelo AS modelo
            FROM componente c
            LEFT JOIN marca m ON c.id_marca = m.id
            LEFT JOIN modelo mo ON c.id_modelo = mo.id
            ORDER BY c.id ASC
        ";

        $res = pg_query($this->conexion, $sql);
        $datos = [];

        while ($row = pg_fetch_assoc($res)) {
            $datos[] = $row;
        }

        return $datos;
    }

    public function obtener($id) {
        $sql = "SELECT * FROM componente WHERE id = $1";
        $res = pg_query_params($this->conexion, $sql, [$id]);

        if ($res && $row = pg_fetch_assoc($res)) {
            return $row;
        }

        return false;
    }

    public function modificar($datos) {
        pg_query($this->conexion, "BEGIN");

        try {
            $sql = "UPDATE componente SET 
                serial = $1,
                codigo_interno = $2,
                ncomponente = $3,
                id_modelo = $4,
                id_marca = $5,
                id_tipo = $6
                WHERE id = $7";

            $params = [
                $datos['serial'],
                $datos['codigo_interno'],
                $datos['ncomponente'],
                $datos['id_modelo'],
                $datos['id_marca'],
                $datos['id_tipo'],
                $datos['id']
            ];

            $resComponente = pg_query_params($this->conexion, $sql, $params);
            if (!$resComponente || pg_affected_rows($resComponente) === 0) {
                throw new Exception("No se pudo actualizar la tabla componente.");
            }

            switch ($datos['id_tipo']) {
                case 1:
                    $sql = "UPDATE electrico SET 
                        voltaje = $1,
                        potencia = $2,
                        consumo = $3,
                        rpm = $4,
                        frecuencia = $5
                        WHERE id_componente = $6";
                    $params = [
                        $datos['voltaje'],
                        $datos['potencia'],
                        $datos['consumo'],
                        $datos['rpm'],
                        $datos['frecuencia'],
                        $datos['id']
                    ];
                    pg_query_params($this->conexion, $sql, $params);
                    break;

                case 2:
                    $sql = "UPDATE mecanico SET rvm = $1 WHERE id_componente = $2";
                    pg_query_params($this->conexion, $sql, [$datos['rvm'], $datos['id']]);
                    break;

                case 3:
                    $sql = "UPDATE refrigeracion SET 
                        voltaje = $1,
                        consumo = $2,
                        btu = $3
                        WHERE id_componente = $4";
                    $params = [
                        $datos['voltaje'],
                        $datos['consumo'],
                        $datos['btu'],
                        $datos['id']
                    ];
                    pg_query_params($this->conexion, $sql, $params);
                    break;
            }

            pg_query($this->conexion, "COMMIT");
            return true;

        } catch (Exception $e) {
            pg_query($this->conexion, "ROLLBACK");
            error_log("Error al modificar componente: " . $e->getMessage());
            return false;
        }
    }
}

function respuesta($success, $message, $data = null) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

$controller = new ComponenteController();

$input = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'application/json') !== false) {
        $raw_input = file_get_contents('php://input');
        $input = json_decode($raw_input, true);
        if (!is_array($input)) {
            respuesta(false, 'JSON inválido o no recibido');
        }
    } else {
        respuesta(false, 'Content-Type debe ser application/json');
    }

    if (!isset($input['accion'])) {
        respuesta(false, 'Acción no especificada');
    }

    switch ($input['accion']) {
        case 'registrar':
            $required = ['serial', 'fecha_creacion', 'ncomponente', 'id_modelo', 'id_marca', 'id_tipo'];
            foreach ($required as $campo) {
                if (!isset($input[$campo])) {
                    respuesta(false, "Falta el campo $campo para registrar el componente");
                }
            }

            $extra = [];
            switch ($input['id_tipo']) {
                case "1":
                    $extra = [
                        'voltaje' => $input['voltaje'] ?? null,
                        'potencia' => $input['potencia'] ?? null,
                        'consumo' => $input['consumo'] ?? null,
                        'rpm' => $input['rpm'] ?? null,
                        'frecuencia' => $input['frecuencia'] ?? null
                    ];
                    break;
                case "2":
                    $extra = ['rvm' => $input['rvm'] ?? null];
                    break;
                case "3":
                    $extra = [
                        'voltaje' => $input['voltaje'] ?? null,
                        'consumo' => $input['consumo'] ?? null,
                        'btu' => $input['btu'] ?? null
                    ];
                    break;
            }

            $ok = $controller->registrar(
                $input['serial'],
                $input['fecha_creacion'],
                $input['ncomponente'],
                $input['id_modelo'],
                $input['id_marca'],
                $input['id_tipo'],
                $extra
            );

            respuesta($ok, $ok ? 'Componente registrado correctamente' : 'Error al registrar');
            break;

        case 'listar':
            $componente = $controller->obtenerTodos();
            respuesta(true, 'Lista de componentes', $componente);
            break;

        case 'obtener':
            if (!isset($input['id'])) respuesta(false, 'ID no especificado');

            $componente = $controller->obtener($input['id']);
            respuesta((bool)$componente, $componente ? 'Componente encontrado' : 'No encontrado', $componente);
            break;

        case 'listar_con_detalles':
            $idEquipo = intval($input['id_equipo'] ?? 0);
            $sql = "
                SELECT 
                    c.id,
                    c.codigo_interno,
                    c.ncomponente,
                    m.nmarca AS marca,
                    mo.nmodelo AS modelo,
                    c.id_tipo,
                    CASE 
                        WHEN c.id_tipo = 1 THEN 'Eléctrico'
                        WHEN c.id_tipo = 2 THEN 'Mecánico'
                        WHEN c.id_tipo = 3 THEN 'Refrigeración'
                        ELSE 'Desconocido'
                    END AS tipo_nombre,
                    COALESCE(
                        (SELECT 'Voltaje: ' || e.voltaje || ', Potencia: ' || e.potencia 
                         FROM electrico e WHERE e.id_componente = c.id),
                        (SELECT 'RVM: ' || me.rvm FROM mecanico me WHERE me.id_componente = c.id),
                        (SELECT 'BTU: ' || r.btu || ', Consumo: ' || r.consumo 
                         FROM refrigeracion r WHERE r.id_componente = c.id),
                        ''
                    ) AS detalle,
                    CASE 
                        WHEN ec.id_equipo IS NOT NULL AND ec.fecha_desasignacion IS NULL THEN 'asignado'
                        ELSE 'disponible'
                    END AS estado,
                    ec.id_equipo AS equipo_id
                FROM componente c
                LEFT JOIN equipo_componente ec ON ec.id_componente = c.id
                LEFT JOIN marca m ON c.id_marca = m.id
                LEFT JOIN modelo mo ON c.id_modelo = mo.id
                WHERE ec.id_equipo IS NULL OR ec.id_equipo = $1
                ORDER BY c.id;
            ";

            $res = pg_query_params($controller->conexion, $sql, [$idEquipo]);
            $data = [];
            while ($row = pg_fetch_assoc($res)) {
                $data[] = $row;
            }

            respuesta(true, 'Componentes con detalles', $data);
            break;

        case 'desasignar_componente':
            $campos = ['id_equipo', 'id_componente', 'fecha_desasignacion', 'justificacion'];
            foreach ($campos as $campo) {
                if (!isset($input[$campo])) {
                    respuesta(false, "Falta el campo $campo para desasignar");
                }
            }

            $sql = "UPDATE equipo_componente 
                    SET fecha_desasignacion = $1, justificacion = $2 
                    WHERE id_equipo = $3 AND id_componente = $4";

            $res = pg_query_params($controller->conexion, $sql, [
                $input['fecha_desasignacion'],
                $input['justificacion'],
                $input['id_equipo'],
                $input['id_componente']
            ]);

            if ($res) {
                $sqlEstado = "UPDATE componente SET estado = 'disponible' WHERE id = $1";
                pg_query_params($controller->conexion, $sqlEstado, [$input['id_componente']]);

                respuesta(true, 'Componente desasignado correctamente');
            } else {
                respuesta(false, 'Error al desasignar el componente');
            }
            break;

        case 'modificar':
            $camposRequeridos = ['id', 'serial', 'codigo_interno', 'ncomponente', 'id_modelo', 'id_marca', 'id_tipo'];
            foreach ($camposRequeridos as $campo) {
                if (!isset($input[$campo])) {
                    respuesta(false, "Falta el campo requerido: $campo");
                }
            }

            $ok = $controller->modificar([
                'id' => $input['id'],
                'serial' => $input['serial'],
                'codigo_interno' => $input['codigo_interno'],
                'ncomponente' => $input['ncomponente'],
                'id_modelo' => $input['id_modelo'],
                'id_marca' => $input['id_marca'],
                'id_tipo' => $input['id_tipo'],
                'voltaje' => $input['voltaje'] ?? null,
                'potencia' => $input['potencia'] ?? null,
                'consumo' => $input['consumo'] ?? null,
                'rpm' => $input['rpm'] ?? null,
                'frecuencia' => $input['frecuencia'] ?? null,
                'rvm' => $input['rvm'] ?? null,
                'btu' => $input['btu'] ?? null,
            ]);

            respuesta($ok, $ok ? 'Componente modificado correctamente' : 'Error al modificar');
            break;

        default:
            respuesta(false, 'Acción no válida');
    }
} else {
    respuesta(false, 'Método no permitido');
}
