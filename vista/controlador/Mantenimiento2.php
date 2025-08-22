<?php
session_start();

require_once('../modelo/conexion.php');
require_once('../libs/tcpdf/tcpdf.php');

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


class MantenimientoController {
    public $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
        if (!$this->conexion) {
            error_log("Error: No se pudo conectar a la base de datos en MantenimientoController.");
        }
    }

  public function registrar($id_equipo, $id_tipo_mantenimiento, $fecha, $observaciones, $id_incidencia = null, $justificacion = null) {
    $sql = "INSERT INTO mantenimiento (id_equipo, id_tipo_mantenimiento, fecha, observaciones, id_incidencia, justificacion, estatus_mant)
            VALUES ($1, $2, $3, $4, $5, $6, 'pendiente')";
    $result = pg_query_params($this->conexion, $sql, [
        $id_equipo,
        $id_tipo_mantenimiento,
        $fecha,
        $observaciones,
        $id_incidencia,
        $justificacion
    ]);

    if (!$result) {
        error_log("Error al registrar mantenimiento: " . pg_last_error($this->conexion));
    }

    return [
        'success' => (bool)$result,
        'message' => $result ? 'Mantenimiento registrado correctamente.' : pg_last_error($this->conexion)
    ];
}

    public function modificar($id, $id_equipo, $id_tipo_mantenimiento, $fecha, $observaciones) {
        error_log("Intentando modificar mantenimiento ID: " . $id . " para equipo ID: " . $id_equipo);
        $sql = "UPDATE mantenimiento 
                 SET id_equipo=$1, id_tipo_mantenimiento=$2, fecha=$3, observaciones=$4 
                 WHERE id=$5";
        $res = pg_query_params($this->conexion, $sql, [$id_equipo, $id_tipo_mantenimiento, $fecha, $observaciones, $id]);
        if (!$res) {
            error_log("Error al modificar mantenimiento ID: " . $id . ": " . pg_last_error($this->conexion) . " SQL: " . $sql);
        } else {
            error_log("Mantenimiento ID: " . $id . " modificado exitosamente.");
        }
        return ['success' => (bool)$res, 'message' => $res ? 'Mantenimiento modificado correctamente.' : pg_last_error($this->conexion)];
    }

    public function obtenerTodos($filtroEquipo = '', $filtroFecha = '') {
        error_log("Iniciando obtenerTodos con filtroEquipo: '$filtroEquipo', filtroFecha: '$filtroFecha'");
        $sql = "SELECT m.id, e.nequipo, e.serial, tm.ntmantenimiento AS ntipo_mantenimiento,
                           m.fecha AS fecha, m.observaciones, m.estatus_mant,
                           m.id_equipo, m.id_tipo_mantenimiento
                 FROM mantenimiento m
                 LEFT JOIN equipo e ON m.id_equipo = e.id 
                 LEFT JOIN tipo_mantenimiento tm ON m.id_tipo_mantenimiento = tm.id
                 WHERE 1=1";

        if ($filtroEquipo) {
            $sql .= " AND LOWER(e.nequipo) LIKE LOWER('%" . pg_escape_string($filtroEquipo) . "%')";
        }
        if ($filtroFecha) {
            $sql .= " AND DATE(m.fecha) = '" . pg_escape_string($filtroFecha) . "'";
        }

        $sql .= " ORDER BY m.fecha ASC";
        error_log("SQL obtenerTodos: " . $sql); 
        $res = pg_query($this->conexion, $sql);

        $datos = [];
        if ($res) {
            $num_rows = pg_num_rows($res);
            error_log("Filas encontradas en obtenerTodos: " . $num_rows); 
            while ($row = pg_fetch_assoc($res)) {
                $row['title'] = 'Mantenimiento: ' . $row['nequipo'];
                $row['start'] = $row['fecha']; 
                $row['description'] = $row['observaciones'];
                $datos[] = $row;
            }
        } else {
            error_log("Error en obtenerTodos: " . pg_last_error($this->conexion));
        }

        return $datos;
    }

    public function obtenerPorId($id) {
        error_log("Iniciando obtenerPorId para ID: " . $id);
        $sql = "SELECT m.id, m.id_equipo, m.id_tipo_mantenimiento, m.fecha AS fecha, m.observaciones, m.estatus_mant,
                           e.nequipo, e.serial, tm.ntmantenimiento AS nombre_tipo_mantenimiento
                 FROM mantenimiento m
                 LEFT JOIN equipo e ON m.id_equipo = e.id
                 LEFT JOIN tipo_mantenimiento tm ON m.id_tipo_mantenimiento = tm.id 
                 WHERE m.id = $1";
        error_log("SQL obtenerPorId: " . $sql . " con ID: " . $id); 
        $res = pg_query_params($this->conexion, $sql, [$id]);
        if (!$res) {
            error_log("Error SQL en obtenerPorId: " . pg_last_error($this->conexion));
            return false;
        }
        $row = pg_fetch_assoc($res);
        error_log("Resultado obtenerPorId para ID " . $id . ": " . ($row ? json_encode($row) : "No encontrado"));
        return $row;
    }

    public function listarRepuestos() {
        error_log("Iniciando listarRepuestos.");
        $sql = "SELECT
                     r.id,
                     r.nrepuesto AS nombre,
                     r.cantidad AS stock,
                     m.nmodelo AS modelo 
                FROM
                    repuesto r
                INNER JOIN
                    modelo m ON r.id_modelo = m.id
                ORDER BY
                    r.nrepuesto ASC;";

        error_log("SQL listarRepuestos: " . $sql); 
        $res = pg_query($this->conexion, $sql);
        $data = [];
        if ($res) {
            $num_rows = pg_num_rows($res);
            error_log("Repuestos listados: " . $num_rows); 
            while ($row = pg_fetch_assoc($res)) {
                $data[] = $row;
            }
        } else {
            error_log("Error al listar repuestos: " . pg_last_error($this->conexion));
        }
        return $data;
    }

    public function listarConsumibles() {
        error_log("Iniciando listarConsumibles.");
        $sql = "SELECT
                     c.id,
                     c.nconsumible AS nombre,
                     c.cantidad AS stock,
                     ma.nmarca AS marca 
                FROM
                    consumible c
                INNER JOIN
                    marca ma ON c.id_marca = ma.id
                ORDER BY
                    c.nconsumible ASC";

        error_log("SQL listarConsumibles: " . $sql); 
        $res = pg_query($this->conexion, $sql);
        $data = [];
        if ($res) {
            $num_rows = pg_num_rows($res);
            error_log("Consumibles listados: " . $num_rows); 
            while ($row = pg_fetch_assoc($res)) {
                $data[] = $row;
            }
        } else {
            error_log("Error al listar consumibles: " . pg_last_error($this->conexion));
        }
        return $data;
    }

    public function obtenerMantenimientoDetalladoPorId($idMantenimiento) {
        error_log("Iniciando obtenerMantenimientoDetalladoPorId para ID: " . $idMantenimiento);
        // Consulta base para obtener los detalles del mantenimiento
        $sqlMantenimiento = "SELECT m.id, e.nequipo, e.serial, tm.ntmantenimiento AS ntipo_mantenimiento,
                            m.fecha AS fecha, m.observaciones, m.estatus_mant,
                            m.id_equipo, m.id_tipo_mantenimiento,
                            COALESCE(m.justificacion, '') AS justificacion,
                            COALESCE(i.nincidencia, '') AS nincidencia
                     FROM mantenimiento m
                     LEFT JOIN equipo e ON m.id_equipo = e.id
                     LEFT JOIN tipo_mantenimiento tm ON m.id_tipo_mantenimiento = tm.id
                     LEFT JOIN incidencia i ON m.id_incidencia = i.id
                     WHERE m.id = $1";

        $resMantenimiento = pg_query_params($this->conexion, $sqlMantenimiento, [$idMantenimiento]);

        if (!$resMantenimiento || pg_num_rows($resMantenimiento) === 0) {
            error_log("Mantenimiento ID $idMantenimiento no encontrado para detalles.");
            return ['success' => false, 'message' => 'Mantenimiento no encontrado.'];
        }

        $mantenimiento = pg_fetch_assoc($resMantenimiento);
        $estatus = $mantenimiento['estatus_mant'];

        // Lógica condicional para añadir recursos según el estatus
        if ($estatus === 'en espera') {
            // Consulta para obtener los recursos SOLICITADOS (para estatus 'en espera')
            // NOTA: 'mantenimiento_recurso_solicitado' y 'master_recursos' son nombres de tablas/columnas de ejemplo.
            // Asegúrate de que coincidan con tu esquema de BD real.
            $sqlRecursosSolicitados = "SELECT scd.tipo_recurso, scd.nombre_recurso, scd.cantidad
                                         FROM solicitudes_compra sc
                                         JOIN solicitudes_compra_detalle scd ON sc.id = scd.id_solicitud
                                         WHERE sc.id_mantenimiento = $1 ORDER BY scd.nombre_recurso ASC";
            $resRecursosSolicitados = pg_query_params($this->conexion, $sqlRecursosSolicitados, [$idMantenimiento]);
            
            $recursosSolicitados = [];
            if ($resRecursosSolicitados) {
                while ($row = pg_fetch_assoc($resRecursosSolicitados)) {
                    $recursosSolicitados[] = $row;
                }
            }
            $mantenimiento['recursos_solicitados'] = $recursosSolicitados;
            error_log("Recursos solicitados para mantenimiento ID " . $idMantenimiento . ": " . json_encode($recursosSolicitados));

        } else if ($estatus === 'procesado') {
            // Consulta para obtener los recursos UTILIZADOS (para estatus 'procesado')
            // COALESCE se usa para obtener el nombre y código de la columna correcta (repuesto o consumible)
            $sqlRecursosUtilizados = "SELECT mru.id_mantenimiento_recurso_utilizado,
                                             mru.tipo_recurso,
                                             COALESCE(r.nrepuesto, c.nconsumible) AS nombre_recurso,
                                             -- Asume que 'repuesto' y 'consumible' tienen 'codigo_interno' si lo necesitas
                                             -- COALESCE(r.codigo_interno, c.codigo_interno) AS codigo_interno, 
                                             mru.cantidad_utilizada, mru.fecha_uso
                                        FROM mantenimiento_recurso_utilizado mru
                                        LEFT JOIN repuesto r ON mru.id_repuesto_utilizado = r.id
                                        LEFT JOIN consumible c ON mru.id_consumible_utilizado = c.id
                                        WHERE mru.id_mantenimiento = $1 ORDER BY nombre_recurso ASC";
            $resRecursosUtilizados = pg_query_params($this->conexion, $sqlRecursosUtilizados, [$idMantenimiento]);

            $recursosUtilizados = [];
            if ($resRecursosUtilizados) {
                while ($row = pg_fetch_assoc($resRecursosUtilizados)) {
                    $recursosUtilizados[] = $row;
                }
            }
            $mantenimiento['recursos_utilizados'] = $recursosUtilizados;
            error_log("Recursos utilizados para mantenimiento ID " . $idMantenimiento . ": " . json_encode($recursosUtilizados));
        }

        return ['success' => true, 'data' => $mantenimiento];
    }

    public function procesarMantenimiento(int $idMantenimiento, array $recursosUtilizados) {
        error_log("Iniciando procesarMantenimiento para ID: " . $idMantenimiento);
        pg_query($this->conexion, "BEGIN");

        try {
            // 1. Actualizar el estatus del mantenimiento a 'procesado'
            $sql_update_estatus = "UPDATE mantenimiento SET estatus_mant = 'procesado' WHERE id = $1";
            error_log("SQL UPDATE estatus: " . $sql_update_estatus . " con ID: " . $idMantenimiento);
            $res_update = pg_query_params($this->conexion, $sql_update_estatus, [$idMantenimiento]);

            if (!$res_update || pg_affected_rows($res_update) === 0) {
                $error_msg = "Error al actualizar el estatus del mantenimiento a 'procesado' o mantenimiento ID " . $idMantenimiento . " no encontrado. SQL Error: " . pg_last_error($this->conexion);
                error_log($error_msg);
                throw new Exception($error_msg);
            }
            error_log("Estatus de mantenimiento " . $idMantenimiento . " actualizado a 'procesado'.");

            // 2. Registrar los recursos utilizados y descontar stock
            foreach ($recursosUtilizados as $index => $recurso) {
                error_log("Procesando recurso #" . $index . ": " . json_encode($recurso));
                $idRecurso = $recurso['id_recurso'] ?? null;
                $cantidad = (int)($recurso['cantidad'] ?? 0);
                $tipoRecurso = $recurso['tipo_recurso'] ?? null; 

                if (!$idRecurso || $cantidad <= 0 || !$tipoRecurso) {
                    $error_msg = "Datos de recurso inválidos o incompletos en índice " . $index . ": " . json_encode($recurso);
                    error_log($error_msg);
                    throw new Exception($error_msg);
                }

                $tablaStock = '';
                $idCol = 'id'; 
                $nombreCol = '';
                
                // Nuevas variables para los IDs específicos de FK
                $idRepuestoUtilizado = null;
                $idConsumibleUtilizado = null;

                if ($tipoRecurso === 'repuesto') {
                    $tablaStock = 'repuesto';
                    $nombreCol = 'nrepuesto';
                    $idRepuestoUtilizado = (int)$idRecurso; // Asignar a la columna de repuesto
                } elseif ($tipoRecurso === 'consumible') {
                    $tablaStock = 'consumible';
                    $nombreCol = 'nconsumible';
                    $idConsumibleUtilizado = (int)$idRecurso; // Asignar a la columna de consumible
                } else {
                    $error_msg = "Tipo de recurso '$tipoRecurso' no reconocido para recurso ID: $idRecurso.";
                    error_log($error_msg);
                    throw new Exception($error_msg);
                }

                // Obtener stock actual y nombre del recurso (bloquear la fila)
                $query_check_stock = "SELECT $idCol, cantidad, $nombreCol FROM $tablaStock WHERE $idCol = $1 FOR UPDATE";
                error_log("SQL Check Stock para " . $tipoRecurso . ": " . $query_check_stock . " con ID: " . $idRecurso);
                $res_stock_check = pg_query_params($this->conexion, $query_check_stock, [(int)$idRecurso]);

                if (!$res_stock_check || pg_num_rows($res_stock_check) === 0) {
                    $error_msg = "No se encontró el $tipoRecurso con ID: $idRecurso o error en la consulta de stock: " . pg_last_error($this->conexion);
                    error_log($error_msg);
                    throw new Exception($error_msg);
                }

                $row_stock = pg_fetch_assoc($res_stock_check);
                error_log("Stock actual de " . $row_stock[$nombreCol] . " (" . $tipoRecurso . " ID " . $idRecurso . "): " . $row_stock['cantidad'] . ", Solicitado: " . $cantidad);
                if ($row_stock['cantidad'] < $cantidad) {
                    $error_msg = "Stock insuficiente para " . $row_stock[$nombreCol] . ". Disponible: " . $row_stock['cantidad'] . ", Solicitado: $cantidad.";
                    error_log($error_msg);
                    throw new Exception($error_msg);
                }

                $nuevoStock = $row_stock['cantidad'] - $cantidad;

                // Descontar del stock del recurso
                $sql_update_stock = "UPDATE $tablaStock SET cantidad = $1 WHERE $idCol = $2";
                error_log("SQL UPDATE Stock para " . $tipoRecurso . ": " . $sql_update_stock . " con valores: " . $nuevoStock . ", " . $idRecurso);
                $update = pg_query_params($this->conexion, $sql_update_stock, [$nuevoStock, (int)$idRecurso]);
                if (!$update || pg_affected_rows($update) === 0) {
                    $error_msg = "Error al descontar stock del $tipoRecurso: " . $row_stock[$nombreCol] . ". SQL Error: " . pg_last_error($this->conexion);
                    error_log($error_msg);
                    throw new Exception($error_msg);
                }
                error_log("Stock de " . $row_stock[$nombreCol] . " actualizado a: " . $nuevoStock);

                // Insertar en tabla de historial (mantenimiento_recurso_utilizado)
                $sql_insert_utilizado = "INSERT INTO mantenimiento_recurso_utilizado (id_mantenimiento, id_repuesto_utilizado, id_consumible_utilizado, tipo_recurso, cantidad_utilizada, fecha_uso)
                                                 VALUES ($1, $2, $3, $4, $5, CURRENT_TIMESTAMP)";
                error_log("SQL INSERT utilizado: " . $sql_insert_utilizado . " con valores: " . json_encode([$idMantenimiento, $idRepuestoUtilizado, $idConsumibleUtilizado, $tipoRecurso, $cantidad]));
                $res_insert = pg_query_params($this->conexion, $sql_insert_utilizado, [
                    $idMantenimiento,
                    $idRepuestoUtilizado,   
                    $idConsumibleUtilizado, 
                    $tipoRecurso,
                    $cantidad 
                ]);
                if (!$res_insert) {
                    $error_msg = "Error al registrar el $tipoRecurso utilizado (ID: $idRecurso, Cantidad: $cantidad) para mantenimiento ID: $idMantenimiento. SQL Error: " . pg_last_error($this->conexion);
                    error_log($error_msg);
                    throw new Exception($error_msg);
                }
                error_log("Recurso " . $tipoRecurso . " (ID: " . $idRecurso . ", Cantidad: " . $cantidad . ") registrado para mantenimiento " . $idMantenimiento . ".");
            }

            pg_query($this->conexion, "COMMIT");
            error_log("Transacción COMMIT exitosa para mantenimiento ID: " . $idMantenimiento);
            return ['success' => true, 'message' => 'Mantenimiento procesado correctamente y recursos descontados.'];

        } catch (Exception $e) {
            pg_query($this->conexion, "ROLLBACK");
            error_log("TRANSACCION FALLIDA para mantenimiento ID " . $idMantenimiento . ": " . $e->getMessage()); 
            return ['success' => false, 'message' => 'Error al procesar el mantenimiento: ' . $e->getMessage()];
        }
    }

    public function actualizarEstatus($id, $estatus_mant) {
        error_log("Intentando actualizar estatus para mantenimiento ID: " . $id . " a: " . $estatus_mant);
        $permitidos = ['pendiente', 'en espera', 'procesado', 'cancelado']; 
        $estatus_mant = strtolower(trim($estatus_mant));

        // 1. Validar el nuevo estado (lo que ya tenías)
        if (!in_array($estatus_mant, $permitidos)) {
            error_log("[actualizarEstatus] Estatus no permitido: '$estatus_mant' para ID $id");
            return ['success' => false, 'message' => "Estatus '$estatus_mant' no permitido."];
        }

        // 2. Obtener el estado actual del mantenimiento
        $sql_get_current_status = "SELECT estatus_mant FROM mantenimiento WHERE id = $1";
        $res_current_status = pg_query_params($this->conexion, $sql_get_current_status, [$id]);

        if (!$res_current_status || pg_num_rows($res_current_status) === 0) {
            error_log("[actualizarEstatus] Mantenimiento ID $id no encontrado.");
            return ['success' => false, 'message' => 'Mantenimiento no encontrado.'];
        }

        $current_status_row = pg_fetch_assoc($res_current_status);
        $current_status = $current_status_row['estatus_mant'];
        error_log("[actualizarEstatus] Estado actual de mantenimiento ID $id: '$current_status'.");

        // 3. ¡La nueva regla de negocio! Si el estado actual es 'procesado', no permitir cambios.
        if ($current_status === 'procesado') {
            error_log("[actualizarEstatus] Intento de cambiar estado de mantenimiento ID $id (ya 'procesado'). Operación denegada.");
            return ['success' => false, 'message' => 'No se puede cambiar el estado de un mantenimiento que ya ha sido procesado.'];
        }

        // 4. Si llegamos aquí, el cambio es permitido, procede con la actualización (lo que ya tenías)
        $sql = "UPDATE mantenimiento SET estatus_mant = $1 WHERE id = $2";
        error_log("SQL actualizarEstatus: " . $sql . " con valores: " . $estatus_mant . ", " . $id);
        $res = pg_query_params($this->conexion, $sql, [$estatus_mant, $id]);

        if (!$res) {
            error_log("[actualizarEstatus] Error en query: " . pg_last_error($this->conexion) . " para ID $id, estatus '$estatus_mant'");
            return ['success' => false, 'message' => 'Error en la base de datos al actualizar estatus.'];
        }

        $affected = pg_affected_rows($res);
        if ($affected === 0) {
            error_log("[actualizarEstatus] No se afectó ninguna fila para ID $id con estatus '$estatus_mant'. Puede que ya tuviera ese estatus o no existe.");
            return ['success' => true, 'message' => 'Estatus actualizado (o ya tenía este estatus).'];
        }

        error_log("[actualizarEstatus] Estatus actualizado correctamente a '$estatus_mant' para mantenimiento ID $id");
        return ['success' => true, 'message' => 'Estatus actualizado correctamente.'];
    }

    public function guardarSolicitudRecursos($idMantenimiento, $observaciones, $prioridad, $fechaLimite, $solicitadoPor, $recursos, $cantidades, $tiposRecursos) {
        error_log("Iniciando guardarSolicitudRecursos para Mantenimiento ID: " . $idMantenimiento . ". Solicitado por ID: " . $solicitadoPor);
        pg_query($this->conexion, "BEGIN");

        try {
            // 1. Insertar la solicitud de compra principal
            $sql = "INSERT INTO solicitudes_compra (id_mantenimiento, observaciones_solicitud, prioridad, fecha_limite_requerida, solicitado_por)
                             VALUES ($1, $2, $3, $4, $5) RETURNING id";
            error_log("SQL INSERT Solicitud Principal: " . $sql . " con valores: " . json_encode([$idMantenimiento, $observaciones, $prioridad, $fechaLimite, $solicitadoPor]));
            $res = pg_query_params($this->conexion, $sql, [$idMantenimiento, $observaciones, $prioridad, $fechaLimite, $solicitadoPor]);
            
            if (!$res) {
                $error_msg = 'Error al insertar la solicitud principal: ' . pg_last_error($this->conexion);
                error_log($error_msg);
                throw new Exception($error_msg);
            }

            $row = pg_fetch_assoc($res);
            $idSolicitud = $row['id'];
            error_log("Solicitud de compra principal insertada con ID: " . $idSolicitud);

            // 2. Insertar los detalles de los recursos de la solicitud
            $sqlDetalle = "INSERT INTO solicitudes_compra_detalle (id_solicitud, tipo_recurso, nombre_recurso, cantidad)
                                 VALUES ($1, $2, $3, $4)";
            for ($i = 0; $i < count($recursos); $i++) {
                $tipo = isset($tiposRecursos[$i]) ? $tiposRecursos[$i] : 'material'; 
                error_log("SQL INSERT Detalle Solicitud: " . $sqlDetalle . " con valores: " . json_encode([$idSolicitud, $tipo, $recursos[$i], $cantidades[$i]]));
                $detail_res = pg_query_params($this->conexion, $sqlDetalle, [
                    $idSolicitud,
                    $tipo,
                    $recursos[$i],
                    $cantidades[$i]
                ]);
                if (!$detail_res) {
                    $error_msg = 'Error al insertar detalles de recursos para ' . $recursos[$i] . ': ' . pg_last_error($this->conexion);
                    error_log($error_msg);
                    throw new Exception($error_msg);
                }
                error_log("Detalle de recurso '" . $recursos[$i] . "' insertado para Solicitud ID: " . $idSolicitud);
            }

            // 3. Actualizar el estado del mantenimiento a 'en espera'
            $sql_update_estatus = "UPDATE mantenimiento SET estatus_mant = 'en espera' WHERE id = $1";
            error_log("SQL UPDATE Estatus Mantenimiento a 'en espera': " . $sql_update_estatus . " con ID: " . $idMantenimiento);
            $update_res = pg_query_params($this->conexion, $sql_update_estatus, [$idMantenimiento]);

            if (!$update_res || pg_affected_rows($update_res) === 0) {
                $error_msg = 'Error al actualizar el estado del mantenimiento a "en espera" o mantenimiento no encontrado. SQL Error: ' . pg_last_error($this->conexion);
                error_log($error_msg);
                throw new Exception($error_msg);
            }
            error_log("Estatus de mantenimiento " . $idMantenimiento . " actualizado a 'en espera'.");

            pg_query($this->conexion, "COMMIT");
            error_log("Transacción COMMIT exitosa para solicitud de recursos Mantenimiento ID: " . $idMantenimiento);

            // Generar PDF 
            $pdf = new TCPDF();
            $pdf->AddPage();
            $pdf->SetFont('helvetica', '', 12);
            $html = "<h1>Solicitud de Recursos</h1>";
            $html .= "<p><strong>ID Solicitud:</strong> $idSolicitud</p>";
            $html .= "<p><strong>ID Mantenimiento:</strong> $idMantenimiento</p>";
            $html .= "<p><strong>Prioridad:</strong> $prioridad</p>";
            $html .= "<p><strong>Fecha Límite:</strong> $fechaLimite</p>";
            $html .= "<p><strong>Observaciones:</strong><br>" . nl2br(htmlspecialchars($observaciones)) . "</p>";
            $html .= "<h3>Recursos Requeridos:</h3><table border=\"1\" cellpadding=\"5\">
                                <tr><th>Tipo</th><th>Recurso</th><th>Cantidad</th></tr>";
            for ($i = 0; $i < count($recursos); $i++) {
                $html .= "<tr><td>" . htmlspecialchars($tiposRecursos[$i] ?? 'material') . "</td><td>" . htmlspecialchars($recursos[$i]) . "</td><td>" . htmlspecialchars($cantidades[$i]) . "</td></tr>";
            }
            $html .= "</table>";

            $pdf->writeHTML($html, true, false, true, false, '');

            $carpeta = realpath(__DIR__ . '/../solicitudes_pdf/');
            if (!file_exists($carpeta)) { 
                mkdir($carpeta, 0777, true);
                error_log("Carpeta de PDF creada: " . $carpeta);
            }
            $fileName = $carpeta . DIRECTORY_SEPARATOR . 'solicitud_' . $idSolicitud . '_' . time() . '.pdf';
            $pdf->Output($fileName, 'F');
            error_log("PDF de solicitud generado en: " . $fileName);
                
            // Traer nombre del usuario que hizo la solicitud
            $sql_usuario = "SELECT p.nombre_usuario 
                            FROM persona p 
                            WHERE p.id = $1"; 
            $query_usuario = pg_query_params($this->conexion, $sql_usuario, [$solicitadoPor]);
            $usuario_info = pg_fetch_assoc($query_usuario);
            $nombreUsuario = $usuario_info['nombre_usuario'] ?? 'Desconocido';
            error_log("Nombre de usuario para solicitud: " . $nombreUsuario);


            return [
                'success' => true,
                'message' => 'Solicitud registrada, estado actualizado y PDF generado.',
                'data' => [
                    'id_solicitud' => $idSolicitud,
                    'pdf_path' => $fileName,
                    'solicitado_por_nombre' => $nombreUsuario 
                ]
            ];

        } catch (Exception $e) {
            pg_query($this->conexion, "ROLLBACK");
            error_log("Error en guardarSolicitudRecursos (ROLLBACK): " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al guardar la solicitud de recursos: ' . $e->getMessage()];
        }
    }
} // <--- ¡Este corchete de cierre de la clase MantenimientoController estaba faltando o mal colocado!

// === ROUTING ÚNICO Y CENTRALIZADO ===
$controller = new MantenimientoController();

function respuesta($success, $message, $data = null) {
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

// Unificar la recepción de datos POST (JSON o form-data)
$input = json_decode(file_get_contents("php://input"), true) ?? [];
$data = array_merge($_POST, $input); 

error_log("Acción recibida: " . ($data['accion'] ?? 'Ninguna') . " - Datos recibidos: " . json_encode($data)); 

if (!isset($data['accion'])) {
    error_log("Acción no especificada en la solicitud.");
    respuesta(false, 'Acción no especificada.');
}

switch ($data['accion']) {
    case 'listar':
        $filtroEquipo = $data['filtroEquipo'] ?? '';
        $filtroFecha = $data['filtroFecha'] ?? '';
        $mantenimientos = $controller->obtenerTodos($filtroEquipo, $filtroFecha);
        respuesta(true, 'Mantenimientos obtenidos', $mantenimientos);
        break;

    case 'obtenerMantenimientoPorId':
        $id = $data['id'] ?? null;
        if (!$id) {
            error_log("ID de mantenimiento no proporcionado para obtener.");
            respuesta(false, 'ID de mantenimiento no proporcionado para obtener.');
        }
        $mant = $controller->obtenerPorId((int)$id);
        if ($mant) {
            respuesta(true, 'Mantenimiento obtenido', $mant);
        } else {
            respuesta(false, 'Mantenimiento no encontrado o error en la base de datos.');
        }
        break;

    case 'obtenerMantenimientoDetallado': // Asegúrate de que esta acción esté en tu frontend para la función 'ver'
        $id = $data['id'] ?? null;
        if (!$id) {
            error_log("ID de mantenimiento no proporcionado para obtener detalles.");
            respuesta(false, 'ID de mantenimiento no proporcionado para obtener detalles.');
        }
        $res = $controller->obtenerMantenimientoDetalladoPorId((int)$id);
        respuesta($res['success'], $res['message'] ?? 'Detalles obtenidos', $res['data'] ?? null);
        break;

    case 'registrar':
    // Log de entrada
    error_log("Entrando en registrar con datos: " . json_encode($data));

    // Validar campos obligatorios mínimos
    if (!isset($data['id_equipo'], $data['id_tipo_mantenimiento'], $data['fecha'], $data['observaciones'])) {
        error_log("Datos incompletos para registrar mantenimiento: " . json_encode($data));
        respuesta(false, 'Datos incompletos para registrar mantenimiento.');
        break;
    }

    // Verificar si ya existe mantenimiento pendiente o en espera para este equipo
    $checkSql = "SELECT COUNT(*) FROM mantenimiento 
                 WHERE id_equipo = $1 AND estatus_mant IN ('pendiente', 'en espera')";
    $checkResult = pg_query_params($controller->conexion, $checkSql, [$data['id_equipo']]);

    if ($checkResult && pg_fetch_result($checkResult, 0, 0) > 0) {
        respuesta(false, 'Ya existe un mantenimiento pendiente o en espera para este equipo.');
        break;
    }

    // Convertir campos opcionales vacíos a null
    $id_incidencia = isset($data['id_incidencia']) && $data['id_incidencia'] !== '' ? $data['id_incidencia'] : null;
    $justificacion = isset($data['justificacion']) && $data['justificacion'] !== '' ? $data['justificacion'] : null;

    // Llamar a la función registrar del controlador
    $res = $controller->registrar(
        $data['id_equipo'],
        $data['id_tipo_mantenimiento'],
        $data['fecha'],
        $data['observaciones'],
        $id_incidencia,
        $justificacion
    );

    respuesta($res['success'], $res['message']);
    break;

    case 'modificar':
        if (!isset($data['id'], $data['id_equipo'], $data['id_tipo_mantenimiento'], $data['fecha'], $data['observaciones'])) {
            error_log("Datos incompletos para modificar mantenimiento: " . json_encode($data));
            respuesta(false, 'Datos incompletos para modificar mantenimiento.');
        }
        $res = $controller->modificar(
            $data['id'],
            $data['id_equipo'],
            $data['id_tipo_mantenimiento'],
            $data['fecha'],
            $data['observaciones']
        );
        respuesta($res['success'], $res['message']);
        break;

    case 'actualizarEstatus':
        $id = $data['id'] ?? null;
        $estatus = $data['estatus'] ?? '';
        if (!$id || !$estatus) {
            error_log("ID o estatus no proporcionado para actualizar estatus.");
            respuesta(false, 'ID o estatus no proporcionado para actualizar.');
        }
        $res = $controller->actualizarEstatus((int)$id, $estatus);
        respuesta($res['success'], $res['message']);
        break;

    case 'guardarSolicitudRecursos':
        $idMantenimiento = $data['idMantenimiento'] ?? null;
        $observaciones = $data['observaciones'] ?? '';
        $prioridad = $data['prioridad'] ?? '';
        $fechaLimite = $data['fecha_limite'] ?? '';
        $solicitadoPor = $_SESSION['usuario_id'] ?? $_SESSION['id'] ?? null; 

        if (!$solicitadoPor) {
            error_log("Usuario no autenticado para registrar solicitud.");
            respuesta(false, 'Usuario no autenticado para registrar solicitud.');
        }

        $recursos = $data['recursos'] ?? [];
        $cantidades = $data['cantidades'] ?? [];
        $tiposRecursos = $data['tipos'] ?? [];

        if (empty($recursos) || empty($cantidades) || count($recursos) !== count($cantidades) || count($recursos) !== count($tiposRecursos)) {
            error_log("Recursos, cantidades o tipos vacíos/desparejos para solicitud: " . json_encode($data));
            respuesta(false, 'Recursos, cantidades o tipos vacíos/desparejos para solicitud.');
        }

        $res = $controller->guardarSolicitudRecursos($idMantenimiento, $observaciones, $prioridad, $fechaLimite, $solicitadoPor, $recursos, $cantidades, $tiposRecursos);
        respuesta($res['success'], $res['message'], $res['data'] ?? null); // <--- Línea completada
        break; // <--- Break agregado

    case 'procesarMantenimiento':
        $id = $data['id'] ?? null;
        $recursosUtilizados = $data['recursos_utilizados'] ?? [];

        error_log("Recibida acción 'procesarMantenimiento' para ID: " . ($id ?? 'NULL') . ", Recursos recibidos: " . json_encode($recursosUtilizados)); 

        if (!$id) {
            error_log("ID de mantenimiento no proporcionado para procesar.");
            respuesta(false, 'ID de mantenimiento no proporcionado para procesar.');
        }
        if (!is_array($recursosUtilizados) || empty($recursosUtilizados)) {
            error_log("Recursos utilizados vacíos o con formato incorrecto: " . json_encode($recursosUtilizados));
            respuesta(false, 'Recursos utilizados vacíos o con formato incorrecto.');
        }

        $res = $controller->procesarMantenimiento((int)$id, $recursosUtilizados);
        respuesta($res['success'], $res['message']);
        break;

    case 'repuestosAgotados':
        $sql = "SELECT r.nrepuesto, m.nmodelo AS modelo, r.cantidad AS stock_actual
                FROM repuesto r
                LEFT JOIN modelo m ON r.id_modelo = m.id
                WHERE r.cantidad <= 0";
        error_log("SQL repuestosAgotados: " . $sql);
        $res = pg_query($controller->conexion, $sql);
        $repuestos = [];
        if ($res) {
            while ($row = pg_fetch_assoc($res)) {
                $repuestos[] = $row;
            }
            respuesta(true, 'Repuestos agotados listados.', ['repuestos' => $repuestos]);
        } else {
            error_log("Error al listar repuestos agotados: " . pg_last_error($controller->conexion));
            respuesta(false, 'Error al listar repuestos agotados: ' . pg_last_error($controller->conexion));
        }
        break;

    case 'consumiblesAgotados':
        $sql = "SELECT c.nconsumible, m.nmarca AS marca, c.cantidad AS stock_actual
                FROM consumible c
                LEFT JOIN marca m ON c.id_marca = m.id
                WHERE c.cantidad <= 0";
        error_log("SQL consumiblesAgotados: " . $sql);
        $res = pg_query($controller->conexion, $sql);
        $consumibles = [];
        if ($res) {
            while ($row = pg_fetch_assoc($res)) {
                $consumibles[] = $row;
            }
            respuesta(true, 'Consumibles agotados listados.', ['consumibles' => $consumibles]);
        } else {
            error_log("Error al listar consumibles agotados: " . pg_last_error($controller->conexion));
            respuesta(false, 'Error al listar consumibles agotados: ' . pg_last_error($controller->conexion));
        }
        break;

  case 'listarEventos':
    header('Content-Type: application/json');

    // Ocultar errores PHP para que no interfieran (opcional en producción)
    // error_reporting(0);

    if (!$controller->conexion) {
        echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos.']);
        exit;
    }

    $query = "   SELECT 
        m.id, 
        m.id_equipo, 
        e.nequipo, 
        m.fecha, 
        m.estatus_mant, 
        m.observaciones
    FROM mantenimiento m
    JOIN equipo e ON m.id_equipo = e.id";
    $result = pg_query($controller->conexion, $query);

    if (!$result) {
        echo json_encode(['success' => false, 'message' => 'Error en la consulta: ' . pg_last_error($controller->conexion)]);
        exit;
    }

    $eventos = [];
    while ($row = pg_fetch_assoc($result)) {
        $start = $row['fecha'];
        if (strlen($start) == 10) {
        }
        $eventos[] = [
            'id' => $row['id'],
            'title' => "{$row['nequipo']} - {$row['estatus_mant']}",
            'start' => $start,
            'description' => $row['observaciones'],
            'status' => $row['estatus_mant']
        ];
    }

    echo json_encode($eventos);
    break;


    
    case 'listarRepuestos':
        $repuestos = $controller->listarRepuestos();
        respuesta(true, 'Repuestos disponibles listados.', $repuestos);
        break;

    case 'listarConsumibles':
        $consumibles = $controller->listarConsumibles();
        respuesta(true, 'Consumibles disponibles listados.', $consumibles);
        break;

    default:
        error_log("Acción no válida o no reconocida: " . ($data['accion'] ?? 'No definida') . ". Datos completos: " . json_encode($data));
        respuesta(false, 'Acción no válida o no reconocida.');
}
?>