<?php
require_once('../modelo/conexion.php');

class UsuarioController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function registrar($nombre, $apellido, $cedula, $direccion, $correo, $id_grado, $id_cargo, $usuario, $clave) {
        $clave_hash = password_hash($clave, PASSWORD_DEFAULT);
        $id_estatus = 1; // Estatus activo por defecto
        $sql = "INSERT INTO persona (nombre, apellido, cedula, direccion, correo, id_grado_instruccion, id_cargo, nombre_usuario, contrasena, id_estatus)
                VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10)";
        return pg_query_params($this->conexion, $sql, [
            $nombre, $apellido, $cedula, $direccion, $correo, 
            $id_grado, $id_cargo, $usuario, $clave_hash, $id_estatus
        ]) !== false;
    }

    public function modificar($id, $nombre, $apellido, $cedula, $direccion, $correo, $id_grado, $id_cargo, $usuario, $id_estatus) {
        $sql = "UPDATE persona SET nombre=$1, apellido=$2, cedula=$3, direccion=$4, correo=$5,
                id_grado_instruccion=$6, id_cargo=$7, nombre_usuario=$8, id_estatus=$9 WHERE id=$10";
        return pg_query_params($this->conexion, $sql, [
            $nombre, $apellido, $cedula, $direccion, $correo,
            $id_grado, $id_cargo, $usuario, $id_estatus, $id
        ]) !== false;
    }

    public function cambiarEstatus($id, $nuevoEstatus) {
        $sql = "UPDATE persona SET id_estatus = $1 WHERE id = $2";
        return pg_query_params($this->conexion, $sql, [$nuevoEstatus, $id]) !== false;
    }

    public function obtenerTodos() {
        $sql = "SELECT p.id, p.nombre, p.apellido, p.cedula, p.direccion, p.correo, 
                       g.ngradoinst AS grado, c.ncargo AS cargo, p.nombre_usuario, 
                       e.nestatus AS estatus, p.id_estatus, p.id_grado_instruccion, p.id_cargo
                FROM persona p
                LEFT JOIN grado_instruccion g ON p.id_grado_instruccion = g.id
                LEFT JOIN cargo c ON p.id_cargo = c.id
                LEFT JOIN estatus e ON p.id_estatus = e.id_estatus
                ORDER BY p.id ASC";
        $res = pg_query($this->conexion, $sql);
        $datos = [];
        while ($row = pg_fetch_assoc($res)) {
            $datos[] = $row;
        }
        return $datos;
    }
 public function obtenerTecnicos() {
    $sql = "
        SELECT p.id, p.nombre_usuario
        FROM persona p
        INNER JOIN cargo c ON p.id_cargo = c.id
        WHERE c.ncargo = 'Técnico'
    ";

    $res = pg_query($this->conexion, $sql);
    $datos = [];

    while ($row = pg_fetch_assoc($res)) {
        $datos[] = $row;
    }

    return $datos;
}


    public function obtenerPorId($id) {
        $sql = "SELECT p.*, g.ngradoinst AS grado, c.ncargo AS cargo, e.nestatus AS estatus
                FROM persona p
                LEFT JOIN grado_instruccion g ON p.id_grado_instruccion = g.id
                LEFT JOIN cargo c ON p.id_cargo = c.id
                LEFT JOIN estatus e ON p.id_estatus = e.id_estatus
                WHERE p.id = $1";
        $res = pg_query_params($this->conexion, $sql, [$id]);
        return pg_fetch_assoc($res);
    }

    public function iniciarSesion($nombre_usuario, $claveIngresada) {
        $sql = "SELECT * FROM persona WHERE nombre_usuario = $1";
        $res = pg_query_params($this->conexion, $sql, [$nombre_usuario]);
        
        if ($usuario = pg_fetch_assoc($res)) {
            if (password_verify($claveIngresada, $usuario['contrasena'])) {
                return $usuario; // Login correcto
            } else {
                return false; // Contraseña incorrecta
            }
        }
        return false; // Usuario no encontrado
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

    if (!isset($input['accion'])) respuesta(false, 'Acción no especificada');

    switch ($input['accion']) {
        case 'registrar':
            // Validar campos obligatorios
            $camposRequeridos = ['nombre', 'apellido', 'cedula', 'direccion', 'correo', 'id_grado_instruccion', 'id_cargo', 'nombre_usuario', 'contrasena'];
            foreach ($camposRequeridos as $campo) {
                if (!isset($input[$campo]) || trim($input[$campo]) === '') {
                    respuesta(false, "Campo requerido faltante: $campo");
                }
            }

            $ok = $controller->registrar(
                $input['nombre'], $input['apellido'], $input['cedula'], $input['direccion'], $input['correo'],
                $input['id_grado_instruccion'], $input['id_cargo'], $input['nombre_usuario'], $input['contrasena']
            );
            respuesta($ok, $ok ? 'Usuario registrado correctamente' : 'Error al registrar');
            break;

       case 'modificar':
        $ok = $controller->modificar(
            $input['modid'], $input['modnombre'], $input['modapellido'], $input['modcedula'],
            $input['moddireccion'], $input['modcorreo'], $input['modgrado'],
            $input['modcargo'], $input['modusuario'], $input['modestatus']
        );
        respuesta($ok, $ok ? 'Usuario modificado correctamente' : 'Error al modificar');
        break;

    case 'cambiarEstatus':
        $ok = $controller->cambiarEstatus($input['id'], $input['nuevoEstatus']);
        respuesta($ok, $ok ? 'Estatus actualizado' : 'Error al cambiar estatus');
        break;

    case 'listar':
        $usuarios = $controller->obtenerTodos();
        respuesta(true, 'Lista de usuarios', $usuarios);
        break;

    case 'verPorId':
        $usuario = $controller->obtenerPorId($input['id']);
        respuesta(!!$usuario, $usuario ? 'Usuario encontrado' : 'No encontrado', $usuario);
        break;

    case 'verificar_cedula':
        $existe = $controller->cedulaExiste($input['cedula']);
        respuesta(true, 'Consulta realizada', ['existe' => $existe]);
        break;

    case 'verificar_usuario':
        $existe = $controller->usuarioExiste($input['nombre_usuario']);
        respuesta(true, 'Consulta realizada', ['existe' => $existe]);
        break;
        case 'listar_tecnicos':
    $tecnicos = $controller->obtenerTecnicos(); // Este método debe hacer un SELECT
    respuesta(true, 'Técnicos encontrados', $tecnicos);
    break;


    case 'login':
        $usuario = $controller->iniciarSesion($input['nombre_usuario'], $input['contrasena']);
        if ($usuario) {
            respuesta(true, 'Login correcto', $usuario);
        } else {
            respuesta(false, 'Usuario o contraseña incorrectos');
        }
        break;

    default:
        respuesta(false, 'Acción no válida');
        break;
}

// Manejo por GET (fuera del switch)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $usuario = $controller->obtenerPorId($_GET['id']);
    respuesta(!!$usuario, $usuario ? 'Usuario encontrado' : 'No encontrado', $usuario);
}
}