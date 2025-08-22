<?php
session_start();
if (!isset($_SESSION['nombre_usuario'])) {
    header('Location: ../index.php');
    exit();
}
?>
<!DOCTYPE HTML>
<html>
<head>
   <link rel="icon" href="images/favicon.ico" type="image/x-icon">
    <title>Encendido</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no" />
    <link rel="stylesheet" href="assets/css/main.css" />
    <link rel="stylesheet" href="assets/css/style.css" />
    <style>
        .modal { display: none; position: fixed; z-index: 1; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4); overflow: auto; }
        .modal-content { background-color: #fefefe; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 800px; border-radius: 8px; }
        .form-row { display: flex; flex-wrap: wrap; gap: 20px; margin-bottom: 20px; }
        .form-column { flex: 1; min-width: 300px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background-color: #fff; }
        .form-group input:disabled { background-color: #f5f5f5; cursor: not-allowed; color: #666; border: 1px solid #ccc; }
        .form-buttons { text-align: center; margin-top: 20px; }
        .btn-registrar { padding: 8px 16px; margin: 0 5px; border-radius: 4px; cursor: pointer; }
        @media screen and (max-width: 768px) {
            .modal-content { width: 95%; margin: 10% auto; }
            .form-column { min-width: 100%; }
        }
    </style>
</head>
<body class="is-preload">
<div id="page-wrapper">
 
   <?php require 'menu.php'; ?>
    <section id="main">
        <div class="container">
            <div class="content">
                <div class="container-principal">
                    <?php if (in_array('Registrar Encendido', $permisos)): ?>
                    <button class="btn-registrar" onclick="abrirModal()">Registrar</button>
                       <?php endif; ?>
                    <!-- Modal Registro -->
                    <div id="modalRegistro" class="modal" style="display:none;">
                        <div class="modal-content">
                        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Encendido</h2>

                            <form id="formularioEncendido">
                                <div class="form-row">
                                    <div class="form-column">
                                         <div class="form-group">
                                          <label for="id_equipo">Equipo:</label>
                                            <select id="id_equipo" name="id_equipo" required>
                                                <option value="">Seleccione...</option>
                                                <?php
                                                include_once '../modelo/conexion.php';
                                                $conn = Conexion::conectar();
                                                $query = "SELECT id, nequipo FROM equipo";
                                                $result = pg_query($conn, $query);
                                                while ($row = pg_fetch_assoc($result)) {
                                                    echo "<option value='" . $row['id'] . "'>" . $row['nequipo'] . "</option>";
                                                }
                                                pg_free_result($result);
                                                ?>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <div class="form-column">
                                            <label>Fecha:</label>
                                            <input type="date" id="fecha" name="fecha" required>
                                        </div>
                                        <div class="form-group">
                                    <div class="form-column">
                                         <label>Tiempo de encendido (min):</label>
                                        <input type="number" name="tiempo_utilizado" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-buttons">
                                    <button type="submit" class="btn-registrar">Aceptar</button>
                                    <button type="button" class="btn-registrar" onclick="cerrarModal()">Cancelar</button>
                                </div>
                                </div>
                                </div>
                            </form>
                        </div>
                    </div>
                 <!-- Modal Modificar -->
<div id="modalModificar" class="modal">
    <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Modificar Encendido</h2>

        <form id="formularioModificar">
            <div class="form-row">
                <div class="form-column">
                    <div class="form-group">
                        <label for="modid">Id:</label>
                        <input type="text" id="modid" name="modid" readonly>
                    </div>
                    <div class="form-group">
                        <label for="modid_equipo">Equipo:</label>
                        <select id="modid_equipo" name="modid_equipo" required>
                            <option value="">Seleccione...</option>
                            <?php
                            include_once '../modelo/conexion.php';
                            $conn = Conexion::conectar();
                            $query = "SELECT id, nequipo FROM equipo";
                            $result = pg_query($conn, $query);
                            while ($row = pg_fetch_assoc($result)) {
                                echo "<option value='" . $row['id'] . "'>" . $row['nequipo'] . "</option>";
                            }
                            pg_free_result($result);
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="modfecha">Fecha:</label>
                        <input type="date" id="modfecha" name="modfecha" required>
                    </div>

                    <div class="form-group">
                        <label for="modtiempo_utilizado">Tiempo de encendido (min):</label>
                        <input type="number" id="modtiempo_utilizado" name="modtiempo_utilizado" required>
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
<div style="display: flex; align-items: center; justify-content: space-between;">
    <!-- Filtros -->
    <div class="filtros-tabla" style="display: flex; gap: 10px;">
        <input type="text" id="filtroNombre" placeholder="Buscar por nombre..." oninput="actualizarTabla()">
    </div>

    <!-- Botón PDF -->
    <a href="../controlador/Reporte_Encendido.php" target="_blank">
        <button type="button">
            <img src="images/pdf.png" height="40px" width="40px">
        </button>
    </a>
</div>
									
									<!-- Tabla de registros -->
                                    <table id="tablaEncendido">
                                     <thead>
                                     <tr>
                                    <th>Equipo</th>
                                    <th>Fecha</th>
                                    <th>Tiempo de Encendido (Min)</th>
                                    <th>Acciones</th>
                                    
                                   </tr>
                                     </thead>
                                     <tbody>
                   <!-- Aquí se insertarán los equipos dinámicamente -->
                                             </tbody>
                                        </table>
									</div>
									
									<script>
                                        

   const form = document.getElementById('formularioEncendido');
const formMod = document.getElementById('formularioModificar');

// Mostrar modal
function abrirModal() {
    document.getElementById('modalRegistro').style.display = 'block';
}

// Cerrar modal
function cerrarModal() {
    document.getElementById('modalRegistro').style.display = 'none';
    form.reset();
}

// Registrar encendido
form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const datos = Object.fromEntries(new FormData(form).entries());
    datos.accion = 'registrar';

    const res = await fetch('../controlador/Encendido.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(datos)
    });

    const resultado = await res.json();
    alert(resultado.message);
    if (resultado.success) {
        form.reset();
        cerrarModal();
        actualizarTabla();
    }
});

// Modificar encendido - Guardar cambios
formMod.addEventListener('submit', async (e) => {
    e.preventDefault();
    const datos = Object.fromEntries(new FormData(formMod).entries());
    datos.accion = 'modificar';

    const res = await fetch('../controlador/Encendido.php', {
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
});

// Actualizar tabla
async function actualizarTabla() {
    const res = await fetch('../controlador/Encendido.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar' })
    });

    const resultado = await res.json();

    if (!resultado.success) {
        alert('Error al cargar Encendidos');
        return;
    }

    const tbody = document.querySelector('#tablaEncendido tbody');
    tbody.innerHTML = '';

    resultado.data.forEach(encendido => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${encendido.nequipo}</td>
            <td>${encendido.fecha}</td>
            <td>${encendido.tiempo_utilizado}</td>
            <td>
            <?php if (in_array('Modificar Encendido', $permisos)): ?>
                <button onclick="modificarEncendido('${encendido.id}')">✏️</button>
                <?php endif; ?>
            </td>
        `;
        tbody.appendChild(fila);
    });
}

// Modificar encendido - Cargar datos
async function modificarEncendido(id) {
    try {
        const res = await fetch(`../controlador/Encendido.php?id=${id}`);
        const resultado = await res.json();

        if (resultado.success) {
            const encendido = resultado.data;

            // Este campo debe tener el ID del equipo, no solo el nombre
            document.getElementById("modid").value = encendido.id;
            document.getElementById("modid_equipo").value = encendido.id_equipo;
            document.getElementById("modfecha").value = encendido.fecha;
            document.getElementById("modtiempo_utilizado").value = encendido.tiempo_utilizado;

            document.getElementById('modalModificar').style.display = 'block';
        } else {
            throw new Error(resultado.message || 'Error al cargar los datos del encendido');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al cargar los datos del encendido: ' + error.message);
    }
}

// Cerrar modal de modificación
function cerrarModalModificar() {
    document.getElementById('modalModificar').style.display = 'none';
    document.getElementById('formularioModificar').reset();
}

// Cargar tabla al inicio
document.addEventListener('DOMContentLoaded', actualizarTabla);


</script>
					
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