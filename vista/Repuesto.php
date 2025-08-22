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
    <title>Repuestos</title>
    <meta charset="utf-8" />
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
                <h1><a>Gestionar Repuesto</a></h1>
            </div>
        </div>
    </header>
    <?php require 'menu.php'; ?>

    <section id="main">
        <div class="container">
            <div class="content">
                <div class="container-principal">
                    <?php if (in_array('Registrar Repuesto', $permisos)): ?>
                    <button onclick="abrirModal()">Registrar</button>
                    <?php endif; ?>
                    <!-- Modal Registro -->
                    <div id="modalRegistro" class="modal">
    <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Repuesto</h2>

        <form id="formularioRepuesto">
            <div class="form-row">
                <div class="form-column">
                    <div class="form-group">
                        <label>Nombre del Repuesto:</label>
                        <input type="text" id="nrepuesto" name="nrepuesto" required>
                    </div>
                    <div class="form-group">
                        <label>Modelo:</label>
                        <select id="id_modelo" name="id_modelo" required></select>
                    </div>
                    <div class="form-group">
                        <label>Cantidad:</label>
                        <input type="number" id="cantidad" name="cantidad" min="0" required>
                    </div>
                </div>

                <div class="form-column">
                    <div class="form-group">
                        <label>Tipo:</label>
                        <select id="id_tipo" name="id_tipo" required></select>
                    </div>
                    
                </div>
            </div>

            <div class="form-buttons">
                <button type="submit">Guardar</button>
                <button type="button" onclick="cerrarModal()">Cancelar</button>
            </div>
        </form>
    </div>
</div>


                    <!-- Modal Modificar -->
<div id="modalModificar" class="modal">
    <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Modificar Repuesto</h2>

        <form id="formularioModificar">
            <input type="hidden" id="modid">

            <div class="form-group">
                <label>Nombre del Repuesto:</label>
                <input type="text" id="modnrepuesto" name="modnrepuesto" required>
            </div>

            <div class="form-group">
                <label>Modelo:</label>
                <select id="modmodelo" name="modmodelo" required></select>
            </div>

            <div class="form-group">
                <label>Cantidad:</label>
                <input type="number" id="modcantidad" name="modcantidad" min="0" required>
            </div>

            <div class="form-group">
                <label>Tipo:</label>
                <select id="modtipo" name="modtipo" required></select>
            </div>
            <div class="form-buttons">
                <button type="submit">Guardar</button>
                <button type="button" onclick="cerrarModalModificar()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

                   <!-- Modal Ver -->
<div id="modalVer" class="modal">
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Ver Repuesto</h2>
    <div class="modal-content">
        <div class="form-group">
            <label>ID:</label>
            <input type="text" id="verid" disabled>
        </div>
        <div class="form-group">
            <label>Nombre:</label>
            <input type="text" id="vernrepuesto" disabled>
        </div>
        <div class="form-group">
            <label>Modelo:</label>
            <input type="text" id="vermodelo" disabled>
        </div>
        <div class="form-group">
            <label>Cantidad:</label>
            <input type="text" id="vercantidad" disabled>
        </div>
        <div class="form-group">
            <label>Tipo:</label>
            <input type="text" id="vertipo" disabled>
        </div>
        <div class="form-group">
            <label>Estatus:</label>
            <input type="text" id="verestatus" disabled>
        </div>
        <div class="form-buttons">
            <button onclick="cerrarModalVer()">Cerrar</button>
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
    <a href="../controlador/Reporte_Repuesto.php" target="_blank">
        <button type="button">
            <img src="images/pdf.png" height="40px" width="40px">
        </button>
    </a>
</div>

                    <!-- Tabla -->
                    <table id="tablaRepuesto">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Cantidad</th>
                                <th>Estatus</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>

                    <script>
                        const modal = document.getElementById('modalRegistro');
const modalModificar = document.getElementById('modalModificar');
const form = document.getElementById('formularioRepuesto');

function abrirModal() {
    cargarSelects();
    modal.style.display = 'block';
    form.reset();
}

function cerrarModal() {
    modal.style.display = 'none';
    form.reset();
}

function cerrarModalVer() {
    document.getElementById('modalVer').style.display = 'none';
}

function cerrarModalModificar() {
    modalModificar.style.display = 'none';
    document.getElementById('formularioModificar').reset();
}

async function cargarSelects() {
    const [modelo, tipos, estatus] = await Promise.all([
        fetch('../controlador/Modelos.php', { method: 'POST', body: JSON.stringify({ accion: 'listar' }), headers: { 'Content-Type': 'application/json' } }).then(r => r.json()),
        fetch('../controlador/Tipo.php', { method: 'POST', body: JSON.stringify({ accion: 'listar' }), headers: { 'Content-Type': 'application/json' } }).then(r => r.json()),
       
    ]);

    llenarSelect('id_modelo', modelo.data, 'id', 'nmodelo');
    llenarSelect('id_tipo', tipos.data, 'id_tipo', 'ntipo');

}

function llenarSelect(id, data, valKey, textKey) {
    const select = document.getElementById(id);
    select.innerHTML = '<option value="">Seleccione...</option>';
    data.forEach(item => {
        const option = document.createElement('option');
        option.value = item[valKey];
        option.textContent = item[textKey];
        select.appendChild(option);
    });
}

form.addEventListener('submit', async function(e) {
    e.preventDefault();

    // Ya no validamos equipo ni componente porque se eliminaron
    const datos = {
        accion: 'registrar',
        nrepuesto: document.getElementById('nrepuesto').value,
        id_modelo: document.getElementById('id_modelo').value, // asumí que id_modelo equivale a marca/modelo
        cantidad: document.getElementById('cantidad').value,
        id_tipo: document.getElementById('id_tipo').value,

    };

    const res = await fetch('../controlador/Repuesto.php', {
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

async function actualizarTabla() {
    const res = await fetch('../controlador/Repuesto.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar' })
    });
    const resultado = await res.json();

    const tbody = document.querySelector('#tablaRepuesto tbody');
    tbody.innerHTML = '';

    if (resultado.success) {
        resultado.data.forEach(r => {
            const fila = document.createElement('tr');
            fila.innerHTML = `
                <td>${r.nrepuesto}</td>
                <td>${r.cantidad}</td>
                <td>${r.estatus}</td>
                <td>
                <?php if (in_array('Ver Repuesto', $permisos)): ?>
                    <button onclick="verRepuesto('${r.id}')">👁</button>
                <?php endif; ?>
                <?php if (in_array('Modificar Repuesto', $permisos)): ?>
                    <button onclick="modificarRepuesto('${r.id}')">✏️</button>
                <?php endif; ?>
                </td>
            `;
            tbody.appendChild(fila);
        });
    }
}

async function verRepuesto(id) {
    const res = await fetch(`../controlador/Repuesto.php?id=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const r = resultado.data;
        document.getElementById('verid').value = r.id;
        document.getElementById('vernrepuesto').value = r.nrepuesto;
        document.getElementById('vermodelo').value = r.nmodelo;
        document.getElementById('vercantidad').value = r.cantidad;
        document.getElementById('vertipo').value = r.ntipo;
        document.getElementById('verestatus').value = r.estatus;
        document.getElementById('modalVer').style.display = 'block';
    }
}

async function modificarRepuesto(id) {
    const res = await fetch(`../controlador/Repuesto.php?id=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const r = resultado.data;
        document.getElementById('modid').value = r.id;
        document.getElementById('modnrepuesto').value = r.nrepuesto;
        document.getElementById('modcantidad').value = r.cantidad;

        await cargarSelectsModificar();
        document.getElementById('modmodelo').value = r.id_modelo;
        document.getElementById('modtipo').value = r.id_tipo;

        modalModificar.style.display = 'block';
    }
}

async function cambiarEstatus(id, estatusActual) {
    const nuevo = estatusActual.toLowerCase() === 'activo' ? '2' : '1';
    const confirmar = confirm(`¿Deseas ${nuevo === '2' ? 'inactivar' : 'activar'} este repuesto?`);
    if (!confirmar) return;

    const res = await fetch('../controlador/Repuesto.php', {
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

async function cargarSelectsModificar() {
    const [modelos, tipos] = await Promise.all([
        fetch('../controlador/Modelos.php', { method: 'POST', body: JSON.stringify({ accion: 'listar' }), headers: { 'Content-Type': 'application/json' } }).then(r => r.json()),
        fetch('../controlador/Tipo.php', { method: 'POST', body: JSON.stringify({ accion: 'listar' }), headers: { 'Content-Type': 'application/json' } }).then(r => r.json()),
       
    ]);

    llenarSelect('modmodelo', modelos.data, 'id', 'nmodelo');
    llenarSelect('modtipo', tipos.data, 'id_tipo', 'ntipo');

}

document.getElementById('formularioModificar').addEventListener('submit', async function(e) {
    e.preventDefault();

    const datos = {
        accion: 'modificar',
        modid: document.getElementById('modid').value,
        modnrepuesto: document.getElementById('modnrepuesto').value,
        modmarca: document.getElementById('modmodelo').value,
        modcantidad: document.getElementById('modcantidad').value,
        modtipo: document.getElementById('modtipo').value,
    };

    const res = await fetch('../controlador/Repuesto.php', {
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

document.addEventListener('DOMContentLoaded', actualizarTabla);

                    </script>
                </div>
            </div>
        </div>
    </section>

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