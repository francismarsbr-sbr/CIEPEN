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
    <title>Consumible</title>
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
        .pagination { display: flex; justify-content: center; align-items: center; margin: 20px 0; gap: 5px; }
        .pagination button { padding: 6px 12px; border: 1px solid #ccc; background: #fff; cursor: pointer; border-radius: 3px; }
        .pagination button.active, .pagination button:disabled { background: #eee; font-weight: bold; cursor: default; }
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
                    <?php if (in_array('Registrar Consumible', $permisos)): ?>
                    <button onclick="abrirModal()">Registrar</button>
                    <?php endif; ?>
                    <!-- Modal Registro -->
                    <div id="modalRegistro" class="modal">
    <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Consumible</h2>

        <form id="formularioConsumible">
            <div class="form-row">
                <div class="form-column">
                    <div class="form-group">
                        <label>Nombre del Consumible:</label>
                        <input type="text" id="nconsumible" name="nconsumible" required>
                    </div>
                    <div class="form-group">
                        <label>Marca:</label>
                        <select id="id_marca" name="id_marca" required></select>
                    </div>
                    <div class="form-group">
                        <label>Cantidad:</label>
                        <input type="number" id="cantidad" name="cantidad" min="0" required>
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
                <label>Nombre del Consumible:</label>
                <input type="text" id="modnconsumible" name="modnconsumible" required>
            </div>

            <div class="form-group">
                <label>Marca:</label>
                <select id="modmarca" name="modmarca" required></select>
            </div>

            <div class="form-group">
                <label>Cantidad:</label>
                <input type="number" id="modcantidad" name="modcantidad" min="0" required>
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
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Ver Consumible</h2>
    <div class="modal-content">
        <div class="form-group">
            <label>ID:</label>
            <input type="text" id="verid" disabled>
        </div>
        <div class="form-group">
            <label>Nombre:</label>
            <input type="text" id="vernconsumible" disabled>
        </div>
        <div class="form-group">
            <label>Marca:</label>
            <input type="text" id="vermarca" disabled>
        </div>
        <div class="form-group">
            <label>Cantidad:</label>
            <input type="text" id="vercantidad" disabled>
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
    <a href="../controlador/Reporte_Consumible.php" target="_blank">
        <button type="button">
            <img src="images/pdf.png" height="40px" width="40px">
        </button>
    </a>
</div>

                    <!-- Tabla -->
                    <table id="tablaConsumible">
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
                    <!-- Paginación -->
                    <div id="paginacionConsumible" class="pagination"></div>

                    <script>
                        const modal = document.getElementById('modalRegistro');
const modalModificar = document.getElementById('modalModificar');
const form = document.getElementById('formularioConsumible');

// Parámetros de paginación
let paginaActual = 1;
const filasPorPagina = 10;
let totalPaginas = 1;
let datosConsumibles = [];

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
    document.getElementById('formularioConsumible').reset();
}

async function cargarSelects() {
    const [marca] = await Promise.all([
        fetch('../controlador/Marcas.php', { method: 'POST', body: JSON.stringify({ accion: 'listar' }), headers: { 'Content-Type': 'application/json' } }).then(r => r.json()),
    ]);
    llenarSelect('id_marca', marca.data, 'id', 'nmarca');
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

    const datos = {
        accion: 'registrar',
        nconsumible: document.getElementById('nconsumible').value,
        id_marca: document.getElementById('id_marca').value, 
        cantidad: document.getElementById('cantidad').value,
    };

    const res = await fetch('../controlador/Consumible.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(datos)
    });

    const resultado = await res.json();
    alert(resultado.message);
    if (resultado.success) {
        cerrarModal();
        await obtenerDatosConsumibles();
        mostrarTablaConsumibles();
    }
});

// Nueva función para obtener todos los datos y filtrar
async function obtenerDatosConsumibles() {
    const res = await fetch('../controlador/Consumible.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar' })
    });
    const resultado = await res.json();
    if (resultado.success) {
        datosConsumibles = resultado.data;
    } else {
        datosConsumibles = [];
    }
}

function filtrarDatosConsumibles() {
    const filtroNombre = document.getElementById('filtroNombre').value.toLowerCase();
    const filtroEstatus = document.getElementById('filtroEstatus').value.toLowerCase();

    return datosConsumibles.filter(c => {
        const nombreCoincide = c.nconsumible.toLowerCase().includes(filtroNombre);
        const estatusCoincide = !filtroEstatus || c.estatus.toLowerCase() === filtroEstatus;
        return nombreCoincide && estatusCoincide;
    });
}

function mostrarTablaConsumibles() {
    const tbody = document.querySelector('#tablaConsumible tbody');
    tbody.innerHTML = '';

    const datosFiltrados = filtrarDatosConsumibles();
    totalPaginas = Math.ceil(datosFiltrados.length / filasPorPagina);
    if (paginaActual > totalPaginas) paginaActual = totalPaginas || 1;

    const inicio = (paginaActual - 1) * filasPorPagina;
    const fin = inicio + filasPorPagina;
    const datosPagina = datosFiltrados.slice(inicio, fin);

    datosPagina.forEach(c => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${c.nconsumible}</td>
            <td>${c.cantidad}</td>
            <td>${c.estatus}</td>
            <td>
            <?php if (in_array('Ver Consumible', $permisos)): ?>
                <button onclick="verconsumible('${c.id}')">👁</button>
            <?php endif; ?>
            <?php if (in_array('Modificar Consumible', $permisos)): ?>
                <button onclick="modificarConsumible('${c.id}')">✏️</button>
            <?php endif; ?>
            </td>
        `;
        tbody.appendChild(fila);
    });

    mostrarPaginacion(totalPaginas);
}

function mostrarPaginacion(totalPaginas) {
    const paginacionDiv = document.getElementById('paginacionConsumible');
    paginacionDiv.innerHTML = '';

    if (totalPaginas <= 1) return;

    // Botón anterior
    const btnPrev = document.createElement('button');
    btnPrev.textContent = 'Anterior';
    btnPrev.disabled = paginaActual === 1;
    btnPrev.onclick = () => { paginaActual--; mostrarTablaConsumibles(); };
    paginacionDiv.appendChild(btnPrev);

    // Números de página (máximo 5 botones)
    let start = Math.max(1, paginaActual - 2);
    let end = Math.min(totalPaginas, paginaActual + 2);
    if (paginaActual <= 3) end = Math.min(5, totalPaginas);
    if (paginaActual >= totalPaginas - 2) start = Math.max(1, totalPaginas - 4);

    for (let i = start; i <= end; i++) {
        const btn = document.createElement('button');
        btn.textContent = i;
        if (i === paginaActual) {
            btn.classList.add('active');
            btn.disabled = true;
        }
        btn.onclick = () => { paginaActual = i; mostrarTablaConsumibles(); };
        paginacionDiv.appendChild(btn);
    }

    // Botón siguiente
    const btnNext = document.createElement('button');
    btnNext.textContent = 'Siguiente';
    btnNext.disabled = paginaActual === totalPaginas;
    btnNext.onclick = () => { paginaActual++; mostrarTablaConsumibles(); };
    paginacionDiv.appendChild(btnNext);
}

async function actualizarTabla() {
    await obtenerDatosConsumibles();
    paginaActual = 1;
    mostrarTablaConsumibles();
}

async function verconsumible(id) {
    const res = await fetch(`../controlador/Consumible.php?id=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const c = resultado.data;
        document.getElementById('verid').value = c.id;
        document.getElementById('vernconsumible').value = c.nconsumible;
        document.getElementById('vermarca').value = c.id_marca;
        document.getElementById('vercantidad').value = c.cantidad;
        document.getElementById('verestatus').value = c.estatus;
        document.getElementById('modalVer').style.display = 'block';
    }
}

async function modificarConsumible(id) {
    const res = await fetch(`../controlador/Consumible.php?id=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const c = resultado.data;
        document.getElementById('modid').value = c.id;
        document.getElementById('modnconsumible').value = c.nconsumible;
        document.getElementById('modcantidad').value = c.cantidad;

        await cargarSelectsModificar();
        document.getElementById('modmarca').value = c.id_marca;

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
    const [marca] = await Promise.all([
        fetch('../controlador/Marcas.php', { method: 'POST', body: JSON.stringify({ accion: 'listar' }), headers: { 'Content-Type': 'application/json' } }).then(c => c.json()),
    ]);
    llenarSelect('modmarca', marca.data, 'id', 'nmarca');
}

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('formularioModificar');
    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();

            const datos = {
                accion: 'modificar',
                id: document.getElementById('modid').value,
                nconsumible: document.getElementById('modnconsumible').value,
                cantidad: document.getElementById('modcantidad').value,
                id_marca: document.getElementById('modmarca').value
            };

            const res = await fetch('../controlador/Consumible.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(datos)
            });

            const resultado = await res.json();
            alert(resultado.message);
            if (resultado.success) {
                cerrarModalModificar();
                await obtenerDatosConsumibles();
                mostrarTablaConsumibles();
            }
        });
    }

    // Inicializar tabla y paginación
    actualizarTabla();

    // Filtros: actualizar tabla al cambiar
    document.getElementById('filtroNombre').addEventListener('input', function() {
        paginaActual = 1;
        mostrarTablaConsumibles();
    });
    document.getElementById('filtroEstatus').addEventListener('change', function() {
        paginaActual = 1;
        mostrarTablaConsumibles();
    });
});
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