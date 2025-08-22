<?php
session_start();
include("../modelo/conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty($_POST['usuario']) && !empty($_POST['clave'])) {
        $conexion = Conexion::conectar();
        $usuario = pg_escape_string($conexion, $_POST['usuario']);
        $clave = $_POST['clave'];

        $query = "SELECT id, nombre_usuario, contrasena, id_cargo FROM persona WHERE nombre_usuario = '$usuario'";
        $result = pg_query($conexion, $query);

        if ($result && pg_num_rows($result) == 1) {
            $row = pg_fetch_assoc($result);

            if (password_verify($clave, $row['contrasena'])) {
                // Guardar info del usuario en sesión
                $_SESSION['usuario_id'] = $row['id'];
                $_SESSION['nombre_usuario'] = $row['nombre_usuario'];
                $_SESSION['cargo_id'] = $row['id_cargo'];

                // 🔐 Obtener permisos desde la base de datos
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

                header("Location: ../vista/inicio.php");
                exit();
            } else {
                echo "<script>alert('Contraseña incorrecta'); window.location.href='../login.php';</script>";
                exit();
            }
        } else {
            echo "<script>alert('Usuario no encontrado'); window.location.href='../login.php';</script>";
            exit();
        }
    } else {
        echo "<script>alert('Debe completar todos los campos'); window.location.href='../login.php';</script>";
        exit();
    }
}
?>
