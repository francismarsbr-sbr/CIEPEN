<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once('../modelo/conexion.php');

class MarcasController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar(); // Debe retornar una conexión pg_connect
    }

    function registrarAuditoria($usuario_id, $accion, $modulo, $ip, $datos_anteriores = null, $datos_nuevos = null) {
    $conn = Conexion::conectar();
    $query = "INSERT INTO auditoria (usuario_id, accion, modulo, ip_usuario, datos_anteriores, datos_nuevos)
              VALUES ($1, $2, $3, $4, $5, $6)";
    pg_query_params($conn, $query, [
        $usuario_id,
        $accion,
        $modulo,
        $ip,
        json_encode($datos_anteriores),
        json_encode($datos_nuevos)
    ]);
}

}