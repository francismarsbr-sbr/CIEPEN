<?php
require_once('../modelo/conexion.php');

class ConsumibleController {
    private $conexion;

    private $estatusDisponible = 'Disponible';
    private $estatusAgotado = 'Agotado';

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    private function determinarEstatusPorCantidad($cantidad) {
        return ($cantidad > 0) ? $this->estatusDisponible : $this->estatusAgotado;
    }

    public function registrar($nconsumible, $id_marca, $cantidad) {
        $estatus = $this->determinarEstatusPorCantidad($cantidad);

        // Verificar si ya existe un consumible con el mismo nombre
        $checkSql = "SELECT 1 FROM consumible WHERE nconsumible = $1 LIMIT 1";
        $checkResult = pg_query_params($this->conexion, $checkSql, [$nconsumible]);
        if (pg_num_rows($checkResult) > 0) {
            return false;  // Ya existe un consumible con ese nombre
        }

        $sql = "INSERT INTO consumible (nconsumible, id_marca, cantidad, estatus) VALUES ($1, $2, $3, $4)";
        return pg_query_params($this->conexion, $sql, [$nconsumible, $id_marca, $cantidad, $estatus]) !== false;
    }

   public function modificar($id, $nconsumible, $id_marca, $cantidad) {
    $estatus = $this->determinarEstatusPorCantidad($cantidad);

    // Verificar que el ID exista
    $checkSql = "SELECT 1 FROM consumible WHERE id = $1 LIMIT 1";
    $checkResult = pg_query_params($this->conexion, $checkSql, [$id]);
    if (pg_num_rows($checkResult) === 0) {
        return false;  // No existe consumible con ese ID
    }

    // Actualizar consumible
    $sql = "UPDATE consumible SET nconsumible = $1, id_marca = $2, cantidad = $3, estatus = $4 WHERE id = $5";
    $resultado = pg_query_params($this->conexion, $sql, [$nconsumible, $id_marca, $cantidad, $estatus, $id]);

    if (!$resultado) {
        return false;
    }

    // Verificar si este consumible satisface solicitudes pendientes
    $this->verificarReposicionesPostStock($nconsumible, 'consumible');

    return true;
}

private function verificarReposicionesPostStock($nombreRecurso, $tipo)
{
    $sql = "
        SELECT 
            d.id, d.nombre_recurso, d.cantidad, d.tipo_recurso,
            sc.id AS id_solicitud, sc.id_mantenimiento
        FROM solicitudes_compra_detalle d
        JOIN solicitudes_compra sc ON sc.id = d.id_solicitud
        JOIN mantenimiento m ON m.id = sc.id_mantenimiento
        WHERE d.nombre_recurso = $1
          AND d.tipo_recurso = $2
          AND d.satisfecho = false
          AND sc.estatus_solicitud = 'pendiente'
          AND m.estatus_mant = 'en espera'
    ";

    $res = pg_query_params($this->conexion, $sql, [$nombreRecurso, $tipo]);

    while ($row = pg_fetch_assoc($res)) {
        $cantidadRequerida = (int)$row['cantidad'];

        // Obtener stock actual
        $stockSql = $tipo === 'repuesto'
            ? "SELECT cantidad FROM repuesto WHERE nrepuesto = $1"
            : "SELECT cantidad FROM consumible WHERE nconsumible = $1";

        $stockRes = pg_query_params($this->conexion, $stockSql, [$nombreRecurso]);
        if (!$stockRes || !pg_num_rows($stockRes)) continue;

        $stock = (int)pg_fetch_result($stockRes, 0, 'cantidad');

        if ($stock >= $cantidadRequerida) {
            // Descontar stock
            $nuevoStock = $stock - $cantidadRequerida;

            $updateStockSql = $tipo === 'repuesto'
                ? "UPDATE repuesto SET cantidad = $1 WHERE nrepuesto = $2"
                : "UPDATE consumible SET cantidad = $1 WHERE nconsumible = $2";

            pg_query_params($this->conexion, $updateStockSql, [$nuevoStock, $nombreRecurso]);

            // Marcar detalle como satisfecho
            pg_query_params($this->conexion, "UPDATE solicitudes_compra_detalle SET satisfecho = true WHERE id = $1", [$row['id']]);

            // Verificar si ya está completa toda la solicitud
            $this->verificarSiSolicitudCompleta($row['id_solicitud'], $row['id_mantenimiento']);
        }
    }
}

private function verificarSiSolicitudCompleta($id_solicitud, $id_mantenimiento)
{
    $sql = "SELECT COUNT(*) FROM solicitudes_compra_detalle WHERE id_solicitud = $1 AND satisfecho = false";
    $res = pg_query_params($this->conexion, $sql, [$id_solicitud]);

    if ((int)pg_fetch_result($res, 0, 0) === 0) {
        // Marcar solicitud como completa
        pg_query_params($this->conexion, "UPDATE solicitudes_compra SET completa = true WHERE id = $1", [$id_solicitud]);

        // Señal al frontend
        echo json_encode([
            'success' => true,
            'todoListo' => true,
            'id_mantenimiento' => $id_mantenimiento,
            'message' => 'Todos los recursos están disponibles. Puedes continuar con el mantenimiento.'
        ]);
        exit;
    }
}

    public function obtenerTodos() {
        $sql = "SELECT c.id, c.nconsumible, c.cantidad, c.estatus, ma.nmarca 
                FROM consumible c
                LEFT JOIN marca ma ON c.id_marca = ma.id
                ORDER BY c.id ASC";
        $res = pg_query($this->conexion, $sql);
        $datos = [];
        while ($row = pg_fetch_assoc($res)) {
            $datos[] = $row;
        }
        return $datos;
    }

    public function obtenerPorId($id) {
        $sql = "SELECT c.*, ma.nmarca 
                FROM consumible c
                LEFT JOIN marca ma ON c.id_marca = ma.id
                WHERE c.id = $1";
        $res = pg_query_params($this->conexion, $sql, [$id]);
        if (!$res) return false;
        return pg_fetch_assoc($res);
    }

    public function cambiarEstatus($id, $nuevoEstatus) {
        // Validar que el ID exista
        $checkSql = "SELECT 1 FROM consumible WHERE id = $1 LIMIT 1";
        $checkResult = pg_query_params($this->conexion, $checkSql, [$id]);
        if (pg_num_rows($checkResult) === 0) {
            return false;
        }

        $sql = "UPDATE consumible SET estatus = $1 WHERE id = $2";
        $result = pg_query_params($this->conexion, $sql, [$nuevoEstatus, $id]);
        if (!$result) {
            error_log("Error al cambiar estatus consumible: " . pg_last_error($this->conexion));
            return false;
        }
        return pg_affected_rows($result) > 0;
    }
}

// --- Manejo de acciones ---

$controller = new ConsumibleController();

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
            if (!isset($input['nconsumible'], $input['id_marca'], $input['cantidad'])) {
                respuesta(false, 'Faltan campos para registrar consumible');
            }
            $ok = $controller->registrar(
                $input['nconsumible'], 
                $input['id_marca'], 
                $input['cantidad']
            );
            respuesta($ok, $ok ? 'Consumible registrado correctamente' : 'Error al registrar, posible nombre duplicado');
            break;

        case 'modificar':
            if (!isset($input['id'], $input['nconsumible'], $input['id_marca'], $input['cantidad'])) {
                respuesta(false, 'Faltan campos para modificar consumible');
            }
            $ok = $controller->modificar(
                $input['id'], 
                $input['nconsumible'], 
                $input['id_marca'], 
                $input['cantidad']
            );
            respuesta($ok, $ok ? 'Consumible modificado correctamente' : 'Error al modificar');
            break;

        case 'cambiarEstatus':
            if (!isset($input['id'], $input['nuevoEstatus'])) {
                respuesta(false, 'Faltan datos para cambiar estatus');
            }
            $ok = $controller->cambiarEstatus($input['id'], $input['nuevoEstatus']);
            respuesta($ok, $ok ? 'Estatus actualizado correctamente' : 'Error al cambiar estatus');
            break;

        case 'listar':
            $consumibles = $controller->obtenerTodos();
            respuesta(true, 'Lista de consumibles', $consumibles);
            break;

        case 'verPorId':
            if (!isset($input['id'])) {
                respuesta(false, 'No se proporcionó el ID');
            }
            $consumible = $controller->obtenerPorId($input['id']);
            respuesta(!!$consumible, $consumible ? 'Consumible encontrado' : 'No encontrado', $consumible);
            break;

        default:
            respuesta(false, 'Acción no válida');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $consumible = $controller->obtenerPorId($_GET['id']);
    respuesta(!!$consumible, $consumible ? 'Consumible encontrado' : 'No encontrado', $consumible);
}
