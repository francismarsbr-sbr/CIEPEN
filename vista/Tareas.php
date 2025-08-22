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
    <title>Tares</title>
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
    <header id="header">
        <div class="logo container">
            <div>
                <h1><a>Gestionar Tareas</a></h1>
            </div>
        </div>
    </header>
   <?php require 'menu.php'; ?>
        <div class="container">
            <div class="content">
                <div class="container-principal">
                    <?php if (in_array('Registrar Repuesto', $permisos)): ?>
                    <button class="btn-registrar" onclick="abrirModal()">Registrar</button>
                    <?php endif; ?>
                   <!-- Modal Registro de Tareas -->
<div id="modalRegistro" class="modal" style="display:none;">
    <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Tarea de Mantenimiento</h2>
        <form id="formularioTarea">
            <div class="form-row">
                <div class="form-column">
                    <div class="form-group">
                        <label for="tipo_equipo">Tipo de equipo:</label>
                        <select name="tipo_equipo" id="tipo_equipo" required>
                            <option value="">Seleccione</option>
                            <option value="electrico">Eléctrico</option>
                            <option value="mecanico">Mecánico</option>
                            <option value="refrigeracion">Refrigeración</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="descripcion">Descripción de la tarea:</label>
                        <textarea name="descripcion" id="descripcion" rows="3" placeholder="Ej. Revisar conexiones eléctricas" required></textarea>
                    </div>
                </div>
            </div>

            <div class="form-buttons">
                <button type="submit" class="btn-registrar">Aceptar</button>
                <button type="button" class="btn-registrar" onclick="cerrarModal()">Cancelar</button>
            </div>
        </form>
    </div>
</div>
                    <!-- Modal Modificar Tarea -->
<div id="modalModificar" class="modal">
    <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Modificar Tarea de Mantenimiento</h2>
        <form id="formularioModificar">
            <div class="form-row">
                <div class="form-column">
                    <div class="form-group">
                        <label for="modid">ID:</label>
                        <input type="text" name="modid" id="modid" disabled>
                    </div>

                    <div class="form-group">
                        <label for="modtipo_equipo">Tipo de equipo:</label>
                        <select name="modtipo_equipo" id="modtipo_equipo" required>
                            <option value="">Seleccione</option>
                            <option value="electrico">Eléctrico</option>
                            <option value="mecanico">Mecánico</option>
                            <option value="refrigeracion">Refrigeración</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="moddescripcion">Descripción:</label>
                        <textarea name="moddescripcion" id="moddescripcion" rows="3" placeholder="Ej. Revisar conexiones eléctricas" required></textarea>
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


<!-- Aqui estan los filtros -->
<div class="filtros-tabla">
    <input type="text" id="filtroNombre" placeholder="Buscar por nombre..." oninput="actualizarTabla()">
</div>
									
								<!-- Tabla de Tareas -->
<table id="tablaTareas">
  <thead>
    <tr>
      <th>Tipo de equipo</th>
      <th>Descripción de la tarea</th>
      <th>Acciones</th>
    </tr>
  </thead>
  <tbody>
    <!-- Aquí se insertarán las tareas dinámicamente -->
  </tbody>
</table>
									</div>
									
							<script>
// Referencias a los formularios en el DOM
const form = document.getElementById('formularioTarea');       // Formulario para registrar nueva tarea
const formMod = document.getElementById('formularioModificarTarea'); // Formulario para modificar tarea

// Mostrar el modal de registro
function abrirModal() {
    document.getElementById('modalRegistro').style.display = 'block';
}

// Evento submit para registrar una nueva tarea
form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const datos = Object.fromEntries(new FormData(form).entries());
    datos.accion = 'registrar';

    const res = await fetch('../controlador/Tareas.php', {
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

// Actualiza la tabla de tareas
async function actualizarTabla() {
    const res = await fetch('../controlador/Tareas.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar' })
    });

    const resultado = await res.json();
    if (!resultado.success) {
        alert('Error al cargar las tareas');
        return;
    }

    const tbody = document.querySelector('#tablaTareas tbody');
    tbody.innerHTML = '';

    resultado.data.forEach(tarea => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${tarea.tipo_equipo}</td>
            <td>${tarea.descripcion}</td>
            <td>
                <button title="Modificar" onclick="modificarTarea('${tarea.id}')">✏️</button>
            </td>
        `;
        tbody.appendChild(fila);
    });
}

// Cargar datos en modal para modificar tarea
async function modificarTarea(id) {
    try {
        const res = await fetch(`../controlador/Tareas.php?id=${id}`);
        const resultadoTexto = await res.text(); // ← Debug para ver respuesta
        console.log("Respuesta cruda:", resultadoTexto);

        const resultado = JSON.parse(resultadoTexto);

        if (resultado.success) {
            const t = resultado.data;
            document.getElementById("modid").value = t.id;
            document.getElementById("modtipo_equipo").value = t.tipo_equipo;
            document.getElementById("moddescripcion").value = t.descripcion;
            document.getElementById('modalModificar').style.display = 'block';
        } else {
            throw new Error(resultado.message || 'Error al cargar la tarea');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al cargar tarea: ' + error.message);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('formularioModificar').addEventListener('submit', guardarModificacion);
});

async function guardarModificacion(event) {
    event.preventDefault();

    const datos = {
        accion: 'modificar',
        id: document.getElementById('modid').value,
        tipo_equipo: document.getElementById('modtipo_equipo').value,
        descripcion: document.getElementById('moddescripcion').value,
    };

    try {
        const res = await fetch('../controlador/Tareas.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(datos)
        });

        const resultado = await res.json();  // Ya parseado
        console.log("Respuesta modificar:", resultado);

        if (resultado.success) {
            alert('Tarea modificada correctamente.');
            cerrarModalModificar();
            actualizarTabla(); // Asegúrate de que esta función esté definida
        } else {
            alert('Error: ' + resultado.message);
        }
    } catch (error) {
        console.error('Error al interpretar JSON o al enviar solicitud:', error);
        alert('La respuesta del servidor no es válida o hubo un problema con la conexión.');
    }
}


// Cerrar modales
function cerrarModal() {
    document.getElementById('modalRegistro').style.display = 'none';
    form.reset();
}

function cerrarModalModificar() {
    document.getElementById('modalModificar').style.display = 'none';
    formMod.reset();
}

// Inicialización
document.addEventListener('DOMContentLoaded', () => {
    actualizarTabla();
    formMod.addEventListener('submit', guardarModificacion);
});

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