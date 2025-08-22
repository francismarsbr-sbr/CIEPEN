<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once('../modelo/conexion.php');

class ReporteController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function generarReporte($modulo, $tipo, $filtros) {
        switch ($modulo) {
            case 'marcas':
                return $this->reporteMarcas($tipo, $filtros);
            case 'modelos':
                return $this->reporteModelo($tipo, $filtros);
            case 'mantenimiento':
                return $this->reporteMantenimiento($tipo, $filtros);
            case 'equipos':
                return $this->reporteEquipos($tipo, $filtros);
            case 'consumibles':
                return $this->reporteConsumibles($tipo, $filtros);
            case 'repuestos':
                return $this->reporteRepuestos($tipo, $filtros);
            default:
                throw new Exception("Módulo no válido: $modulo");
        }
    }

    private function reporteMarcas($tipo, $filtros) {
        $sql = "SELECT id, nmarca FROM marca";
        $params = [];

        if ($tipo === 'por_nombre' && !empty($filtros['nombre_busqueda'])) {
            $sql .= " WHERE LOWER(nmarca) LIKE $1";
            $params[] = '%' . strtolower($filtros['nombre_busqueda']) . '%';
        }

        $sql .= " ORDER BY nmarca ASC";
        return $this->ejecutarConsulta($sql, $params);
    }
    private function reporteModelo($tipo, $filtros) {
        $sql = "SELECT id, nmodelo FROM modelo";
        $params = [];

        if ($tipo === 'por_nombre' && !empty($filtros['nombre_busqueda'])) {
            $sql .= " WHERE LOWER(nmodelo) LIKE $1";
            $params[] = '%' . strtolower($filtros['nombre_busqueda']) . '%';
        }

        $sql .= " ORDER BY nmodelo ASC";
        return $this->ejecutarConsulta($sql, $params);
    }

private function reporteMantenimiento($tipo, $filtros) {
    $params = [];
    $sql = "SELECT 
                m.id, 
                e.nequipo AS equipo,
                CONCAT(p.nombre_usuario, ' ', p.apellido) AS tecnico";

    // Agrega m.fecha o m.estatus_mant según el tipo de reporte
    if (
        $tipo === 'por_fecha' ||
        $tipo === 'tecnico' ||
        ($tipo === 'estatus' && (isset($filtros['desde']) && isset($filtros['hasta'])))
    ) {
        $sql .= ", m.fecha";
    }
    
    if ($tipo === 'estatus') {
        $sql .= ", m.estatus_mant";
    }

    $sql .= "
        FROM mantenimiento m
        INNER JOIN equipo e ON m.id_equipo = e.id
        LEFT JOIN persona p ON m.procesado_por_id = p.id
    ";

    $where = [];
    $paramIndex = 1;

    // 🔹 Filtro por fecha (para tipo 'por_fecha', 'tecnico' o 'estatus')
    if (
        in_array($tipo, ['por_fecha', 'tecnico', 'estatus']) &&
        !empty($filtros['desde']) && !empty($filtros['hasta'])
    ) {
        $where[] = "m.fecha BETWEEN \${$paramIndex} AND \$" . ($paramIndex + 1);
        $params[] = $filtros['desde'];
        $params[] = $filtros['hasta'];
        $paramIndex += 2;
    }

    // 🔹 Filtro por estatus
    if ($tipo === 'estatus' && !empty($filtros['estatus']) && $filtros['estatus'] !== 'todos') {
        $where[] = "m.estatus_mant = \${$paramIndex}";
        $params[] = $filtros['estatus'];
        $paramIndex++;
    }

    // 🔹 Filtro por técnico
    if ($tipo === 'tecnico' && !empty($filtros['tecnico']) && $filtros['tecnico'] !== 'todos') {
        $where[] = "m.procesado_por_id = \${$paramIndex}";
        $params[] = $filtros['tecnico'];
        $paramIndex++;
    }

    // Combinar cláusulas WHERE si existen
    if (!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }

    $sql .= " ORDER BY m.fecha DESC";

    error_log("SQL reporteMantenimiento: $sql");
    error_log("Params: " . json_encode($params));

    return $this->ejecutarConsulta($sql, $params);
}

    private function reporteEquipos($tipo, $filtros) {
        $sql = "SELECT id, nequipo FROM equipo";
        $params = [];

        if ($tipo === 'por_tipo' && isset($filtros['tipo_equipo'])) {
            $sql .= " WHERE tipo = $1";
            $params[] = $filtros['tipo_equipo'];
        }

        $sql .= " ORDER BY nequipo ASC";
        return $this->ejecutarConsulta($sql, $params);
    }

    private function reporteConsumibles($tipo, $filtros) {
        $sql = "SELECT id_consumible, nombre, tipo_movimiento, fecha FROM consumibles";
        $params = [];

        if ($tipo === 'entradas') {
            $sql .= " WHERE tipo_movimiento = 'entrada'";
        } elseif ($tipo === 'salidas') {
            $sql .= " WHERE tipo_movimiento = 'salida'";
        } elseif ($tipo === 'por_fecha' && isset($filtros['desde'], $filtros['hasta'])) {
            $sql .= " WHERE fecha BETWEEN $1 AND $2";
            $params = [$filtros['desde'], $filtros['hasta']];
        }

        $sql .= " ORDER BY fecha DESC";
        return $this->ejecutarConsulta($sql, $params);
    }

    private function reporteRepuestos($tipo, $filtros) {
        $sql = "SELECT id_repuesto, nombre, stock FROM repuestos";
        if ($tipo === 'bajo_stock') {
            $sql .= " WHERE stock < 5";
        }

        $sql .= " ORDER BY nombre ASC";
        return $this->ejecutarConsulta($sql);
    }

  
    private function ejecutarConsulta($sql, $params = []) {
        $res = pg_query_params($this->conexion, $sql, $params);
        $datos = [];

        if ($res) {
            while ($row = pg_fetch_assoc($res)) {
                $datos[] = $row;
            }
        }

        return $datos;
    }
}

function enviarRespuesta($success, $message, $data = []) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// API handler
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Primero intentamos obtener los datos como JSON
    $input = json_decode(file_get_contents('php://input'), true);

    // Si no hay datos JSON, intentamos obtenerlos desde $_POST
    if (!$input || !is_array($input)) {
        $input = $_POST;
    }

    // Normalizamos los nombres de los campos
    $modulo = isset($input['modulo']) ? $input['modulo'] : null;
    $tipo = isset($input['tipo_reporte']) ? $input['tipo_reporte'] : null;

    // Los filtros pueden venir como array o como campos sueltos
    if (isset($input['filtros']) && is_array($input['filtros'])) {
        $filtros = $input['filtros'];
    } else {
        // Extraemos todos los campos que no sean 'modulo' ni 'tipo_reporte'
        $filtros = [];
        foreach ($input as $k => $v) {
            if ($k !== 'modulo' && $k !== 'tipo_reporte') {
                $filtros[$k] = $v;
            }
        }
    }

    if (empty($modulo) || empty($tipo)) {
        enviarRespuesta(false, 'Módulo o tipo de reporte no especificado.');
    }

    try {
        $controller = new ReporteController();
        $datos = $controller->generarReporte($modulo, $tipo, $filtros);
        enviarRespuesta(true, 'Reporte generado', $datos);
    } catch (Exception $e) {
        enviarRespuesta(false, 'Error: ' . $e->getMessage());
    }
}
