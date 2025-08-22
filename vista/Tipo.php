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
    <title>Tipo</title>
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
                <h1><a>Gestionar Tipos</a></h1>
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
                    <!-- Modal Registro -->
                    <div id="modalRegistro" class="modal" style="display:none;">
                        <div class="modal-content">
                        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Tipo</h2>
                            <form id="formularioTipo">
                                <div class="form-row">
                                    <div class="form-column">
                                        <div class="form-group">
                                            <label for="ntipo">Tipo:</label>
                                            <input type="text" name="ntipo" id="ntipo" placeholder="Nombre del Tipo" required>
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
                    <!-- Modal Modificar -->
                    <div id="modalModificar" class="modal">
                    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Modificar Tipo</h2>

                        <div class="modal-content">
                            <form id="formularioModificar">
                                <div class="form-row">
                                    <div class="form-column">
                                        <div class="form-group">
                                            <label for="modid_tipo">ID:</label>
                                            <input type="text" name="modid_tipo" id="modid_tipo" disabled>
                                        </div>
                                        <div class="form-group">
                                            <label for="modntipo">Tipo:</label>
                                            <input type="text" name="modntipo" id="modntipo">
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
                    <!-- Modal Ver -->
                    <div id="modalVer" class="modal">
                        <div class="modal-content">
                        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Ver Tipo</h2>
                            <div class="form-row">
                                <div class="form-column">
                                    <div class="form-group">
                                        <label for="verid_tipo">ID:</label>
                                        <input type="text" name="verid_tipo" id="verid_tipo" disabled>
                                    </div>
                                    <div class="form-group">
                                        <label for="verntipo">Tipo:</label>
                                        <input type="text" name="verntipo" id="verntipo" disabled>
                                    </div>
                                </div>
                                </div>
                            </div>
                            <div class="form-buttons">
                                <button type="button" class="btn-registrar" onclick="cerrarModalVer()">Cerrar</button>
                            </div>
                        </div>
                    </div>

<!-- Aqui estan los filtros -->
<div class="filtros-tabla">
    <input type="text" id="filtroNombre" placeholder="Buscar por nombre..." oninput="actualizarTabla()">
</div>
									
									<!-- Tabla de registros -->
                                    <table id="tablaTipo">
                                     <thead>
                                     <tr>
                                      <th>Tipo</th>
                                    <th>Acciones</th>
                                    
                                   </tr>
                                     </thead>
                                     <tbody>
                   <!-- Aquí se insertarán los tipos dinámicamente -->
                                             </tbody>
                                        </table>
									</div>
									
							<script>
// Referencias a los formularios en el DOM
const form = document.getElementById('formularioTipo');       // Formulario para registrar nuevo tipo
const formMod = document.getElementById('formularioModificar'); // Formulario para modificar tipo

// Función para mostrar el modal de registro
function abrirModal() {
    document.getElementById('modalRegistro').style.display = 'block';
}

// Evento submit para registrar un nuevo tipo
form.addEventListener('submit', async (m) => {
    m.preventDefault();  // Evita que el formulario recargue la página
    const datos = Object.fromEntries(new FormData(form).entries()); // Obtiene los datos del formulario
    datos.accion = 'registrar';  // Añade acción para backend

    // Envía datos al backend en formato JSON usando fetch
    const res = await fetch('../controlador/TipoController.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(datos)
    });

    const resultado = await res.json(); // Recibe respuesta JSON
    alert(resultado.message);  // Muestra mensaje al usuario
    if (resultado.success) {   // Si éxito, resetea formulario, cierra modal y actualiza tabla
        form.reset();
        cerrarModal();
        actualizarTabla();
    }
});

// Función para actualizar la tabla con los tipos (aplica filtros)
async function actualizarTabla() {
    // Obtiene valores de filtros
    const filtroNombre = document.getElementById('filtroNombre').value.toLowerCase();

    // Pide lista completa de tipos al backend
    const res = await fetch('../controlador/TipoController.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar' })
    });

    const resultado = await res.json();

    if (!resultado.success) {
        alert('Error al cargar los tipos');
        return;
    }

    const tbody = document.querySelector('#tablaTipo tbody');
    tbody.innerHTML = ''; // Limpia tabla

    // Filtra y agrega filas a la tabla
    resultado.data
        .filter(tipo => {
            const coincideNombre = tipo.ntipo.toLowerCase().includes(filtroNombre);

            return coincideNombre;
        })
        .forEach(tipo => {
            const fila = document.createElement('tr');
            fila.innerHTML = `
                <td>${tipo.ntipo}</td>
                <td>
                <?php if (in_array('Modificar Tipo', $permisos)): ?>
                    <button title="Modificar" onclick="modificarTipo('${tipo.id_tipo}')">✏️ </button>
                    <?php endif; ?>
                </td>
            `;
            tbody.appendChild(fila);
        });
}

// Función para abrir modal y cargar datos para modificar un tipo
async function modificarTipo(id_tipo) {
    try {
        // Solicita datos de un tipo específico
        const res = await fetch(`../controlador/TipoController.php?id_tipo=${id_tipo}`);
        const resultado = await res.json();

        if (resultado.success) {
            const tipo = resultado.data;
            // Llena formulario con los datos recibidos
            document.getElementById("modid_tipo").value = tipo.id_tipo;
            document.getElementById("modntipo").value = tipo.ntipo;
            document.getElementById('modalModificar').style.display = 'block'; // Muestra modal
        } else {
            throw new Error(resultado.message || 'Error al cargar los datos del tipo');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al cargar los datos del tipo: ' + error.message);
    }
}

// Función para guardar la modificación de un tipo
async function guardarModificacion(event) {
    event.preventDefault(); // Evita recarga

    const datos = {
        accion: 'modificar',
        modid_tipo: document.getElementById('modid_tipo').value,
        modntipo: document.getElementById('modntipo').value,
    };

    // Envía datos modificados al backend
    const res = await fetch('../controlador/TipoController.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(datos)
    });

    const resultado = await res.json();
    if (resultado.success) {
        alert('Tipo modificado correctamente.');
        cerrarModalModificar();
        actualizarTabla();
    } else {
        alert('Error: ' + resultado.message);
    }
}

// Funciones para cerrar modales y limpiar formularios
function cerrarModal() {
    document.getElementById('modalRegistro').style.display = 'none';
    form.reset();
}

function cerrarModalVer() {
    document.getElementById('modalVer').style.display = 'none';
}

function cerrarModalModificar() {
    document.getElementById('modalModificar').style.display = 'none';
    document.getElementById('formularioModificar').reset();
}

// Inicialización: actualizar tabla y agregar evento submit al formulario de modificación
document.addEventListener('DOMContentLoaded', () => {
    actualizarTabla();
    
    const formModificar = document.getElementById('formularioModificar');
    formModificar.addEventListener('submit', guardarModificacion);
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