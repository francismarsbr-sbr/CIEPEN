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
    <title>Usuarios</title>
    <meta charset="utf-8" />
    <link rel="stylesheet" href="assets/css/main.css" />
    <link rel="stylesheet" href="assets/css/style.css" />
    <style>
       /* Estilos para la modal */
.modal {
    display: none; /* Hidden by default */
    position: fixed; /* Stay in place */
    z-index: 1; /* Sit on top */
    left: 0;
    top: 0;
    width: 100%; /* Full width */
    height: 100%; /* Full height */
    overflow: auto; /* Enable scroll if needed */
    background-color: rgba(0,0,0,0.4); /* Black w/ opacity */
}

.modal-content {
    background-color: #fefefe;
    margin: 15% auto; /* 15% from the top and centered */
    padding: 20px;
    border: 1px solid #888;
    width: 80%; /* Could be more or less, depending on screen size */
    border-radius: 5px;
    box-shadow: 0 4px 8px 0 rgba(0,0,0,0.2);
}

/* Estilos para el encabezado de la modal */
.modal-content h2 {
    text-align: center;
    font-size: 1.8em;
    margin-bottom: 20px;
}

/* Estilos para el formulario */
#formularioUsuario {
    display: flex;
    flex-wrap: wrap; /* Permite que los elementos se envuelvan a la siguiente línea */
    gap: 10px; /* Espacio entre los elementos del formulario */
}

.form-row {
    display: flex;
    width: 100%; /* Ocupa el ancho completo del formulario */
    margin-bottom: 15px;
    gap: 10px; /* Espacio entre las columnas */
}

.form-column {
    width: calc(50% - 5px); /* Dos columnas con un pequeño espacio entre ellas */
    box-sizing: border-box; /* Asegura que el padding y el borde no aumenten el ancho */
}

.form-group {
    margin-bottom: 10px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
}

.form-group input[type="text"],
.form-group input[type="email"],
.form-group input[type="password"],
.form-group select {
    width: 100%;
    padding: 8px;
    border: 1px solid #ccc;
    border-radius: 4px;
    box-sizing: border-box;
}

/* Estilos para los botones */
.form-buttons {
    text-align: right;
    margin-top: 20px;
}

.form-buttons button {
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    margin-left: 10px;
    font-size: 1em;
}


/* Media query para pantallas más pequeñas (opcional) */
@media (max-width: 600px) {
    .form-column {
        width: 100%; /* Una columna en pantallas pequeñas */
    }
    .form-row {
        flex-direction: column; /* Apila los elementos en pantallas pequeñas */
    }
}
        @media screen and (max-width: 768px) {
            .modal-content { width: 95%; margin: 10% auto; }
            .form-column { min-width: 100%; }
        }
        
    </style>
</head>
<body class="is-preload">
<div id="page-wrapper">
    <header id="header">
        <div class="logo container">
            <div>
                <h1><a>Gestionar Usuario</a></h1>
            </div>
        </div>
    </header>
    <?php require 'menu.php'; ?>   <section id="main">
        <div class="container">
            <div class="content">
                <div class="container-principal">
                <?php if (in_array('Registrar Usuario', $permisos)): ?>
                <button onclick="abrirModal()">Registrar</button>
                <?php endif; ?>

<!-- Modal Registro -->
<div id="modalRegistro" class="modal">
  <div class="modal-content">
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Usuario</h2>

    <form id="formularioUsuario">
      <div class="form-row">
        <div class="form-column">
          <div class="form-group">
            <label for="cedula">Cédula:</label>
            <input type="text" id="cedula" name="cedula" placeholder="Ej: 12345678" oninput="verificarCedula()" required />
            <span id="alerta-cedula" style="color: red;"></span>
          </div>

          <div class="form-group">
            <label for="nombre">Nombre:</label>
            <input type="text" id="nombre" name="nombre" required>
          </div>

          <div class="form-group">
            <label for="correo">Correo:</label>
            <input type="email" id="correo" name="correo" required>
          </div>

          <div class="form-group">
            <label for="id_grado_instruccion">Grado de Instrucción:</label>
            <select id="id_grado_instruccion" name="id_grado_instruccion" required>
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
            <input type="text" id="nombre_usuario" name="nombre_usuario" placeholder="Ej: usuario123" oninput="verificarNombreUsuario()" required />
            <span id="alerta-usuario" style="color: red;"></span>
          </div>
        </div>

        <div class="form-column">
          <div class="form-group">
            <label for="apellido">Apellido:</label>
            <input type="text" id="apellido" name="apellido" required>
          </div>

          <div class="form-group">
            <label for="direccion">Dirección:</label>
            <input type="text" id="direccion" name="direccion" required>
          </div>

          <div class="form-group">
            <label for="id_cargo">Cargo:</label>
            <select id="id_cargo" name="id_cargo" required>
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
            <input type="password" id="contrasena" name="contrasena" required>
          </div>
        </div>
      </div>

      <div class="form-buttons">
        <button type="submit" class="btn-registrar">Guardar</button>
        <button type="button" class="btn-registrar" onclick="cerrarModal()">Cancelar</button>
      </div>
    </form>
  </div>
</div>
<div id="modalModificar" class="modal" style="display:none;">
    <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Modificar Usuario</h2>

        <form id="formularioModificar">
            <input type="hidden" id="modid" name="modid">
            <div class="form-row">
                <div class="form-column">
                    <div class="form-group">
                        <label for="modnombre">Nombre:</label>
                        <input type="text" id="modnombre" name="modnombre" required>
                    </div>
                    <div class="form-group">
                        <label for="modcedula">Cédula:</label>
                        <input type="text" id="modcedula" name="modcedula" required>
                    </div>
                    <div class="form-group">
                        <label for="modcorreo">Correo:</label>
                        <input type="email" id="modcorreo" name="modcorreo" required>
                    </div>
                    <div class="form-group">
                        <label for="modgrado">Grado de Instrucción:</label>
                        <select id="modgrado" name="modgrado" required>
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
                        <label for="modusuario">Usuario:</label>
                        <input type="text" id="modusuario" name="modusuario" required>
                    </div>
                </div>

                <div class="form-column">
                    <div class="form-group">
                        <label for="modapellido">Apellido:</label>
                        <input type="text" id="modapellido" name="modapellido" required>
                    </div>
                    <div class="form-group">
                        <label for="moddireccion">Dirección:</label>
                        <input type="text" id="moddireccion" name="moddireccion" required>
                    </div>
                    <div class="form-group">
                        <label for="modcargo">Cargo:</label>
                        <select id="modcargo" name="modcargo" required>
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
                        <label for="modestatus">Estatus:</label>
                        <select id="modestatus" name="modestatus" required>
                            <option value="">Seleccione...</option>
                            <?php
                            $res = pg_query($conn, "SELECT id_estatus, nestatus FROM estatus");
                            while ($row = pg_fetch_assoc($res)) {
                                echo "<option value='{$row['id_estatus']}'>{$row['nestatus']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="form-buttons">
                <button type="submit" class="btn-registrar">Guardar</button>
                <button type="button" class="btn-registrar" onclick="cerrarModalModificar()">Cancelar</button>
            </div>
        </form>
    </div>
</div>
<div id="modalVer" class="modal" style="display:none;">
    <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Ver Usuario</h2>
         <form id="formularioVer">
        <div class="form-row">
            <div class="form-column">
                <div class="form-group">
                    <label for="verid">ID:</label>
                    <input type="text" id="verid" disabled>
                </div>
                <div class="form-group">
                    <label for="vernombre">Nombre:</label>
                    <input type="text" id="vernombre" disabled>
                </div>
                <div class="form-group">
                    <label for="vercedula">Cédula:</label>
                    <input type="text" id="vercedula" disabled>
                </div>
                <div class="form-group">
                    <label for="vercorreo">Correo:</label>
                    <input type="email" id="vercorreo" disabled>
                </div>
                <div class="form-group">
                    <label for="vergrado">Grado:</label>
                    <input type="text" id="vergrado" disabled>
                </div>
            </div>

            <div class="form-column">
                <div class="form-group">
                    <label for="verapellido">Apellido:</label>
                    <input type="text" id="verapellido" disabled>
                </div>
                <div class="form-group">
                    <label for="verdireccion">Dirección:</label>
                    <input type="text" id="verdireccion" disabled>
                </div>
                <div class="form-group">
                    <label for="vercargo">Cargo:</label>
                    <input type="text" id="vercargo" disabled>
                </div>
                <div class="form-group">
                    <label for="verusuario">Usuario:</label>
                    <input type="text" id="verusuario" disabled>
                </div>
                <div class="form-group">
                    <label for="verestatus">Estatus:</label>
                    <input type="text" id="verestatus" disabled>
                </div>
            </div>
        </div>
        <div class="form-buttons">
            <button type="button" class="btn-registrar" onclick="cerrarModalVer()">Cerrar</button>
        </div>
    </div>
</div>

<div style="display: flex; align-items: center; justify-content: space-between;">
    <!-- Filtros -->
    <div class="filtros-tabla" style="display: flex; gap: 10px;">
        <input type="text" id="filtroNombre" placeholder="Buscar por nombre..." oninput="actualizarTabla()">
        <select id="filtroEstatus" onchange="actualizarTabla()">
            <option value="">Todos los estatus</option>
            <option value="activo">Activo</option>
            <option value="inactivo">Inactivo</option>
        </select>
    </div>

    <!-- Botón PDF -->
    <a href="../controlador/Reporte_Usuario.php" target="_blank">
        <button type="button">
            <img src="images/pdf.png" height="40px" width="40px">
        </button>
    </a>
</div>
<!-- Tabla -->
<table id="tablaUsuario">
    <thead>
        <tr>
        <th>Nombre</th><th>Apellido</th><th>Cédula</th>
            <th>Usuario</th><th>Cargo</th><th>Estatus</th><th>Acciones</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>

    
									
									<script>
const form = document.getElementById('formularioUsuario');
const formMod = document.getElementById('formularioModificar');
const formLogin = document.getElementById('formularioLogin');

function abrirModal() {
    document.getElementById('modalRegistro').style.display = 'block';
}

function cerrarModal() {
    document.getElementById('modalRegistro').style.display = 'none';
    form.reset();
}

function cerrarModalModificar() {
    document.getElementById('modalModificar').style.display = 'none';
    formMod.reset();
}

function cerrarModalVer() {
    document.getElementById('modalVer').style.display = 'none';
}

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

document.addEventListener('DOMContentLoaded', () => {
    actualizarTabla();

    // Asignar eventos input
    document.getElementById('cedula').addEventListener('input', verificarCedula);
    document.getElementById('nombre_usuario').addEventListener('input', verificarNombreUsuario);

    // Formulario de registro
    form.addEventListener('submit', async function(e) {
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
            id_estatus: document.getElementById('id_estatus').value
        };

        try {
            const res = await fetch('../controlador/Usuario.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(datos)
            });

            const resultado = await res.json();
            alert(resultado.message);
            if (resultado.success) {
                cerrarModal();
                actualizarTabla();
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Error al registrar usuario');
        }
    });

    // Formulario de modificación
    formMod.addEventListener('submit', async function(e) {
        e.preventDefault();

        const datos = {
            accion: 'modificar',
            modid: document.getElementById('modid').value,
            modnombre: document.getElementById('modnombre').value,
            modapellido: document.getElementById('modapellido').value,
            modcedula: document.getElementById('modcedula').value,
            moddireccion: document.getElementById('moddireccion').value,
            modcorreo: document.getElementById('modcorreo').value,
            modgrado: document.getElementById('modgrado').value,
            modcargo: document.getElementById('modcargo').value,
            modusuario: document.getElementById('modusuario').value,
            modestatus: document.getElementById('modestatus').value
        };

        try {
            const res = await fetch('../controlador/Usuario.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(datos)
            });

            const resultado = await res.json();
            alert(resultado.message);
            if (resultado.success) {
                cerrarModalModificar();
                actualizarTabla();
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Error al modificar usuario');
        }
    });

    // Formulario de login
    formLogin.addEventListener('submit', async function(e) {
        e.preventDefault();

        const datos = {
            accion: 'login',
            nombre_usuario: document.getElementById('loginUsuario').value,
            contrasena: document.getElementById('loginContrasena').value
        };

        try {
            const res = await fetch('../controlador/Usuario.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(datos)
            });

            const resultado = await res.json();
            alert(resultado.message);
            if (resultado.success) {
                window.location.href = "pagina_principal.php";
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Error al intentar iniciar sesión');
        }
    });
});

// Función para actualizar la tabla de usuarios
async function actualizarTabla() {
    try {
        const res = await fetch('../controlador/Usuario.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ accion: 'listar' })
        });

        const resultado = await res.json();
        const tbody = document.querySelector('#tablaUsuario tbody');
        tbody.innerHTML = '';

        if (resultado.success) {
            resultado.data.forEach(u => {
                const fila = document.createElement('tr');
                fila.innerHTML = `
                    <td>${u.nombre}</td>
                    <td>${u.apellido}</td>
                    <td>${u.cedula}</td>
                    <td>${u.nombre_usuario}</td>
                    <td>${u.cargo}</td>
                    <td>${u.estatus}</td>
                    <td>
                        <button onclick="verUsuario('${u.id}')">👁</button>
                        <button onclick="modificarUsuario('${u.id}')">✏️</button>
                        <button onclick="cambiarEstatus('${u.id}', '${u.estatus}')">
                            ${u.estatus.toLowerCase() === 'activo' ? '⛔' : '✅'}
                        </button>
                    </td>
                `;
                tbody.appendChild(fila);
            });
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al actualizar la tabla');
    }
}

async function verUsuario(id) {
    const res = await fetch(`../controlador/Usuario.php?id=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const u = resultado.data;
        document.getElementById('verid').value = u.id;
        document.getElementById('vernombre').value = u.nombre;
        document.getElementById('verapellido').value = u.apellido;
        document.getElementById('vercedula').value = u.cedula;
        document.getElementById('verdireccion').value = u.direccion;
        document.getElementById('vercorreo').value = u.correo;
        document.getElementById('vergrado').value = u.grado;
        document.getElementById('vercargo').value = u.cargo;
        document.getElementById('verusuario').value = u.nombre_usuario;
        document.getElementById('verestatus').value = u.estatus;
        document.getElementById('modalVer').style.display = 'block';
    }
}

async function modificarUsuario(id) {
    const res = await fetch(`../controlador/Usuario.php?id=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const u = resultado.data;
        document.getElementById('modid').value = u.id;
        document.getElementById('modnombre').value = u.nombre;
        document.getElementById('modapellido').value = u.apellido;
        document.getElementById('modcedula').value = u.cedula;
        document.getElementById('moddireccion').value = u.direccion;
        document.getElementById('modcorreo').value = u.correo;
        document.getElementById('modgrado').value = u.id_grado_instruccion;
        document.getElementById('modcargo').value = u.id_cargo;
        document.getElementById('modusuario').value = u.nombre_usuario;
        document.getElementById('modestatus').value = u.id_estatus;
        document.getElementById('modalModificar').style.display = 'block';
    }
}

async function cambiarEstatus(id, estatusActual) {
    const nuevo = estatusActual.toLowerCase() === 'activo' ? '2' : '1';

    if (!confirm(`¿Deseas ${nuevo === '2' ? 'inactivar' : 'activar'} este usuario?`)) return;

    const res = await fetch('../controlador/Usuario.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            accion: 'cambiarEstatus',
            id: id,
            nuevoEstatus: nuevo
        })
    });

    const resultado = await res.json();
    alert(resultado.message);
    if (resultado.success) actualizarTabla();
}


    </script>
												</div>
		<!-- Scripts -->
			<script src="assets/js/jquery.min.js"></script>
			<script src="assets/js/jquery.dropotron.min.js"></script>
			<script src="assets/js/jquery.scrolly.min.js"></script>
			<script src="assets/js/browser.min.js"></script>
			<script src="assets/js/breakpoints.min.js"></script>
			<script src="assets/js/util.js"></script>
			<script src="assets/js/main.js"></script>

	</body>
</html>