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
    <title>Grado de Instruccion</title>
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
                <h1><a>Gestionar Grados de Instruccion</a></h1>
            </div>
        </div>
    </header>
    <?php require 'menu.php'; ?>
    <section id="main">
        <div class="container">
            <div class="content">
                <div class="container-principal">
                    <?php if (in_array('Registrar Grado de Instruccion', $permisos)): ?>
                    <button class="btn-registrar" onclick="abrirModal()">Registrar</button>
                    <?php endif; ?>
               <!-- Modal Registrar -->
    <div id="modalRegistro" class="modal" style="display:none;">
        <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Grado de Instruccion</h2>
            <form id="formularioGrado">
                <label for="ngradoinst">Nombre del Grado:</label>
                <input type="text" name="ngradoinst" id="ngradoinst" required>

                <label for="id_estatus">Estatus:</label>
                <select name="id_estatus" id="id_estatus" required>
                    <option value="">Seleccione...</option>
                    <?php
                    include_once '../modelo/conexion.php';
                    $conn = Conexion::conectar();
                    $query = "SELECT id_estatus, nestatus FROM estatus";
                    $result = pg_query($conn, $query);
                    while ($row = pg_fetch_assoc($result)) {
                        echo "<option value='{$row['id_estatus']}'>{$row['nestatus']}</option>";
                    }
                    pg_free_result($result);
                    ?>
                </select>

                <button type="submit">Guardar</button>
                <button type="button" onclick="cerrarModal()">Cancelar</button>
            </form>
        </div>
    </div>

    <!-- Modal Modificar -->
    <div id="modalModificar" class="modal" style="display:none;">
        <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Modificar Grado de Instruccion</h2>
            <form id="formularioModificar">
                <label for="modid_grado">ID:</label>
                <input type="text" id="modid_grado" name="modid_grado" disabled>

                <label for="modngradoinst">Grado:</label>
                <input type="text" id="modngradoinst" name="modngradoinst" required>

                <label for="modestatus">Estatus:</label>
                <select id="modestatus" name="modestatus" required>
                    <option value="">Seleccione...</option>
                    <?php
                    $result = pg_query($conn, "SELECT id_estatus, nestatus FROM estatus");
                    while ($row = pg_fetch_assoc($result)) {
                        echo "<option value='{$row['id_estatus']}'>{$row['nestatus']}</option>";
                    }
                    pg_free_result($result);
                    ?>
                </select>

                <button type="submit">Guardar</button>
                <button type="button" onclick="cerrarModalModificar()">Cancelar</button>
            </form>
        </div>
    </div>

    <!-- Modal Ver -->
    <div id="modalVer" class="modal" style="display:none;">
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Ver Grado de Instruccion</h2>

        <div class="modal-content">
            <label for="verid_grado">ID:</label>
            <input type="text" id="verid_grado" disabled>

            <label for="verngradoinst">Grado:</label>
            <input type="text" id="verngradoinst" disabled>

            <label for="verEstatus">Estatus:</label>
            <input type="text" id="verEstatus" disabled>

            <button type="button" onclick="cerrarModalVer()">Cerrar</button>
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
    <a href="../controlador/Reporte_Grado.php" target="_blank">
        <button type="button">
            <img src="images/pdf.png" height="40px" width="40px">
        </button>
    </a>
</div>

    <!-- Tabla -->
    <table id="tablaGrado">
        <thead>
            <tr>
                <th>Grado</th>
                <th>Estatus</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
									
									<script>
                                        

                                        const form = document.getElementById('formularioGrado');
const formMod = document.getElementById('formularioModificar');

// Abrir y cerrar modales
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

// Registrar
form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const datos = {
        accion: 'registrar',
        ngradoinst: document.getElementById('ngradoinst').value,
        id_estatus: document.getElementById('id_estatus').value
    };

    const res = await fetch('../controlador/GradoInstruccion.php', {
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
});

// Modificar
formMod.addEventListener('submit', async (e) => {
    e.preventDefault();
    const datos = {
        accion: 'modificar',
        modid_grado: document.getElementById('modid_grado').value,
        modngradoinst: document.getElementById('modngradoinst').value,
        modestatus: document.getElementById('modestatus').value
    };

    const res = await fetch('../controlador/GradoInstruccion.php', {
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

// Ver
async function verGrado(id) {
    const res = await fetch(`../controlador/GradoInstruccion.php?id_grado=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const g = resultado.data;
        document.getElementById('verid_grado').value = g.id;
        document.getElementById('verngradoinst').value = g.ngradoinst;
        document.getElementById('verEstatus').value = g.nombre_estatus;
        document.getElementById('modalVer').style.display = 'block';
    } else {
        alert(resultado.message);
    }
}

// Cargar datos en modal de modificación
async function modificarGrado(id) {
    const res = await fetch(`../controlador/GradoInstruccion.php?id_grado=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const g = resultado.data;
        document.getElementById('modid_grado').value = g.id;
        document.getElementById('modngradoinst').value = g.ngradoinst;
        document.getElementById('modestatus').value = g.id_estatus;
        document.getElementById('modalModificar').style.display = 'block';
    } else {
        alert(resultado.message);
    }
}

// Cambiar estatus
async function cambiarEstatus(id, estatusActual) {
    const nuevoEstatus = estatusActual.toLowerCase() === 'activo' ? '2' : '1';
    const confirmar = confirm(`¿Deseas ${nuevoEstatus === '2' ? 'inactivar' : 'activar'} este grado?`);
    if (!confirmar) return;

    const res = await fetch('../controlador/GradoInstruccion.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            accion: 'cambiarEstatus',
            id_grado: id,
            nuevoEstatus: nuevoEstatus
        })
    });

    const resultado = await res.json();
    alert(resultado.message);
    if (resultado.success) actualizarTabla();
}

// Actualizar tabla
async function actualizarTabla() {
    const filtroNombre = document.getElementById('filtroNombre').value.toLowerCase();
    const filtroEstatus = document.getElementById('filtroEstatus').value;

    const res = await fetch('../controlador/GradoInstruccion.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar' })
    });

    const resultado = await res.json();
    const tbody = document.querySelector('#tablaGrado tbody');
    tbody.innerHTML = '';

    resultado.data
        .filter(grado => {
            const coincideNombre = grado.ngradoinst.toLowerCase().includes(filtroNombre);
            const coincideEstatus = !filtroEstatus || grado.estatus.toLowerCase() === filtroEstatus;
            return coincideNombre && coincideEstatus;
        })
        .forEach(grado => {
            const fila = document.createElement('tr');
            fila.innerHTML = `
                <td>${grado.ngradoinst}</td>
                <td>${grado.estatus}</td>
                <td>
                    <?php if (in_array('Modificar Grado de Instruccion', $permisos)): ?>
                    <button onclick="modificarGrado('${grado.id}')">✏️</button>
                    <?php endif; ?>
                    <?php if (in_array('Cambiar Estatus del  Grado de Instruccion', $permisos)): ?>
                    <button onclick="cambiarEstatus('${grado.id}', '${grado.estatus}')">
                        ${grado.estatus.toLowerCase() === 'activo' ? '⛔' : '✅'}
                    </button>
                    <?php endif; ?>
                </td>
            `;
            tbody.appendChild(fila);
        });
}

// Inicializar
document.addEventListener('DOMContentLoaded', () => {
    actualizarTabla();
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