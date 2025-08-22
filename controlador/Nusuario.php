<?php
require_once('../modelo/conexion.php');

class UsuarioController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function registrar($nombre, $apellido, $cedula, $direccion, $correo, $id_grado, $id_cargo, $usuario, $clave, $id_estatus) {
        $clave_hash = password_hash($clave, PASSWORD_DEFAULT);
        $sql = "INSERT INTO persona (nombre, apellido, cedula, direccion, correo, id_grado_instruccion, id_cargo, nombre_usuario, contrasena, id_estatus)
                VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10)";
        return pg_query_params($this->conexion, $sql, [
            $nombre, $apellido, $cedula, $direccion, $correo,
            $id_grado, $id_cargo, $usuario, $clave_hash, $id_estatus
        ]) !== false;
    }

    public function iniciarSesion($nombre_usuario, $claveIngresada) {
        $sql = "SELECT * FROM persona WHERE nombre_usuario = $1";
        $res = pg_query_params($this->conexion, $sql, [$nombre_usuario]);

        if ($usuario = pg_fetch_assoc($res)) {
            if (password_verify($claveIngresada, $usuario['contrasena'])) {
                return $usuario;
            } else {
                return false;
            }
        }
        return false;
    }

    public function cedulaExiste($cedula) {
        $sql = "SELECT 1 FROM persona WHERE cedula = $1 LIMIT 1";
        $res = pg_query_params($this->conexion, $sql, [$cedula]);
        return pg_num_rows($res) > 0;
    }

    public function usuarioExiste($nombre_usuario) {
        $sql = "SELECT 1 FROM persona WHERE nombre_usuario = $1 LIMIT 1";
        $res = pg_query_params($this->conexion, $sql, [$nombre_usuario]);
        return pg_num_rows($res) > 0;
    }
}

// --- Controlador HTTP ---
$controller = new UsuarioController();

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
    if (!$input) {
        $input = $_POST; // fallback si no es JSON
    }

    if (!isset($input['accion'])) {
        respuesta(false, 'Acción no especificada');
    }

    switch ($input['accion']) {
        case 'registrar':
            $ok = $controller->registrar(
                $input['nombre'], $input['apellido'], $input['cedula'], $input['direccion'], $input['correo'],
                $input['id_grado_instruccion'], $input['id_cargo'], $input['nombre_usuario'], $input['contrasena'], $input['id_estatus']
            );
            respuesta($ok, $ok ? 'Usuario registrado correctamente' : 'Error al registrar');
            break;

        case 'login':
            $usuario = $controller->iniciarSesion($input['nombre_usuario'], $input['contrasena']);
            if ($usuario) {
                respuesta(true, 'Login correcto', $usuario);
            } else {
                respuesta(false, 'Usuario o contraseña incorrectos');
            }
            break;

        case 'verificar_cedula':
            $existe = $controller->cedulaExiste($input['cedula']);
            respuesta(true, 'Consulta realizada', ['existe' => $existe]);
            break;

        case 'verificar_usuario':
            $existe = $controller->usuarioExiste($input['nombre_usuario']);
            respuesta(true, 'Consulta realizada', ['existe' => $existe]);
            break;

        default:
            respuesta(false, 'Acción no válida');
    }
}
