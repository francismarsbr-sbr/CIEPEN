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
    <title>Modelos</title>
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
                <h1><a>Gestionar Modelos</a></h1>
            </div>
        </div>
    </header>
    <?php require 'menu.php'; ?>
    <section id="main">
        <div class="container">
            <div class="content">
                <div class="container-principal">
                    <?php if (in_array('Registrar Modelo', $permisos)): ?>
                    <button class="btn-registrar" onclick="abrirModal()">Registrar</button>
                    <?php endif; ?>
                     <!-- Modal Registrar -->
    <div id="modalRegistro" class="modal" style="display:none;">
        <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Modelo</h2>

            <form id="formularioModelo">
                <label for="nmodelo">Nombre del modelo:</label>
                <input type="text" name="nmodelo" id="nmodelo" required>

                <button type="submit">Guardar</button>
                <button type="button" onclick="cerrarModal()">Cancelar</button>
            </form>
        </div>
    </div>

    <!-- Modal Ver / Modificar -->
    <div id="modalModificar" class="modal" style="display:none;">
        <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Modificar Modelo</h2>

            <form id="formularioModificar">
                <label for="modid_modelo">ID:</label>
                <input type="text" id="modid_modelo" name="modid_modelo" disabled>

                <label for="modnmodelo">Nombre del modelo:</label>
                <input type="text" id="modnmodelo" name="modnmodelo" required>

                <button type="submit">Guardar</button>
                <button type="button" onclick="cerrarModalModificar()">Cancelar</button>
            </form>
        </div>
    </div>

    <!-- Modal Ver -->
    <div id="modalVer" class="modal" style="display:none;">
        <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Ver Modelo</h2>

            <label for="verid_modelo">ID:</label>
            <input type="text" id="verid_modelo" disabled>

            <label for="vernmodelo">Modelo:</label>
            <input type="text" id="vernmodelo" disabled>
            <button type="button" onclick="cerrarModalVer()">Cerrar</button>
        </div>
    </div>


<div style="display: flex; align-items: center; justify-content: space-between;">
    <!-- Filtros -->
    <div class="filtros-tabla" style="display: flex; gap: 10px;">
        <input type="text" id="filtroNombre" placeholder="Buscar por nombre..." oninput="actualizarTabla()">
    </div>

    <!-- Botón PDF -->
    <a href="../controlador/Reporte_Modelo.php" target="_blank">
        <button type="button">
            <img src="images/pdf.png" height="40px" width="40px">
        </button>
    </a>
</div>

    <!-- Tabla -->
    <table id="tablaModelo">
        <thead>
            <tr>
                <th>Modelo</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
									<script>
                                        

                                        const form = document.getElementById('formularioModelo');
const formMod = document.getElementById('formularioModificar');

// Abrir modal
function abrirModal() {
    document.getElementById('modalRegistro').style.display = 'block';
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

function cerrarModalVer() {
    document.getElementById('modalVer').style.display = 'none';
}

// Registrar modelo
form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const datos = Object.fromEntries(new FormData(form).entries());
    datos.accion = 'registrar';

    const res = await fetch('../controlador/Modelos.php', {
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

// Guardar modificación
formMod.addEventListener('submit', async (e) => {
    e.preventDefault();

    const datos = {
        accion: 'modificar',
        modid_modelo: document.getElementById('modid_modelo').value,
        modnmodelo: document.getElementById('modnmodelo').value,
    };

    const res = await fetch('../controlador/Modelos.php', {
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

// Ver modelo
async function verModelo(id) {
    const res = await fetch(`../controlador/Modelos.php?id_modelo=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const m = resultado.data;
        document.getElementById('verid_modelo').value = m.id;
        document.getElementById('vernmodelo').value = m.nmodelo;
        document.getElementById('modalVer').style.display = 'block';
    } else {
        alert(resultado.message);
    }
}

// Modificar modelo
async function modificarModelo(id) {
    const res = await fetch(`../controlador/Modelos.php?id_modelo=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const m = resultado.data;
        document.getElementById('modid_modelo').value = m.id;
        document.getElementById('modnmodelo').value = m.nmodelo;
        document.getElementById('modalModificar').style.display = 'block';
    } else {
        alert(resultado.message);
    }
}

// Actualizar tabla
async function actualizarTabla() {
    const filtroNombre = document.getElementById('filtroNombre').value.toLowerCase();
   
    const res = await fetch('../controlador/Modelos.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar' })
    });

    const resultado = await res.json();

    const tbody = document.querySelector('#tablaModelo tbody');
    tbody.innerHTML = '';

    resultado.data
        .filter(modelo => {
            const coincideNombre = modelo.nmodelo.toLowerCase().includes(filtroNombre);
            return coincideNombre;
        })
        .forEach(modelo => {
            const fila = document.createElement('tr');
            fila.innerHTML = `
                <td>${modelo.nmodelo}</td>
                <td>
                <?php if (in_array('Modificar Modelo', $permisos)): ?>
                    <button onclick="modificarModelo('${modelo.id}')">✏️</button>
                    <?php endif; ?>
                </td>
            `;
            tbody.appendChild(fila);
        });
}

// Inicializar tabla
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