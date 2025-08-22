<?php
session_start();
if (!isset($_SESSION['nombre_usuario'])) {
    header('Location: ../index.php');
    exit();
}
include_once '../modelo/conexion.php';
$conn = Conexion::conectar();
?>

<!DOCTYPE HTML>
<html>
<head>
    <link rel="icon" href="images/favicon.ico" type="image/x-icon">
    <title>Registrar Usuario</title>
    <meta charset="utf-8" />
    <link rel="stylesheet" href="assets/css/main.css" />
    <link rel="stylesheet" href="assets/css/style.css" />
    <style>
        body {
            background-color: #f4f4f4;
            padding: 40px 0;
        }

        .container-principal {
            background: #fff;
            padding: 30px;
            margin: auto;
            width: 90%;
            max-width: 900px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
        }

        #formularioUsuario {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        .form-column {
            flex: 1;
            min-width: 300px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            font-weight: bold;
            margin-bottom: 5px;
            display: block;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border-radius: 6px;
            border: 1px solid #ccc;
            box-sizing: border-box;
        }

        .form-buttons {
            width: 100%;
            text-align: right;
            margin-top: 20px;
        }

        .form-buttons button {
            background-color:rgb(0, 199, 83);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 1em;
            cursor: pointer;
        }

        .form-buttons button:hover {
            background-color:rgba(48, 167, 48, 0.69);
        }

        @media (max-width: 768px) {
            #formularioUsuario {
                flex-direction: column;
            }

            .form-column {
                min-width: 100%;
            }

            .form-buttons {
                text-align: center;
            }
        }
    </style>
</head>
<body class="is-preload">

    <div class="container">
        <div class="container-principal">
            <h2>Registrar Usuario</h2>
            <form id="formularioUsuario">
               <div class="form-column">
    <div class="form-group">
        <label for="cedula">Cédula:</label>
        <input type="text" id="cedula" name="cedula" placeholder="Ej: 12345678" oninput="verificarCedula()" />
        <span id="alerta-cedula" style="color: red;"></span>
    </div>
    <div class="form-group">
        <label for="apellido">Apellido:</label>
        <input type="text" id="apellido" placeholder="Ej: Pérez" required>
    </div>
    <div class="form-group">
        <label for="correo">Correo:</label>
        <input type="email" id="correo" placeholder="Ej: ejemplo@correo.com" required>
    </div>
    <div class="form-group">
        <label for="id_grado_instruccion">Grado de Instrucción:</label>
        <select id="id_grado_instruccion" required>
            <option value="">Seleccione...</option>
            <?php
            $res = pg_query($conn, "SELECT id, ngradoinst FROM grado_instruccion");
            while ($row = pg_fetch_assoc($res)) {
                echo "<option value='{$row['id']}'>{$row['ngradoinst']}</option>";
            }
            ?>
        </select>
    </div>
    <div class="form-group">
        <label for="nombre_usuario">Nombre de Usuario:</label>
        <input type="text" id="nombre_usuario" name="nombre_usuario" placeholder="Ej: usuario123" oninput="verificarNombreUsuario()" />
        <span id="alerta-usuario" style="color: red;"></span>
    </div>
</div>

<div class="form-column">
    <div class="form-group">
        <label for="nombre">Nombre:</label>
        <input type="text" id="nombre" placeholder="Ej: Juan" required>
    </div>
    <div class="form-group">
        <label for="direccion">Dirección:</label>
        <input type="text" id="direccion" placeholder="Ej: Av. Bolívar, edificio 12" required>
    </div>
    <div class="form-group">
        <label for="id_cargo">Cargo:</label>
        <select id="id_cargo" required>
            <option value="">Seleccione...</option>
            <?php
            $res = pg_query($conn, "SELECT id, ncargo FROM cargo");
            while ($row = pg_fetch_assoc($res)) {
                echo "<option value='{$row['id']}'>{$row['ncargo']}</option>";
            }
            ?>
        </select>
    </div>
    <div class="form-group">
        <label for="contrasena">Contraseña:</label>
        <input type="password" id="contrasena" placeholder="Mínimo 6 caracteres" required>
    </div>
</div>
                <div class="form-buttons">
                    <button type="submit">Guardar</button>
                    <button type="button" onclick="cerrarModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
    <script>
  async function verificarCedula() {
        const cedula = document.getElementById('cedula').value;
        const alerta = document.getElementById('alerta-cedula');

        if (cedula.trim() === '') {
            alerta.textContent = '';
            return false;
        }

        try {
            const res = await fetch('../controlador/Nusuario.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    accion: 'verificar_cedula',
                    cedula: cedula
                })
            });

            const data = await res.json();

            if (data.data.existe) {
                alerta.textContent = '⚠️ La cédula ya está registrada';
                return true;
            } else {
                alerta.textContent = '';
                return false;
            }
        } catch (error) {
            console.error('Error:', error);
            alerta.textContent = 'Error al verificar cédula';
            return false;
        }
    }

    async function verificarNombreUsuario() {
        const usuario = document.getElementById('nombre_usuario').value;
        const alerta = document.getElementById('alerta-usuario');

        if (usuario.trim() === '') {
            alerta.textContent = '';
            return false;
        }

        try {
            const res = await fetch('../controlador/Nusuario.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    accion: 'verificar_usuario',
                    nombre_usuario: usuario
                })
            });

            const data = await res.json();

            if (data.data.existe) {
                alerta.textContent = '⚠️ El nombre de usuario ya está en uso';
                return true;
            } else {
                alerta.textContent = '';
                return false;
            }
        } catch (error) {
            console.error('Error:', error);
            alerta.textContent = 'Error al verificar nombre de usuario';
            return false;
        }
    }

    document.getElementById('formularioUsuario').addEventListener('submit', async function (e) {
        e.preventDefault();

        const cedulaYaExiste = await verificarCedula();
        const usuarioYaExiste = await verificarNombreUsuario();

        if (cedulaYaExiste || usuarioYaExiste) {
            alert("No puedes continuar. Revisa los datos ingresados.");
            return;
        }

        const datos = {
            accion: 'registrar',
            nombre: document.getElementById('nombre').value,
            apellido: document.getElementById('apellido').value,
            cedula: document.getElementById('cedula').value,
            direccion: document.getElementById('direccion').value,
            correo: document.getElementById('correo').value,
            id_grado_instruccion: document.getElementById('id_grado_instruccion').value,
            id_cargo: document.getElementById('id_cargo').value,
            nombre_usuario: document.getElementById('nombre_usuario').value,
            contrasena: document.getElementById('contrasena').value,
        };

        try {
            const res = await fetch('../controlador/Nusuario.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(datos)
            });

            const resultado = await res.json();
            alert(resultado.message);

            if (resultado.success) {
                cerrarModal();
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Error al registrar usuario');
        }
    });

    function cerrarModal() {
        window.location.href = '../login.php';
    }

    </script>

    <script src="assets/js/jquery.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>
