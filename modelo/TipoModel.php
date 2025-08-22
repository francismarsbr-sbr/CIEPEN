<?php
require_once('../modelo/conexion.php');

class TipoController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

     public function registrarTipo($ntipo) {
        try {
           
            $sql = "INSERT INTO tipo (ntipo) VALUES ($1)";
            $result = pg_query_params($this->conexion, $sql, [$ntipo]);
            return $result !== false;
        } catch (Exception $m) {
            error_log("Excepción al registrar tipo: " . $n->getMessage());
            return false;
        }
    }

    public function modificarTipo($id, $ntipo) {
        $sql = "UPDATE tipo SET ntipo = $1 WHERE id_tipo = $2";
        return pg_query_params($this->conexion, $sql, [$ntipo, $id]) !== false;
    }


    public function obtenerTipos() {
        $sql = "SELECT t.id_tipo, t.ntipo
                FROM tipo t
                ORDER BY t.id_tipo ASC";
        $res = pg_query($this->conexion, $sql);
        $datos = [];
        while ($row = pg_fetch_assoc($res)) {
            $datos[] = $row;
        }
        return $datos;
    }

    public function obtenerTipoPorId($id) {
        $sql = "SELECT t.ntipo 
                FROM tipo t
                WHERE t.id_tipo = $1";
        $res = pg_query_params($this->conexion, $sql, [$id]);
        return pg_fetch_assoc($res);
    }
}

// --- Función para respuestas JSON ---
function respuesta($success, $message, $data = null) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}