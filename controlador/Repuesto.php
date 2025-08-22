<?php
require_once('../modelo/conexion.php');

class RepuestoController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    private function determinarEstatusPorCantidad($cantidad) {
    return ($cantidad > 0) ? 'Disponible' : 'Agotado'; // ← texto
}

    public function registrar($nrepuesto, $id_modelo, $cantidad, $id_tipo) {
        $estatus = $this->determinarEstatusPorCantidad($cantidad);

        $sql = "INSERT INTO repuesto (nrepuesto, id_modelo, cantidad, id_tipo, estatus)
                VALUES ($1, $2, $3, $4, $5)";
        return pg_query_params($this->conexion, $sql, [
            $nrepuesto, $id_modelo, $cantidad, $id_tipo, $estatus
        ]) !== false;
    }

    public function modificar($id, $nrepuesto, $id_modelo, $cantidad, $id_tipo) {
    $estatus = $this->determinarEstatusPorCantidad($cantidad);

    // 1. Actualizar el repuesto
    $sql = "UPDATE repuesto SET nrepuesto=$1, id_modelo=$2, cantidad=$3, id_tipo=$4, estatus=$5 WHERE id=$6";
    $resultado = pg_query_params($this->conexion, $sql, [
        $nrepuesto, $id_modelo, $cantidad, $id_tipo, $estatus, $id
    ]);

    if (!$resultado) {
        return false;
    }

    // 2. Verificar solicitudes de compra pendientes asociadas a este repuesto
    $this->verificarReposicionesPostStock($nrepuesto, 'repuesto');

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

        // Lanzar señal para el frontend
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
        $sql = "SELECT r.id, r.nrepuesto, r.cantidad, r.estatus,
                       mo.nmodelo, t.ntipo
                FROM repuesto r
                LEFT JOIN modelo mo ON r.id_modelo = mo.id
                LEFT JOIN tipo t ON r.id_tipo = t.id_tipo
                ORDER BY r.id ASC";
        $res = pg_query($this->conexion, $sql);
        $datos = [];
        while ($row = pg_fetch_assoc($res)) {
            $datos[] = $row;
        }
        return $datos;
    }

    public function obtenerPorId($id) {
        $sql = "SELECT r.*, mo.nmodelo, t.ntipo
                FROM repuesto r
                LEFT JOIN modelo mo ON r.id_modelo = mo.id
                LEFT JOIN tipo t ON r.id_tipo = t.id_tipo
                WHERE r.id = $1";

        $res = pg_query_params($this->conexion, $sql, [$id]);

        if (!$res) return false;
        return pg_fetch_assoc($res);
    }
}

// --- Lógica de manejo de acciones ---
$controller = new RepuestoController();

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
                $input['nrepuesto'] ?? null,
                $input['id_modelo'] ?? null,
                $input['cantidad'] ?? 0,
                $input['id_tipo'] ?? null
            );
            respuesta($ok, $ok ? 'Repuesto registrado correctamente' : 'Error al registrar');
            break;

        case 'modificar':
            $ok = $controller->modificar(
                $input['modid'] ?? null,
                $input['modnrepuesto'] ?? null,
                $input['modmodelo'] ?? null,
                $input['modcantidad'] ?? 0,
                $input['modtipo'] ?? null
            );
            respuesta($ok, $ok ? 'Repuesto modificado correctamente' : 'Error al modificar');
            break;

        case 'listar':
            $repuestos = $controller->obtenerTodos();
            respuesta(true, 'Lista de repuestos', $repuestos);
            break;

        case 'verPorId':
            $repuesto = $controller->obtenerPorId($input['id'] ?? 0);
            respuesta(!!$repuesto, $repuesto ? 'Repuesto encontrado' : 'No encontrado', $repuesto);
            break;

        default:
            respuesta(false, 'Acción no válida');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $repuesto = $controller->obtenerPorId($_GET['id']);
    respuesta(!!$repuesto, $repuesto ? 'Repuesto encontrado' : 'No encontrado', $repuesto);
}
