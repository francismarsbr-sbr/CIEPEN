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
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    
        $solicitante_id = null;
        if ((int)$id_tipo_mantenimiento === 2 && isset($_SESSION['usuario_id'])) {
            $solicitante_id = $_SESSION['usuario_id'];
        }
    
        // Insertar mantenimiento
        $sql = "INSERT INTO mantenimiento (
                    id_equipo, id_tipo_mantenimiento, fecha, observaciones,
                    id_incidencia, justificacion, estatus_mant, solicitante_id
                ) VALUES ($1, $2, $3, $4, $5, $6, 'pendiente', $7) RETURNING id";
        $params = [
            $id_equipo,
            $id_tipo_mantenimiento,
            $fecha,
            $observaciones,
            $id_incidencia,
            $justificacion,
            $solicitante_id
        ];
        $result = pg_query_params($this->conexion, $sql, $params);
    
        if (!$result) {
            $error = pg_last_error($this->conexion);
            error_log("❌ Error al registrar mantenimiento: " . $error);
            return [
                'success' => false,
                'message' => "Error al registrar mantenimiento: " . $error
            ];
        }
    
        $id_mantenimiento = pg_fetch_result($result, 0, 'id');
        error_log("✅ Mantenimiento registrado con ID $id_mantenimiento para equipo $id_equipo");
    
        // Si es mantenimiento correctivo (id_tipo_mantenimiento == 2), actualizar equipo a inactivo
        if ((int)$id_tipo_mantenimiento === 2) {
            // Verificar que exista el equipo
            $checkEquipo = pg_query_params($this->conexion, "SELECT id FROM equipo WHERE id = $1", [$id_equipo]);
            if (!$checkEquipo || pg_num_rows($checkEquipo) === 0) {
                error_log("❌ No se encontró el equipo con ID $id_equipo para actualizar estatus");
            } else {
                $sql_update = "UPDATE equipo SET id_estatus = 2 WHERE id = $1";
                $res_update = pg_query_params($this->conexion, $sql_update, [$id_equipo]);
    
                if (!$res_update) {
                    $error_update = pg_last_error($this->conexion);
                    error_log("❌ Error al poner el equipo en inactivo: " . $error_update);
                    return [
                        'success' => false,
                        'message' => "Mantenimiento registrado, pero error al poner el equipo en inactivo: " . $error_update
                    ];
                } elseif (pg_affected_rows($res_update) === 0) {
                    error_log("❌ La actualización del estatus no afectó ninguna fila. ID equipo: $id_equipo");
                } else {
                    error_log("✅ Equipo $id_equipo actualizado correctamente a inactivo (id_estatus=2)");
                }
            }
        }
    
        return [
            'success' => true,
            'message' => '✅ Mantenimiento registrado correctamente.',
            'data' => ['id_mantenimiento' => $id_mantenimiento]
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

    $sql = "SELECT 
                m.id, 
                e.nequipo, 
                e.serial, 
                tm.ntmantenimiento AS ntipo_mantenimiento,
                t.ntipo AS tipo_equipo,  -- ← tipo del equipo
                m.fecha AS fecha, 
                m.observaciones, 
                m.estatus_mant,
                m.id_equipo, 
                m.id_tipo_mantenimiento
            FROM mantenimiento m
            LEFT JOIN equipo e ON m.id_equipo = e.id 
            LEFT JOIN tipo_mantenimiento tm ON m.id_tipo_mantenimiento = tm.id
            LEFT JOIN tipo t ON e.id_tipo = t.id_tipo  -- ← join con la tabla tipo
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
        LEFT JOIN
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
        LEFT JOIN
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

     
        if ($estatus === 'en espera') {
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
            $sqlRecursosUtilizados = "SELECT mru.id_mantenimiento_recurso_utilizado,
                                             mru.tipo_recurso,
                                             COALESCE(r.nrepuesto, c.nconsumible) AS nombre_recurso,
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

    /**
     * Procesa un mantenimiento (correctivo o preventivo).
     * - Si es correctivo: descuenta stock, inserta en mantenimiento_recurso_utilizado y cambia estatus a procesado.
     * - Si es preventivo: antes de procesar, debe recibir tareas y guardarlas en tareas_realizadas, luego procesa igual.
     * - Si falta stock en ambos casos, llama a guardarSolicitudRecursos, genera PDF y pone el mantenimiento en espera.
     */
    public function procesarMantenimiento($idMantenimiento, $observaciones, $recursos, $cantidades, $tiposRecursos, $tareas = []) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        error_log("==== Iniciando procesarMantenimiento ====");
    
        // Decodificar tareas si viene como string JSON
        if (is_string($tareas)) {
            $tareasDecoded = json_decode($tareas, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $tareas = $tareasDecoded;
            } else {
                error_log("Error al decodificar tareas JSON: " . json_last_error_msg());
                $tareas = [];
            }
        }
        error_log("Tareas recibidas: " . print_r($tareas, true));
    
        pg_query($this->conexion, "BEGIN");
        try {
            $usuarioProcesaId = $_SESSION['usuario_id'] ?? null;
            if (!$usuarioProcesaId) {
                throw new Exception("Usuario no autenticado para procesar mantenimiento.");
            }
    
            // Obtener tipo de mantenimiento
            $tipoMantRes = pg_query_params(
                $this->conexion,
                "SELECT id_tipo_mantenimiento, id_equipo FROM mantenimiento WHERE id = $1",
                [$idMantenimiento]
            );
            if (!$tipoMantRes || pg_num_rows($tipoMantRes) === 0) {
                throw new Exception("Mantenimiento no encontrado.");
            }
            $tipoMantenimientoId = (int)pg_fetch_result($tipoMantRes, 0, 0);
            $idEquipo = (int)pg_fetch_result($tipoMantRes, 0, 1);
    
            $tipoMantNombre = null;
            $tipoMantNombreRes = pg_query_params(
                $this->conexion,
                "SELECT ntmantenimiento FROM tipo_mantenimiento WHERE id = $1",
                [$tipoMantenimientoId]
            );
            if ($tipoMantNombreRes && pg_num_rows($tipoMantNombreRes) > 0) {
                $tipoMantNombre = pg_fetch_result($tipoMantNombreRes, 0, 0);
            }
    
            $recursosFaltantes = [];
            $recursosDescontados = [];
    
            // Evitar doble procesamiento
            $resCheck = pg_query_params(
                $this->conexion,
                "SELECT COUNT(*) FROM mantenimiento_recurso_utilizado WHERE id_mantenimiento = $1",
                [$idMantenimiento]
            );
            if ($resCheck && (int)pg_fetch_result($resCheck, 0, 0) > 0) {
                throw new Exception("Este mantenimiento ya fue procesado.");
            }
    
            // Verificar stock y descontar si hay
            for ($i = 0; $i < count($recursos); $i++) {
                $nombre = trim($recursos[$i]);
                $cant = (int)$cantidades[$i];
                $tipo = $tiposRecursos[$i] ?? null;
                if (!$tipo || !$nombre || $cant <= 0) {
                    continue;
                }
    
                $sqlStock = $tipo === 'repuesto'
                    ? "SELECT cantidad, id FROM repuesto WHERE TRIM(LOWER(nrepuesto)) = LOWER($1)"
                    : "SELECT cantidad, id FROM consumible WHERE TRIM(LOWER(nconsumible)) = LOWER($1)";
                $resStock = pg_query_params($this->conexion, $sqlStock, [$nombre]);
                $stockRow = ($resStock && pg_num_rows($resStock) > 0) ? pg_fetch_assoc($resStock) : null;
    
                if ($stockRow && (int)$stockRow['cantidad'] >= $cant) {
                    // Descontar stock
                    $sqlUpdateStock = $tipo === 'repuesto'
                        ? "UPDATE repuesto SET cantidad = cantidad - $1 WHERE id = $2"
                        : "UPDATE consumible SET cantidad = cantidad - $1 WHERE id = $2";
                    $updateRes = pg_query_params($this->conexion, $sqlUpdateStock, [$cant, $stockRow['id']]);
                    if (!$updateRes) {
                        throw new Exception("Error al descontar stock para recurso: $nombre");
                    }
    
                    // Insertar uso
                    $sqlInsertUso = "INSERT INTO mantenimiento_recurso_utilizado
                        (id_mantenimiento, recurso, tipo_recurso, cantidad_utilizada, fecha_uso, id_repuesto_utilizado, id_consumible_utilizado)
                        VALUES ($1, $2, $3, $4, NOW(), $5, $6)";
                    $insertRes = pg_query_params($this->conexion, $sqlInsertUso, [
                        $idMantenimiento,
                        $nombre,
                        $tipo,
                        $cant,
                        $tipo === 'repuesto' ? $stockRow['id'] : null,
                        $tipo === 'consumible' ? $stockRow['id'] : null
                    ]);
                    if (!$insertRes) {
                        throw new Exception("Error al registrar uso de recurso: $nombre");
                    }
    
                    $recursosDescontados[] = ['tipo' => $tipo, 'nombre' => $nombre, 'cant' => $cant];
                } else {
                    $recursosFaltantes[] = ['tipo' => $tipo, 'nombre' => $nombre, 'cant' => $cant];
                }
            }
    
            // Si faltan recursos → generar solicitud y salir
            if (!empty($recursosFaltantes)) {
                pg_query($this->conexion, "ROLLBACK");
                return $this->guardarSolicitudRecursos(
                    $idMantenimiento,
                    "Solicitud automática generada por falta de stock.",
                    '',
                    '',
                    $usuarioProcesaId,
                    array_column($recursosFaltantes, 'nombre'),
                    array_column($recursosFaltantes, 'cant'),
                    array_column($recursosFaltantes, 'tipo')
                );
            }
    
            // Procesar tareas preventivas
            if ($tipoMantNombre === 'Preventivo' && !empty($tareas) && is_array($tareas)) {
                foreach ($tareas as $t) {
                    $fechaFormateada = isset($t['fecha']) ? (new DateTime($t['fecha']))->format('Y-m-d H:i:s') : date('Y-m-d H:i:s');
                    $realizada = (!empty($t['realizada']) && ($t['realizada'] === true || $t['realizada'] === 'true' || $t['realizada'] === 1)) ? 'true' : 'false';
    
                    $sqlCheckTarea = "SELECT COUNT(*) FROM tareas_realizadas WHERE mantenimiento_id = $1 AND tarea_id = $2";
                    $resCheckTarea = pg_query_params($this->conexion, $sqlCheckTarea, [$idMantenimiento, $t['tarea_id']]);
                    $yaExiste = ((int)pg_fetch_result($resCheckTarea, 0, 0) > 0);
    
                    if (!$yaExiste) {
                        $sqlTarea = "INSERT INTO tareas_realizadas (mantenimiento_id, tarea_id, realizada, fecha) VALUES ($1, $2, $3, $4)";
                        $insertTarea = pg_query_params($this->conexion, $sqlTarea, [$idMantenimiento, $t['tarea_id'], $realizada, $fechaFormateada]);
                        if (!$insertTarea) throw new Exception("Error al guardar tarea realizada.");
                    } else {
                        $sqlUpdateTarea = "UPDATE tareas_realizadas SET realizada = $1, fecha = $2 WHERE mantenimiento_id = $3 AND tarea_id = $4";
                        $updateTarea = pg_query_params($this->conexion, $sqlUpdateTarea, [$realizada, $fechaFormateada, $idMantenimiento, $t['tarea_id']]);
                        if (!$updateTarea) throw new Exception("Error al actualizar tarea realizada.");
                    }
                }
            }
    
            // Actualizar estado del mantenimiento a procesado
            $updateMant = pg_query_params(
                $this->conexion,
                "UPDATE mantenimiento SET estatus_mant = 'procesado', procesado_por_id = $2, fecha_procesado = NOW(), observaciones = $3 WHERE id = $1",
                [$idMantenimiento, $usuarioProcesaId, $observaciones]
            );
            if (!$updateMant) {
                throw new Exception("Error al actualizar mantenimiento.");
            }
    
            // --- NUEVO: si es correctivo, actualizar estatus del equipo a activo ---
            if ($tipoMantenimientoId === 2) {
                $resUpdateEquipo = pg_query_params($this->conexion, "UPDATE equipo SET id_estatus = 1 WHERE id = $1", [$idEquipo]);
                if (!$resUpdateEquipo) {
                    throw new Exception("Error al actualizar estatus del equipo a activo tras procesar mantenimiento correctivo.");
                }
                error_log("INFO: Equipo ID $idEquipo actualizado a ACTIVO tras procesar mantenimiento correctivo.");
            }
    
            pg_query($this->conexion, "COMMIT");
            return [
                'success' => true,
                'message' => 'Mantenimiento procesado con éxito.',
                'recursosDescontados' => $recursosDescontados
            ];
    
        } catch (Exception $e) {
            pg_query($this->conexion, "ROLLBACK");
            error_log("Error en procesarMantenimiento: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    
    public function guardarSolicitudRecursos($idMantenimiento, $observaciones, $prioridad, $fechaLimite, $solicitadoPor, $recursos, $cantidades, $tiposRecursos) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        error_log("==== Iniciando guardarSolicitudRecursos ====");
        error_log("Mantenimiento ID: $idMantenimiento | Solicitado por ID: $solicitadoPor");
    
        pg_query($this->conexion, "BEGIN");
    
        try {
            if (empty($recursos) || empty($cantidades) || count($recursos) !== count($cantidades) || count($recursos) !== count($tiposRecursos)) {
                throw new Exception("Datos incompletos o inconsistentes para solicitud.");
            }
    
            // Insertar solicitud
            $sql = "INSERT INTO solicitudes_compra 
                    (id_mantenimiento, observaciones_solicitud, prioridad, fecha_limite_requerida, solicitado_por)
                    VALUES ($1, $2, $3, $4, $5) RETURNING id";
            $fechaLimiteDB = !empty($fechaLimite) ? $fechaLimite : null;
            $res = pg_query_params($this->conexion, $sql, [$idMantenimiento, $observaciones, $prioridad, $fechaLimiteDB, $solicitadoPor]);
            if (!$res) {
                throw new Exception('Error al insertar solicitud: ' . pg_last_error($this->conexion));
            }
            $row = pg_fetch_assoc($res);
            $idSolicitud = $row['id'];
    
            // Insertar detalles de solicitud
            $sqlDetalle = "INSERT INTO solicitudes_compra_detalle 
                            (id_solicitud, tipo_recurso, nombre_recurso, cantidad, id_repuesto, id_consumible) 
                            VALUES ($1, $2, $3, $4, $5, $6)";
    
            for ($i = 0; $i < count($recursos); $i++) {
                $tipo = $tiposRecursos[$i];
                $recurso = $recursos[$i];
                $cantidad = $cantidades[$i];
    
                $idRepuesto = null;
                $idConsumible = null;
    
                // Buscar ID según tipo
                if ($tipo === 'repuesto') {
                    $sqlRepuesto = "SELECT id FROM repuesto WHERE nrepuesto = $1 LIMIT 1";
                    $resRepuesto = pg_query_params($this->conexion, $sqlRepuesto, [$recurso]);
                    if ($resRepuesto && pg_num_rows($resRepuesto) > 0) {
                        $idRepuesto = pg_fetch_result($resRepuesto, 0, 'id');
                    }
                } elseif ($tipo === 'consumible') {
                    $sqlConsumible = "SELECT id FROM consumible WHERE nconsumible = $1 LIMIT 1";
                    $resConsumible = pg_query_params($this->conexion, $sqlConsumible, [$recurso]);
                    if ($resConsumible && pg_num_rows($resConsumible) > 0) {
                        $idConsumible = pg_fetch_result($resConsumible, 0, 'id');
                    }
                }
    
                $resDetalle = pg_query_params($this->conexion, $sqlDetalle, [
                    $idSolicitud,
                    $tipo,
                    $recurso,
                    $cantidad,
                    $idRepuesto,
                    $idConsumible
                ]);
    
                if (!$resDetalle) {
                    error_log("❌ Error insert detalle: " . pg_last_error($this->conexion));
                } else {
                    error_log("📝 Solicitado: $recurso | Cantidad: $cantidad | Tipo: $tipo | IDRepuesto: $idRepuesto | IDConsumible: $idConsumible");
                }
            }
    
            // Actualizar mantenimiento
            $usuarioProcesaId = $_SESSION['usuario_id'] ?? null;
            if (!$usuarioProcesaId) {
                throw new Exception("Usuario no autenticado para procesar mantenimiento.");
            }
            pg_query_params(
                $this->conexion,
                "UPDATE mantenimiento SET estatus_mant = 'en espera', procesado_por_id = $2, fecha_procesado = NOW() WHERE id = $1",
                [$idMantenimiento, $usuarioProcesaId]
            );
    
            // Generar PDF
            $pdf = new TCPDF();
            $pdf->AddPage();
            $pdf->SetFont('helvetica', '', 12);
            $html = "<h1>Solicitud de Recursos</h1>
                     <p><strong>ID Solicitud:</strong> $idSolicitud</p>
                     <p><strong>ID Mantenimiento:</strong> $idMantenimiento</p>
                     <p><strong>Prioridad:</strong> $prioridad</p>
                     <p><strong>Fecha Límite:</strong> $fechaLimite</p>
                     <p><strong>Observaciones:</strong><br>" . nl2br(htmlspecialchars($observaciones)) . "</p>
                     <h3>Recursos Solicitados:</h3>
                     <table border=\"1\" cellpadding=\"5\">
                     <tr><th>Tipo</th><th>Recurso</th><th>Cantidad</th></tr>";
    
            for ($i = 0; $i < count($recursos); $i++) {
                $html .= "<tr><td>" . htmlspecialchars($tiposRecursos[$i]) . "</td><td>" . htmlspecialchars($recursos[$i]) . "</td><td>" . htmlspecialchars($cantidades[$i]) . "</td></tr>";
            }
            $html .= "</table>";
            $pdf->writeHTML($html, true, false, true, false, '');
    
            $carpeta = realpath(__DIR__ . '/../solicitudes_pdf/');
            if (!file_exists($carpeta)) {
                mkdir($carpeta, 0777, true);
            }
            $fileName = $carpeta . DIRECTORY_SEPARATOR . 'solicitud_' . $idSolicitud . '_' . time() . '.pdf';
            $pdf->Output($fileName, 'F');
    
            // Obtener nombre usuario que solicitó
            $sql_usuario = "SELECT p.nombre_usuario FROM persona p WHERE p.id = $1";
            $query_usuario = pg_query_params($this->conexion, $sql_usuario, [$solicitadoPor]);
            $usuario_info = pg_fetch_assoc($query_usuario);
            $nombreUsuario = $usuario_info['nombre_usuario'] ?? 'Desconocido';
    
            pg_query($this->conexion, "COMMIT");
            error_log("✅ Solicitud generada. Estado del mantenimiento: 'en espera'");
    
            return [
                'success' => true,
                'message' => 'Solicitud generada correctamente.',
                'data' => [
                    'id_solicitud' => $idSolicitud,
                    'pdf_path' => $fileName,
                    'solicitado_por_nombre' => $nombreUsuario
                ]
            ];
    
        } catch (Exception $e) {
            pg_query($this->conexion, "ROLLBACK");
            error_log("❌ Error en guardarSolicitudRecursos: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al guardar la solicitud: ' . $e->getMessage()];
        }
    }
    
    

    function actualizarMantenimientoProcesado($id, $obs) {
        if (!$id) {
            return ['success' => false, 'message' => 'ID no proporcionado'];
        }
        $sql = "UPDATE mantenimiento 
                SET estatus_mant = 'procesado', 
                    observaciones = $1, 
                    fecha_procesado = NOW() 
                WHERE id = $2";
        $res = pg_query_params($controller->conexion, $sql, [$obs, $id]);
        if (!$res) {
            return ['success' => false, 'message' => 'Error actualizando mantenimiento'];
        }
        return ['success' => true, 'message' => 'Mantenimiento procesado correctamente'];
    }

    public function verificarYActualizarSolicitudes() {
        $response = [
            'success' => false,
            'message' => '',
            'data' => null
        ];
        $sql = "
            SELECT sc.id AS id_solicitud, d.id AS id_detalle, d.nombre_recurso, d.tipo_recurso, d.cantidad, d.satisfecho
            FROM solicitudes_compra sc
            JOIN solicitudes_compra_detalle d ON d.id_solicitud = sc.id
            WHERE d.satisfecho = false
        ";
        $res = pg_query($this->conexion, $sql);
        if (!$res) {
            $response['message'] = 'Error en la consulta: ' . pg_last_error($this->conexion);
            return $response;
        }
        while ($row = pg_fetch_assoc($res)) {
            $nombre = trim($row['nombre_recurso']);
            $tipo = $row['tipo_recurso'];
            $cantidad = (int) $row['cantidad'];
            $id_detalle = (int) $row['id_detalle'];
            if ($tipo === 'repuesto') {
                $stockSql = "SELECT cantidad FROM repuesto WHERE TRIM(LOWER(nrepuesto)) = LOWER($1)";
            } elseif ($tipo === 'consumible') {
                $stockSql = "SELECT cantidad FROM consumible WHERE TRIM(LOWER(nconsumible)) = LOWER($1)";
            } else {
                continue;
            }
            $stockRes = pg_query_params($this->conexion, $stockSql, [$nombre]);
            if ($stockRes && $stockRow = pg_fetch_assoc($stockRes)) {
                $stock = (int)$stockRow['cantidad'];
                if ($stock >= $cantidad) {
                    pg_query_params($this->conexion, "UPDATE solicitudes_compra_detalle SET satisfecho = true WHERE id = $1", [$id_detalle]);
                }
            }
        }
        $sqlActualizar = "
            UPDATE solicitudes_compra
            SET estatus_solicitud = 'completada'
            WHERE id IN (
                SELECT d.id_solicitud
                FROM solicitudes_compra_detalle d
                GROUP BY d.id_solicitud
                HAVING bool_and(d.satisfecho)
            )
        ";
        pg_query($this->conexion, $sqlActualizar);
        $response['success'] = true;
        $response['message'] = 'Solicitudes verificadas y actualizadas correctamente.';
        $response['data'] = null;
        return $response;
    }
}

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
    // ... (otros cases igual) ...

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

        case 'procesarMantenimiento':
            // Leer el cuerpo de la petición (puede venir como JSON o como formulario)
            $rawInput = file_get_contents('php://input');
            $input = json_decode($rawInput, true);

            // Si no es JSON válido, usar $_POST
            if (json_last_error() !== JSON_ERROR_NONE || !$input) {
                $input = $_POST;
            }

            // Obtener los datos necesarios
            $idMantenimiento = $input['idMantenimiento'] ?? null;
            $observaciones   = $input['observaciones'] ?? '';
            $recursos        = $input['recursos'] ?? [];
            $cantidades      = $input['cantidades'] ?? [];
            $tiposRecursos   = $input['tipos'] ?? []; // 'tipos' en el frontend

            // Ajuste para tareas: puede venir como string JSON o como array
            $tareas = $input['tareas'] ?? [];
            if (is_string($tareas)) {
                $tareasDecoded = json_decode($tareas, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $tareas = $tareasDecoded;
                }
            }

            error_log("DEBUG: ID recibido en backend -> " . var_export($idMantenimiento, true));
            error_log("DEBUG: Tareas recibidas en backend -> " . print_r($tareas, true));

            if (!$idMantenimiento) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID de mantenimiento no proporcionado para procesar.'
                ]);
                exit;
            }
            $resultado = $controller->procesarMantenimiento(
                $idMantenimiento,
                $observaciones,
                $recursos,
                $cantidades,
                $tiposRecursos,
                $tareas // Ahora siempre se pasa como array decodificado
            );

            echo json_encode($resultado);
            exit;
        break;
        case 'verificarReposicionesStock':
            // Limpiar cualquier salida previa para evitar errores de formato JSON
            while (ob_get_level()) { @ob_end_clean(); }
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            // Desactivar la visualización de errores para evitar HTML en la respuesta JSON
            ini_set('display_errors', 0);
            error_reporting(0);

            try {
                if (!$controller->conexion) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'No hay conexión a la base de datos.',
                        'mantenimientosListos' => [],
                        'pendientes' => [],
                        'errores_stock' => [],
                        'errores_insert' => []
                    ]);
                    exit;
                }

                $sql = "SELECT id FROM mantenimiento WHERE estatus_mant NOT IN ('procesado','cancelado')";
                $res = pg_query($controller->conexion, $sql);

                $mantenimientosListos = [];
                $mantenimientosPendientes = [];
                $erroresStockGlobal = [];
                $erroresInsertGlobal = [];

                if ($res && pg_num_rows($res) > 0) {
                    while ($row = pg_fetch_assoc($res)) {
                        $id_mantenimiento = $row['id'];
                        // error_log("[DEBUG] Procesando mantenimiento ID: $id_mantenimiento");

                        // Obtener solicitudes de compra
                        $sqlSolicitudes = "SELECT id FROM solicitudes_compra WHERE id_mantenimiento=$1 ORDER BY id DESC";
                        $resSolicitudes = pg_query_params($controller->conexion, $sqlSolicitudes, [$id_mantenimiento]);

                        if (!$resSolicitudes || pg_num_rows($resSolicitudes) === 0) {
                            $mantenimientosPendientes[] = [
                                'id_mantenimiento' => $id_mantenimiento,
                                'mensaje' => "No existe solicitud de compra para el mantenimiento #$id_mantenimiento.",
                                'procesar' => false,
                                'tipo_pendiente' => 'sin_solicitud'
                            ];
                            continue;
                        }

                        $ultimaSolicitud = pg_fetch_assoc($resSolicitudes);
                        $idUltimaSolicitud = $ultimaSolicitud['id'];

                        // Obtener recursos de la última solicitud
                        $sqlRecursos = "SELECT tipo_recurso, nombre_recurso, cantidad, id_repuesto, id_consumible
                                        FROM solicitudes_compra_detalle WHERE id_solicitud=$1";
                        $resRecursos = pg_query_params($controller->conexion, $sqlRecursos, [$idUltimaSolicitud]);

                        if (!$resRecursos || pg_num_rows($resRecursos) === 0) {
                            $mantenimientosPendientes[] = [
                                'id_mantenimiento' => $id_mantenimiento,
                                'mensaje' => "La solicitud #$idUltimaSolicitud no tiene recursos asociados",
                                'procesar' => false,
                                'tipo_pendiente' => 'solicitud_sin_recursos'
                            ];
                            continue;
                        }

                        $totalRecursos = pg_num_rows($resRecursos);
                        $recursosDescontados = 0;
                        $erroresStock = [];
                        $erroresInsert = [];

                        // Reiniciar el puntero del resultado para el bucle
                        pg_result_seek($resRecursos, 0);

                        while ($recurso = pg_fetch_assoc($resRecursos)) {
                            $stockDescontado = false;
                            $fechaUso = date('Y-m-d H:i:s');

                            // Descontar stock según tipo de recurso
                            if ($recurso['tipo_recurso'] === 'repuesto' && $recurso['id_repuesto']) {
                                $resUpdate = pg_query_params(
                                    $controller->conexion,
                                    "UPDATE repuesto SET cantidad = cantidad - $1 WHERE id = $2 AND cantidad >= $1",
                                    [$recurso['cantidad'], $recurso['id_repuesto']]
                                );
                                if ($resUpdate === false) {
                                    $erroresStock[] = "Error al actualizar stock de repuesto ID {$recurso['id_repuesto']}: " . pg_last_error($controller->conexion);
                                }
                                $stockDescontado = $resUpdate && pg_affected_rows($resUpdate) > 0;
                                if (!$stockDescontado) $erroresStock[] = "Stock insuficiente repuesto ID {$recurso['id_repuesto']}";
                            } elseif ($recurso['tipo_recurso'] === 'consumible' && $recurso['id_consumible']) {
                                $resUpdate = pg_query_params(
                                    $controller->conexion,
                                    "UPDATE consumible SET cantidad = cantidad - $1 WHERE id = $2 AND cantidad >= $1",
                                    [$recurso['cantidad'], $recurso['id_consumible']]
                                );
                                if ($resUpdate === false) {
                                    $erroresStock[] = "Error al actualizar stock de consumible ID {$recurso['id_consumible']}: " . pg_last_error($controller->conexion);
                                }
                                $stockDescontado = $resUpdate && pg_affected_rows($resUpdate) > 0;
                                if (!$stockDescontado) $erroresStock[] = "Stock insuficiente consumible ID {$recurso['id_consumible']}";
                            }

                            // Si se descontó, insertar en mantenimiento_recurso_utilizado
                            if ($stockDescontado) {
                                if ($recurso['tipo_recurso'] === 'repuesto') {
                                    $sqlInsert = "INSERT INTO mantenimiento_recurso_utilizado
                                                  (id_mantenimiento, tipo_recurso, cantidad_utilizada, fecha_uso, id_repuesto_utilizado, id_consumible_utilizado, recurso)
                                                  VALUES ($1, $2, $3, $4, $5, NULL, $6)";
                                    $resInsert = pg_query_params($controller->conexion, $sqlInsert, [
                                        $id_mantenimiento,
                                        $recurso['tipo_recurso'],
                                        $recurso['cantidad'],
                                        $fechaUso,
                                        $recurso['id_repuesto'],
                                        $recurso['nombre_recurso']
                                    ]);
                                } else {
                                    $sqlInsert = "INSERT INTO mantenimiento_recurso_utilizado
                                                  (id_mantenimiento, tipo_recurso, cantidad_utilizada, fecha_uso, id_repuesto_utilizado, id_consumible_utilizado, recurso)
                                                  VALUES ($1, $2, $3, $4, NULL, $5, $6)";
                                    $resInsert = pg_query_params($controller->conexion, $sqlInsert, [
                                        $id_mantenimiento,
                                        $recurso['tipo_recurso'],
                                        $recurso['cantidad'],
                                        $fechaUso,
                                        $recurso['id_consumible'],
                                        $recurso['nombre_recurso']
                                    ]);
                                }

                                if ($resInsert) {
                                    $recursosDescontados++;
                                } else {
                                    $erroresInsert[] = "Error insert recurso: " . pg_last_error($controller->conexion);
                                }

                                // Marcar como satisfecho en detalle
                                pg_query_params(
                                    $controller->conexion,
                                    "UPDATE solicitudes_compra_detalle SET satisfecho = true WHERE id_solicitud=$1 AND (id_repuesto=$2 OR id_consumible=$3)",
                                    [$idUltimaSolicitud, $recurso['id_repuesto'], $recurso['id_consumible']]
                                );
                            }
                        }

                        // Si todos los recursos se descontaron, marcar la solicitud como completada
                        if ($totalRecursos > 0 && $recursosDescontados === $totalRecursos) {
                            pg_query_params($controller->conexion, "UPDATE solicitudes_compra SET estatus_solicitud='completada' WHERE id=$1", [$idUltimaSolicitud]);
                            $mantenimientosListos[] = [
                                'id_mantenimiento' => $id_mantenimiento,
                                'mensaje' => "Todos los recursos descontados y solicitud #$idUltimaSolicitud completada",
                                'procesar' => true,
                                'id_solicitud' => $idUltimaSolicitud
                            ];
                        } else {
                            $mantenimientosPendientes[] = [
                                'id_mantenimiento' => $id_mantenimiento,
                                'mensaje' => "Recursos pendientes de descuento para solicitud #$idUltimaSolicitud",
                                'procesar' => false,
                                'tipo_pendiente' => 'recursos_faltantes'
                            ];
                        }

                        $erroresStockGlobal = array_merge($erroresStockGlobal, $erroresStock);
                        $erroresInsertGlobal = array_merge($erroresInsertGlobal, $erroresInsert);
                    }
                } else {
                    $mantenimientosPendientes[] = [
                        'id_mantenimiento' => null,
                        'mensaje' => "No hay mantenimientos pendientes",
                        'procesar' => false,
                        'tipo_pendiente' => 'sin_mantenimientos'
                    ];
                }

                // Siempre devolver un JSON válido
                echo json_encode([
                    'success' => true,
                    'mantenimientosListos' => $mantenimientosListos,
                    'pendientes' => $mantenimientosPendientes,
                    'errores_stock' => $erroresStockGlobal,
                    'errores_insert' => $erroresInsertGlobal
                ]);
                exit;

            } catch (Exception $e) {
                // Asegurarse de devolver siempre un JSON válido incluso en caso de error
                if (!headers_sent()) {
                    header('Content-Type: application/json; charset=utf-8');
                }
                echo json_encode([
                    'success' => false,
                    'message' => 'Error al verificar reposiciones de stock: ' . $e->getMessage(),
                    'mantenimientosListos' => [],
                    'pendientes' => [],
                    'errores_stock' => [],
                    'errores_insert' => []
                ]);
                exit;
            }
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
    case 'verificarYActualizarSolicitudes':
    $res = $controller->verificarYActualizarSolicitudes();
    respuesta($res['success'], $res['message'], $res['data'] ?? null);
    break;
   case 'obtenerDatosMantenimiento':
    $id = $data['id'] ?? null;
    if (!$id) {
        respuesta(false, 'ID de mantenimiento no especificado.');
        exit;
    }

    // Consulta con LEFT JOIN para traer todo de una sola vez (incluyendo recursos si existen)
    $sql = "SELECT 
                m.id AS id_mantenimiento,
                e.nequipo AS equipo,
                t.ntipo AS tipo_equipo,  -- Tipo del equipo (Mecánico, Eléctrico, etc.)
                to_char(m.fecha, 'YYYY-MM-DD') AS fecha,
                tm.ntmantenimiento AS tipo,
                scd.tipo_recurso AS tipo_recurso,
                scd.nombre_recurso AS nombre_recurso,
                scd.cantidad
            FROM mantenimiento m
            INNER JOIN equipo e ON m.id_equipo = e.id
            LEFT JOIN tipo t ON e.id_tipo = t.id_tipo  -- Join con tabla tipo
            INNER JOIN tipo_mantenimiento tm ON m.id_tipo_mantenimiento = tm.id
            LEFT JOIN solicitudes_compra sc ON sc.id_mantenimiento = m.id
            LEFT JOIN solicitudes_compra_detalle scd ON scd.id_solicitud = sc.id
            WHERE m.id = $1
            ORDER BY sc.fecha_creacion DESC";

    $res = pg_query_params($controller->conexion, $sql, [$id]);

    if (!$res || pg_num_rows($res) === 0) {
        respuesta(false, 'Mantenimiento no encontrado o sin recursos.');
        exit;
    }

    $recursos = [];
    $info = null;

    while ($row = pg_fetch_assoc($res)) {
        // Solo una vez asignamos info general
        if (!$info) {
            $info = [
                'id' => $row['id_mantenimiento'],
                'equipo' => $row['equipo'],
                'tipo_equipo' => $row['tipo_equipo'],  // Agregado aquí
                'fecha' => $row['fecha'],
                'tipo' => $row['tipo']
            ];
        }

        // Si hay recurso, lo añadimos
        if (!empty($row['tipo_recurso']) && !empty($row['nombre_recurso'])) {
            $recursos[] = [
                'tipo' => $row['tipo_recurso'],
                'nombre' => $row['nombre_recurso'],
                'cantidad' => $row['cantidad']
            ];
        }
    }

    $info['recursos'] = $recursos;

    respuesta(true, 'Datos del mantenimiento obtenidos.', $info);
    break;
    case 'procesarMantenimientos':
        $id = $data['id'] ?? ($data['mantenimiento_id'] ?? null);
        $obs = $data['observaciones'] ?? '';
        $tareas = $data['tareas'] ?? [];
    
        if (!$id) {
            respuesta(false, 'ID de mantenimiento no proporcionado para procesar.');
            break;
        }
    
        // Decodificar tareas si vienen como JSON string
        if (is_string($tareas)) {
            $tareas_decoded = json_decode($tareas, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $tareas = $tareas_decoded;
            }
        }
    
        // 1. Actualizar mantenimiento: estatus, observaciones y fecha procesado
        $sql = "UPDATE mantenimiento
                SET estatus_mant = $1,
                    observaciones = $2,
                    fecha_procesado = NOW()
                WHERE id = $3";
        $res = pg_query_params($controller->conexion, $sql, ['procesado', $obs, $id]);
    
        if (!$res) {
            respuesta(false, 'Error al actualizar el mantenimiento.');
            break;
        }
    
        // 2. Obtener tipo de mantenimiento y id_equipo
        $sqlTipo = "SELECT id_tipo_mantenimiento, id_equipo FROM mantenimiento WHERE id = $1";
        $resTipo = pg_query_params($controller->conexion, $sqlTipo, [$id]);
    
        if (!$resTipo || pg_num_rows($resTipo) === 0) {
            respuesta(false, 'No se encontró el mantenimiento.');
            break;
        }
    
        $rowMant = pg_fetch_assoc($resTipo);
        $id_tipo_mantenimiento = (int)$rowMant['id_tipo_mantenimiento'];
        $id_equipo = (int)$rowMant['id_equipo'];
    
        // Consultar el nombre del tipo de mantenimiento
        $sqlNombreTipo = "SELECT ntmantenimiento FROM tipo_mantenimiento WHERE id = $1";
        $resNombreTipo = pg_query_params($controller->conexion, $sqlNombreTipo, [$id_tipo_mantenimiento]);
        $nombreTipo = ($resNombreTipo && pg_num_rows($resNombreTipo) > 0) 
                        ? strtolower(pg_fetch_result($resNombreTipo, 0, 0)) 
                        : '';
    
        $esPreventivo = ($nombreTipo === 'preventivo');
        $esCorrectivo = ($nombreTipo === 'correctivo');
    
        // 3. Insertar tareas realizadas solo si es preventivo
        if ($esPreventivo && !empty($tareas) && is_array($tareas)) {
            foreach ($tareas as $tarea) {
                $id_tarea = $tarea['id_tarea'] ?? $tarea['tarea_id'] ?? null;
                $realizada = $tarea['realizada'] ?? true; // Por defecto true
                if (!$id_tarea) continue;
    
                $sqlIns = "INSERT INTO tareas_realizadas (mantenimiento_id, tarea_id, realizada, fecha)
                           VALUES ($1, $2, $3, NOW())";
                $resIns = pg_query_params($controller->conexion, $sqlIns, [$id, $id_tarea, $realizada]);
                if (!$resIns) {
                    respuesta(false, 'Error al insertar tareas realizadas.');
                    break 2;
                }
            }
        }
    
        // 4. Si es mantenimiento correctivo, actualizar estatus del equipo a ACTIVO
        if ($esCorrectivo) {
            $sqlUpdateEquipo = "UPDATE equipo SET id_estatus = 1 WHERE id = $1";
            $resUpdateEquipo = pg_query_params($controller->conexion, $sqlUpdateEquipo, [$id_equipo]);
            if (!$resUpdateEquipo) {
                $error_update = pg_last_error($controller->conexion);
                error_log("❌ Error al actualizar estatus del equipo a ACTIVO: " . $error_update);
            } else {
                error_log("✅ Equipo ID $id_equipo actualizado a ACTIVO tras procesar mantenimiento correctivo.");
            }
        }
    
        respuesta(true, 'Mantenimiento procesado con éxito.');
        break;
        case 'verificarYActualizarSolicitudes':
        $res = $controller->verificarYActualizarSolicitudes();
        respuesta($res['success'], $res['message'], $res['data'] ?? null);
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