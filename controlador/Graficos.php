<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once('../modelo/conexion.php');

class GraficosController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function generarGrafico($modulo, $tipo, $filtros) {
        switch ($modulo) {
            case 'mantenimiento':
                return $this->graficoMantenimiento($tipo, $filtros);
            case 'equipos':
                return $this->graficoEquipos($tipo, $filtros);
            case 'consumibles':
                return $this->graficoConsumibles($tipo, $filtros);
            case 'repuestos':
                return $this->graficoRepuestos($tipo, $filtros);
            default:
                throw new Exception("Módulo de gráfico no válido: $modulo");
        }
    }

   private function graficoMantenimiento($tipo, $filtros) {
    $params = [];
    $paramIndex = 1;
    $where = [];
    $sql = "";

    if ($tipo === 'por_estatus') {
        $sql = "SELECT 
                    COALESCE(NULLIF(LOWER(m.estatus_mant), ''), 'sin estatus') AS categoria, 
                    COUNT(*) AS cantidad 
                FROM mantenimiento m";
    
        if (!empty($filtros['desde']) && !empty($filtros['hasta'])) {
            $where[] = "m.fecha BETWEEN \${$paramIndex} AND \$" . ($paramIndex + 1);
            $params[] = $filtros['desde'];
            $params[] = $filtros['hasta'];
            $paramIndex += 2;
        }
    
        if (!empty($filtros['estatus']) && $filtros['estatus'] !== 'todos') {
            $where[] = "LOWER(m.estatus_mant) = \${$paramIndex}";
            $params[] = strtolower($filtros['estatus']);
            $paramIndex++;
        }
    
        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }
    
        $sql .= " GROUP BY categoria ORDER BY categoria";        

    } elseif ($tipo === 'por_tecnico_mensual') {
        $sql = "SELECT 
                    TO_CHAR(m.fecha, 'YYYY-MM') AS categoria,
                    COALESCE(p.nombre || ' ' || p.apellido, 'Desconocido') AS tecnico,
                    COUNT(*) AS cantidad
                FROM mantenimiento m
                LEFT JOIN persona p ON m.procesado_por_id = p.id";

        if (!empty($filtros['anio'])) {
            $where[] = "EXTRACT(YEAR FROM m.fecha) = \${$paramIndex}";
            $params[] = $filtros['anio'];
            $paramIndex++;
        }

        if (!empty($filtros['mes'])) {
            $where[] = "EXTRACT(MONTH FROM m.fecha) = \${$paramIndex}";
            $params[] = $filtros['mes'];
            $paramIndex++;
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " GROUP BY categoria, tecnico ORDER BY categoria, tecnico";

    } elseif ($tipo === 'por_tipo_de_mantenimiento_mensual') {
        $sql = "SELECT 
                    TO_CHAR(m.fecha, 'YYYY-MM') AS mes_anio,
                    COALESCE(ntm.ntmantenimiento, 'sin tipo') AS tipo_mantenimiento,
                    COUNT(*) AS cantidad
                FROM mantenimiento m
                INNER JOIN tipo_mantenimiento ntm ON m.id_tipo_mantenimiento = ntm.id";
    
        if (!empty($filtros['anio'])) {
            $where[] = "EXTRACT(YEAR FROM m.fecha) = \${$paramIndex}";
            $params[] = $filtros['anio'];
            $paramIndex++;
        }
        if (!empty($filtros['mes'])) {
            $where[] = "EXTRACT(MONTH FROM m.fecha) = \${$paramIndex}";
            $params[] = $filtros['mes'];
            $paramIndex++;
        }
        if (!empty($filtros['tipo_mantenimiento']) && strtolower($filtros['tipo_mantenimiento']) !== 'todos') {
            $where[] = "LOWER(ntm.ntmantenimiento) = LOWER(\${$paramIndex})";
            $params[] = trim($filtros['tipo_mantenimiento']);
            $paramIndex++;
        }
    
        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }
    
        $sql .= " GROUP BY mes_anio, tipo_mantenimiento ORDER BY mes_anio, tipo_mantenimiento";

    } elseif ($tipo === 'por_fecha') {
        $sql = "SELECT 
                    TO_CHAR(m.fecha, 'YYYY-MM-DD') AS categoria,
                    COUNT(*) AS cantidad
                FROM mantenimiento m";

        if (!empty($filtros['desde']) && !empty($filtros['hasta'])) {
            $where[] = "m.fecha BETWEEN \${$paramIndex} AND \$" . ($paramIndex + 1);
            $params[] = $filtros['desde'];
            $params[] = $filtros['hasta'];
            $paramIndex += 2;
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " GROUP BY categoria ORDER BY categoria";

    } else {
        throw new Exception("Tipo de gráfico de mantenimiento no válido.");
    }

    return $this->ejecutarConsulta($sql, $params);
}

    private function graficoEquipos($tipo, $filtros) {
        $params = [];
        $sql = "";

        if ($tipo === 'por_tipo') {
            $sql = "SELECT tipo AS categoria, COUNT(*) AS cantidad FROM equipo GROUP BY tipo ORDER BY cantidad DESC";

        } elseif ($tipo === 'por_estado') {
            $sql = "SELECT estado AS categoria, COUNT(*) AS cantidad FROM equipo GROUP BY estado ORDER BY cantidad DESC";

        } elseif ($tipo === 'inventario') {
            $sql = "SELECT nombre AS categoria, cantidad FROM equipo ORDER BY nombre ASC";

        } elseif ($tipo === 'por_ubicacion') {
            $sql = "SELECT ubicacion AS categoria, COUNT(*) AS cantidad FROM equipo GROUP BY ubicacion ORDER BY cantidad DESC";

        } else {
            throw new Exception("Tipo de gráfico de equipos no válido.");
        }

        return $this->ejecutarConsulta($sql, $params);
    }

    private function graficoConsumibles($tipo, $filtros) {
        $params = [];
        $paramIndex = 1;
        $where = [];
        $sql = "";

        if ($tipo === 'por_movimiento') {
            $sql = "SELECT tipo_movimiento AS categoria, COUNT(*) AS cantidad FROM consumibles";
            $group = " GROUP BY tipo_movimiento ORDER BY cantidad DESC";

        } elseif ($tipo === 'por_fecha') {
            $sql = "SELECT fecha::date AS categoria, COUNT(*) AS cantidad FROM consumibles";
            if (!empty($filtros['desde']) && !empty($filtros['hasta'])) {
                $where[] = "fecha BETWEEN \${$paramIndex} AND \$" . ($paramIndex + 1);
                $params[] = $filtros['desde'];
                $params[] = $filtros['hasta'];
            }
            $group = " GROUP BY fecha::date ORDER BY fecha::date";

        } else {
            throw new Exception("Tipo de gráfico de consumibles no válido.");
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }
        $sql .= $group;

        return $this->ejecutarConsulta($sql, $params);
    }

    private function graficoRepuestos($tipo, $filtros) {
        $params = [];
        $sql = "";

        if ($tipo === 'bajo_stock') {
            $sql = "SELECT nombre AS categoria, stock AS cantidad FROM repuestos WHERE stock < 5 ORDER BY stock ASC";

        } elseif ($tipo === 'por_nombre') {
            $sql = "SELECT nombre AS categoria, stock AS cantidad FROM repuestos ORDER BY nombre ASC";

        } else {
            throw new Exception("Tipo de gráfico de repuestos no válido.");
        }

        return $this->ejecutarConsulta($sql, $params);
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

// API de entrada
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input || !is_array($input)) {
        $input = $_POST;
    }

    $modulo = $input['modulo'] ?? null;
    $tipo = $input['tipo_grafico'] ?? $input['tipo_reporte'] ?? null;

    // Manejo de filtros
    if (isset($input['filtros']) && is_array($input['filtros'])) {
        $filtros = $input['filtros'];
    } else {
        $filtros = [];
        foreach ($input as $k => $v) {
            if (!in_array($k, ['modulo', 'tipo_grafico', 'tipo_reporte'])) {
                $filtros[$k] = $v;
            }
        }
    }

    if (empty($modulo) || empty($tipo)) {
        enviarRespuesta(false, 'Módulo o tipo de gráfico no especificado.');
    }

    try {
        $controller = new GraficosController();
        $datos = $controller->generarGrafico($modulo, $tipo, $filtros);
        enviarRespuesta(true, 'Datos para gráfico generados', $datos);
    } catch (Exception $e) {
        enviarRespuesta(false, 'Error: ' . $e->getMessage());
    }
}
