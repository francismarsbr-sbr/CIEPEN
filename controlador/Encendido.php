<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once('../modelo/conexion.php');

class EncendidoController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function registrarEncendido($id_equipo, $fecha, $tiempo_utilizado) {
        try {
            // Insertar encendido
            $sql = "INSERT INTO registro_encendido (id_equipo, fecha, tiempo_utilizado) VALUES ($1, $2, $3)";
            $result = pg_query_params($this->conexion, $sql, [$id_equipo, $fecha, $tiempo_utilizado]);

            if (!$result) return false;

            // Obtener tiempo total utilizado del equipo
            $sqlTiempo = "SELECT SUM(tiempo_utilizado) AS tiempo_uso_limite FROM registro_encendido WHERE id_equipo = $1";
            $resTiempo = pg_query_params($this->conexion, $sqlTiempo, [$id_equipo]);
            $tiempoTotal = pg_fetch_assoc($resTiempo)['tiempo_uso_limite'];

            // Obtener tiempo límite del equipo
            $sqlLimite = "SELECT tiempo_uso_limite FROM equipo WHERE id = $1";
            $resLimite = pg_query_params($this->conexion, $sqlLimite, [$id_equipo]);
            $tiempoLimite = pg_fetch_assoc($resLimite)['tiempo_uso_limite'];

            if ($tiempoLimite > 0 && $tiempoTotal >= $tiempoLimite) {
                // Registrar mantenimiento preventivo (id_tipo_mantenimiento = 1)
                $sqlMant = "INSERT INTO mantenimiento (id_equipo, id_tipo_mantenimiento, fecha, observaciones, estatus_mant)
                            VALUES ($1, 1, CURRENT_DATE, 'Generado automáticamente por Tiempo Limite de Uso', 'pendiente')";
                pg_query_params($this->conexion, $sqlMant, [$id_equipo]);

                return "limite_superado";
            }

            return true;
        } catch (Exception $e) {
            error_log("Excepción al registrar Encendido: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerEncendido() {
        try {
            $sql = "SELECT
                        e.id AS id,
                        eq.nequipo AS nequipo,
                        TO_CHAR(e.fecha, 'YYYY-MM-DD') AS fecha,
                        e.tiempo_utilizado
                    FROM registro_encendido e
                    INNER JOIN equipo eq ON e.id_equipo = eq.id
                    ORDER BY e.id ASC";

            $resultado = pg_query($this->conexion, $sql);

            $encendido = [];
            if ($resultado) {
                while ($row = pg_fetch_assoc($resultado)) {
                    $encendido[] = $row;
                }
                pg_free_result($resultado);
            } else {
                error_log("Error al ejecutar la consulta: " . pg_last_error($this->conexion));
            }

            return $encendido;
        } catch (Exception $e) {
            error_log("Excepción al obtener encendidos: " . $e->getMessage());
            return [];
        }
    }

    public function obtenerEncendidoPorid($id) {
        try {
            $sql = "SELECT
                        e.id AS id,
                        e.id_equipo,
                        eq.nequipo AS nequipo,
                        TO_CHAR(e.fecha, 'YYYY-MM-DD') AS fecha,
                        e.tiempo_utilizado
                    FROM registro_encendido e
                    INNER JOIN equipo eq ON e.id_equipo = eq.id
                    WHERE e.id = $1";

            $resultado = pg_query_params($this->conexion, $sql, [$id]);

            if ($resultado && pg_num_rows($resultado) > 0) {
                return pg_fetch_assoc($resultado);
            } else {
                return null;
            }
        } catch (Exception $e) {
            error_log("Error al obtener encendido por ID: " . $e->getMessage());
            return null;
        }
    }

    public function modificarEncendido($id, $id_equipo, $fecha, $tiempo_utilizado) {
        try {
            $sql = "UPDATE registro_encendido SET id_equipo = $1, fecha = $2, tiempo_utilizado = $3 WHERE id = $4";
            $resultado = pg_query_params($this->conexion, $sql, [$id_equipo, $fecha, $tiempo_utilizado, $id]);
            return $resultado !== false;
        } catch (Exception $e) {
            error_log("Error al modificar Encendido: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerEstatus() {
        return ['activo', 'inactivo'];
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

$controller = new EncendidoController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['accion'])) {
        enviarRespuesta(false, 'Acción no especificada');
    }

    switch ($input['accion']) {
        case 'registrar':
            $requeridos = ['id_equipo', 'fecha', 'tiempo_utilizado'];
            foreach ($requeridos as $campo) {
                if (!isset($input[$campo]) || trim($input[$campo]) === '') {
                    enviarRespuesta(false, "Campo requerido faltante: $campo");
                }
            }

            $resultado = $controller->registrarEncendido(
                $input['id_equipo'],
                $input['fecha'],
                $input['tiempo_utilizado']
            );

            if ($resultado === "limite_superado") {
                enviarRespuesta(true, 'Encendido registrado. Se ha generado un mantenimiento preventivo por sobreuso.');
            }

            enviarRespuesta($resultado, $resultado ? 'Encendido registrado exitosamente' : 'Error al registrar el encendido');
            break;

        case 'modificar':
            $requeridos = ['modid', 'modid_equipo', 'modfecha', 'modtiempo_utilizado'];
            foreach ($requeridos as $campo) {
                if (!isset($input[$campo])) {
                    enviarRespuesta(false, "Campo requerido faltante: $campo");
                }
            }

            $resultado = $controller->modificarEncendido(
                $input['modid'],
                $input['modid_equipo'],
                $input['modfecha'],
                $input['modtiempo_utilizado']
            );
            enviarRespuesta($resultado, $resultado ? 'Encendido modificado correctamente' : 'Error al modificar encendido');
            break;

        case 'listar':
            $resultado = $controller->obtenerEncendido();
            enviarRespuesta(true, 'Lista de encendidos', $resultado);
            break;

        default:
            enviarRespuesta(false, 'Acción no válida');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['id'])) {
        $id = $_GET['id'];
        $encendido = $controller->obtenerEncendidoPorid($id);
        enviarRespuesta(!!$encendido, $encendido ? 'Encendido encontrado' : 'Encendido no encontrado', $encendido);
    }

    if (isset($_GET['estatus'])) {
        enviarRespuesta(true, 'Lista de estatus', $controller->obtenerEstatus());
    }
}
