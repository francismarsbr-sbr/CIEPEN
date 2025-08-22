<?php
session_start();
include("../modelo/conexion.php");

// Forzar respuesta JSON
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Compatibilidad con AJAX: los campos pueden llamarse 'usuario' o 'username'
    $usuario = isset($_POST['usuario']) ? $_POST['usuario'] : (isset($_POST['username']) ? $_POST['username'] : '');
    $clave = isset($_POST['clave']) ? $_POST['clave'] : '';

    if (!empty($usuario) && !empty($clave)) {
        $conexion = Conexion::conectar();
        $usuario_esc = pg_escape_string($conexion, $usuario);

        $query = "SELECT id, nombre_usuario, contrasena, id_cargo FROM persona WHERE nombre_usuario = '$usuario_esc'";
        $result = pg_query($conexion, $query);

        if ($result && pg_num_rows($result) == 1) {
            $row = pg_fetch_assoc($result);

            if (password_verify($clave, $row['contrasena'])) {
                // Guardar info del usuario en sesión
                $_SESSION['usuario_id'] = $row['id'];
                $_SESSION['nombre_usuario'] = $row['nombre_usuario'];
                $_SESSION['cargo_id'] = $row['id_cargo'];

                // Obtener permisos desde la base de datos
                $id_cargo = $row['id_cargo'];
                $queryPermisos = "
                    SELECT f.nfuncion
                    FROM funcion f
                    INNER JOIN cargo_funcion cf ON f.id = cf.funcion_id
                    WHERE cf.cargo_id = $id_cargo
                ";
                $resPermisos = pg_query($conexion, $queryPermisos);
                $permisos = [];

                while ($permiso = pg_fetch_assoc($resPermisos)) {
                    $permisos[] = $permiso['nfuncion'];
                }

                $_SESSION['permisos'] = $permisos;

                // Respuesta para AJAX
                echo json_encode([
                    "success" => true,
                    "redirect" => "vista/inicio.php"
                ]);
                exit();
            } else {
                echo json_encode([
                    "success" => false,
                    "message" => "Contraseña incorrecta."
                ]);
                exit();
            }
        } else {
            echo json_encode([
                "success" => false,
                "message" => "Usuario no encontrado."
            ]);
            exit();
        }
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Debe completar todos los campos."
        ]);
        exit();
    }
} else {
    // Si no es POST, denegar acceso
    echo json_encode([
        "success" => false,
        "message" => "Método no permitido."
    ]);
    exit();
}
?>
