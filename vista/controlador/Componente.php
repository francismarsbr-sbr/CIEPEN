<?php
require_once('../modelo/conexion.php');

class ComponenteController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function registrar($ncomponente, $serial, $id_modelo, $id_marca, $id_tipo_categoria, $extra = []) {
        error_log("Datos recibidos: " . print_r($extra, true));  // Verifica qué datos están siendo enviados
    
        // 1. Verificar si ya existe un componente con el mismo nombre
        $checkSql = "SELECT 1 FROM componente WHERE ncomponente = $1 LIMIT 1";
        $checkResult = pg_query_params($this->conexion, $checkSql, [$ncomponente]);
    
        if (pg_num_rows($checkResult) > 0) {
            return false;
        }
    
        // 2. Iniciar una transacción
        pg_query($this->conexion, "BEGIN");
    
        try {
            // 3. Insertar el componente con id_estatus = 1 (activo) fijo
            $sql = "INSERT INTO componente (ncomponente, serial, id_modelo, id_marca, id_tipo, id_estatus)
                    VALUES ($1, $2, $3, $4, $5, 1) RETURNING id";
            $res = pg_query_params($this->conexion, $sql, [
                $ncomponente, $serial, $id_modelo, $id_marca, $id_tipo
            ]);
    
            if (!$res || pg_num_rows($res) === 0) {
                throw new Exception("No se pudo insertar el componente.");
            }
    
            $row = pg_fetch_assoc($res);
            $id_componente = $row['id'];
    
            // 4. Insertar datos adicionales según tipo
            switch ($id_tipo) {
                case "1": // Eléctrico
                    $voltaje = $extra['voltaje'] ?? null;
                    $potencia = $extra['potencia'] ?? null;
                    $consumo = $extra['consumo'] ?? null;
                    $rpm = $extra['rpm'] ?? null;
                    $frecuencia = $extra['frecuencia'] ?? null;
                    $sql = "INSERT INTO electrico (id_componente, voltaje, potencia, consumo, rpm, frecuencia)
                            VALUES ($1, $2, $3, $4, $5, $6)";
                    pg_query_params($this->conexion, $sql, [$id_componente, $voltaje, $potencia, $consumo, $rpm, $frecuencia]);
                    break;
    
                case "2": // Mecánico
                    $rvm = $extra['rvm'] ?? null;
                    if (empty($rvm)) {
                        error_log("Error: 'rvm' es obligatorio para el tipo 'Mecánico'.");
                        throw new Exception("El valor de 'rvm' es obligatorio para el tipo Mecánico.");
                    }
                    $sql = "INSERT INTO mecanico (id_componente, rvm) VALUES ($1, $2)";
                    pg_query_params($this->conexion, $sql, [$id_componente, $rvm]);
                    break;
    
                case "3": // Refrigeración
                    $voltaje = $extra['voltaje'] ?? null;
                    $consumo = $extra['consumo'] ?? null;
                    $btu = $extra['btu'] ?? null;
                    $sql = "INSERT INTO refrigeracion (id_componente, voltaje, consumo, btu) VALUES ($1, $2, $3, $4)";
                    pg_query_params($this->conexion, $sql, [$id_componente, $voltaje, $consumo, $btu]);
                    break;
            }
    
            // 5. Confirmar la transacción
            pg_query($this->conexion, "COMMIT");
    
            return $id_componente; // Retornamos el ID del componente insertado
    
        } catch (Exception $e) {
            pg_query($this->conexion, "ROLLBACK");
            error_log("Error al registrar el componente: " . $e->getMessage());
            return false;
        }
    }
    

    public function modificar($id, $ncomponente, $serial, $id_modelo, $id_marca, $id_tipo, $id_estatus) {
        $sql = "UPDATE componente SET ncomponente=$1, serial=$2, id_modelo=$3, id_marca=$4, id_tipo=$5, id_estatus=$6 WHERE id=$7";
        return pg_query_params($this->conexion, $sql, [
            $ncomponente, $serial, $id_modelo, $id_marca, $id_tipo, $id_estatus, $id
        ]) !== false;
    }

    public function cambiarEstatus($id, $nuevoEstatus) {
        if (!$id || !$nuevoEstatus) {
            return false;
        }

        $check = pg_query_params($this->conexion, "SELECT id FROM componente WHERE id = $1", [$id]);
        if (pg_num_rows($check) === 0) {
            return false;
        }

        $sql = "UPDATE componente SET id_estatus = $1 WHERE id = $2";
        $result = pg_query_params($this->conexion, $sql, [$nuevoEstatus, $id]);
        
        if (!$result) {
            error_log("Error al cambiar estatus: " . pg_last_error($this->conexion));
            return false;
        }
        
        return pg_affected_rows($result) > 0;
    }

    public function obtenerTodos() {
        $sql = "SELECT c.id, c.ncomponente, c.serial, 
                       mo.nmodelo, ma.nmarca, t.ntipo, es.nestatus AS estatus,
                       c.id_modelo, c.id_marca, c.id_tipo, c.id_estatus
                FROM componente c
                LEFT JOIN modelo mo ON c.id_modelo = mo.id
                LEFT JOIN marca ma ON c.id_marca = ma.id
                LEFT JOIN tipo t ON c.id_tipo = t.id_tipo
                LEFT JOIN estatus es ON c.id_estatus = es.id_estatus
                ORDER BY c.id ASC";
        $res = pg_query($this->conexion, $sql);
        $datos = [];
        while ($row = pg_fetch_assoc($res)) {
            $datos[] = $row;
        }
        return $datos;
    }

    public function obtenerTodosParaSelect() {
        $sql = "SELECT id, ncomponente FROM componente ORDER BY ncomponente ASC";
        $res = pg_query($this->conexion, $sql);
        $datos = [];
        while ($row = pg_fetch_assoc($res)) {
          $datos[] = $row;
        }
        return $datos;
      }

    public function obtenerPorId($id) {
        $sql = "SELECT c.*, mo.nmodelo, ma.nmarca, t.ntipo, es.nestatus AS nombre_estatus
                FROM componente c
                LEFT JOIN modelo mo ON c.id_modelo = mo.id
                LEFT JOIN marca ma ON c.id_marca = ma.id
                LEFT JOIN tipo t ON c.id_tipo = t.id_tipo
                LEFT JOIN estatus es ON c.id_estatus = es.id_estatus
                WHERE c.id = $1";

        $res = pg_query_params($this->conexion, $sql, [$id]);

        if (!$res) return false;
        return pg_fetch_assoc($res);
    }
}

// --- Lógica de manejo de acciones ---
$controller = new ComponenteController();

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
                $input['ncomponente'],
                $input['serial'],
                $input['id_modelo'],
                $input['id_marca'],
                $input['id_tipo'],
                $input // Pasar todo el array $input que contiene los campos extra
            );
            respuesta($ok, $ok ? 'Componente registrado correctamente' : 'Error al registrar');
            break;

        case 'modificar':
            $camposRequeridos = ['ncomponente', 'serial', 'id_modelo', 'id_marca', 'id_tipo', 'id_estatus'];
            foreach ($camposRequeridos as $campo) {
                if (!isset($input[$campo])) {
                    respuesta(false, "Falta el campo requerido: $campo");
                    break;
                }
            }
            
            if (!isset($input['id'])) {
                respuesta(false, "No se proporcionó el ID del componente");
                break;
            }
            
            $ok = $controller->modificar(
                $input['id'],
                $input['ncomponente'],
                $input['serial'],
                $input['id_modelo'],
                $input['id_marca'],
                $input['id_tipo'],
                $input['id_estatus']
            );
            respuesta($ok, $ok ? 'Componente modificado correctamente' : 'Error al modificar');
            break;

        case 'listarParaSelect':
            $componente = $controller->obtenerTodosParaSelect();
            respuesta(true, 'Lista de componentes', $componente);
            break;

        case 'cambiarEstatus':
            if (!isset($input['id']) || !isset($input['nuevoEstatus'])) {
                respuesta(false, 'Faltan datos para cambiar el estatus');
                break;
            }
            
            $ok = $controller->cambiarEstatus($input['id'], $input['nuevoEstatus']);
            respuesta($ok, $ok ? 'Estatus actualizado correctamente' : 'Error al cambiar estatus');
            break;

        case 'listar':
            $componente = $controller->obtenerTodos();
            respuesta(true, 'Lista de componentes', $componente);
            break;

        case 'verPorId':
            $componente = $controller->obtenerPorId($input['id']);
            respuesta(!!$componente, $componente ? 'Componente encontrado' : 'No encontrado', $componente);
            break;

        default:
            respuesta(false, 'Acción no válida');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $componente = $controller->obtenerPorId($_GET['id']);
    respuesta(!!$componente, $componente ? 'Componente encontrado' : 'No encontrado', $componente);
}
