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
    <title>Cargos</title>
    <meta charset="utf-8" />
   <link rel="icon" href="images/favicon.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no" />
    <link rel="stylesheet" href="assets/css/main.css" />
    <link rel="stylesheet" href="assets/css/style.css" />
   <style>
    .modal {
    display: none;
    position: fixed;
    z-index: 1;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.4);
    overflow: auto;
}

.modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 20px;
    border: 1px solid #888;
    width: 80%;
    max-width: 800px;
    border-radius: 8px;
}

.form-row {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-bottom: 20px;
}

.form-column {
    flex: 1;
    min-width: 300px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    background-color: #fff;
}

.form-group input:disabled {
    background-color: #f5f5f5;
    cursor: not-allowed;
    color: #666;
    border: 1px solid #ccc;
}

.form-buttons {
    text-align: center;
    margin-top: 20px;
}

.btn-registrar {
    padding: 8px 16px;
    margin: 0 5px;
    border-radius: 4px;
    cursor: pointer;
}

/* CONTENEDOR DE LOS PERMISOS: GRID DE 2 COLUMNAS */
#funcion-checkboxes {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px; /* espacio entre columnas y filas */
    align-items: stretch; /* hace que las cajas tengan igual altura en cada fila */
}

/* Estilo para cada grupo de módulo */
.modulo-group {
    background-color: #f4fff4; /* fondo muy claro verde */
    border: 1px solid #c7e3c7;
    border-radius: 6px;
    padding: 15px;
    box-sizing: border-box;

    display: flex;         /* para poder estirar el contenido */
    flex-direction: column;
    height: 100%;          /* que tome toda la altura que le da el grid */
}

/* Título del módulo */
.modulo-group h4 {
    margin-top: 0;
    margin-bottom: 10px;
    color: #2a7a2a; /* verde oscuro */
    font-weight: bold;
    border-bottom: 2px solid #2a7a2a;
    padding-bottom: 5px;
}

/* Checkbox y label estilo */
.modulo-group label {
    display: block;
    margin-bottom: 8px;
    cursor: pointer;
    user-select: none;
}

/* Ajuste del checkbox */
.modulo-group input[type="checkbox"] {
    margin-right: 8px;
    cursor: pointer;
}

/* Checkbox personalizado (opcional, según ya tienes) */
.custom-checkbox-container {
    display: flex;
    align-items: center;
    position: relative;
    padding-left: 30px;
    cursor: pointer;
    font-size: 1em;
    user-select: none;
    line-height: 1.2;
    white-space: nowrap;
    margin-bottom: 10px;
}

.custom-checkbox-container input[type="checkbox"] {
    position: absolute;
    opacity: 0;
    cursor: pointer;
    height: 0;
    width: 0;
}

.custom-checkbox-container .checkmark {
    position: absolute;
    left: 0;
    top: 2px;
    height: 20px;
    width: 20px;
    background-color: #eee;
    border: 1px solid #ccc;
    border-radius: 4px;
}

.custom-checkbox-container:hover input ~ .checkmark {
    background-color: #ccc;
}

.custom-checkbox-container input:checked ~ .checkmark {
    background-color: #2196F3;
    border-color: #2196F3;
}

.custom-checkbox-container .checkmark:after {
    content: "";
    position: absolute;
    display: none;
}

.custom-checkbox-container input:checked ~ .checkmark:after {
    display: block;
}

.custom-checkbox-container .checkmark:after {
    left: 6px;
    top: 2px;
    width: 5px;
    height: 10px;
    border: solid white;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}


    @media screen and (max-width: 768px) {
        .modal-content {
            width: 95%;
            margin: 10% auto;
        }

        .form-column {
            min-width: 100%;
        }
    }

    /* PAGINACION */
    .pagination {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        margin-top: 15px;
        gap: 5px;
        flex-wrap: wrap;
    }
    .pagination button, .pagination span {
        border: 1px solid #ccc;
        background: #fff;
        color: #333;
        padding: 4px 10px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 1em;
        min-width: 32px;
        min-height: 32px;
        transition: background 0.2s;
    }
    .pagination button[disabled] {
        background: #eee;
        color: #aaa;
        cursor: not-allowed;
    }
    .pagination .active {
        background: #2196F3;
        color: #fff;
        border-color: #2196F3;
        font-weight: bold;
    }
    .pagination .ellipsis {
        border: none;
        background: none;
        color: #888;
        cursor: default;
        padding: 0 6px;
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
                     <?php if (in_array('Registrar Cargo', $permisos)): ?>
                    <button class="btn-registrar" onclick="abrirModal()">Registrar</button>
                    <?php endif; ?>
                 <!-- Modal Registrar -->
    <div id="modalRegistro" class="modal" style="display:none;">
        <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Cargos</h2>

            <form id="formularioCargo">
                <label for="ncargo">Nombre del cargo:</label>
                <input type="text" name="ncargo" id="ncargo" required>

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
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Modificar Cargos</h2>

            <form id="formularioModificar">
                <label for="modid_cargo">ID:</label>
                <input type="text" id="modid_cargo" name="modid_cargo" disabled>

                <label for="modncargo">Cargo:</label>
                <input type="text" id="modncargo" name="modncargo" required>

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
        <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Ver Cargos</h2>
            <label for="verid_cargo">ID:</label>
            <input type="text" id="verid_cargo" disabled>

            <label for="verncargo">Cargo:</label>
            <input type="text" id="verncargo" disabled>

            <label for="verEstatus">Estatus:</label>
            <input type="text" id="verEstatus" disabled>

            <button type="button" onclick="cerrarModalVer()">Cerrar</button>
        </div>
    </div>
<!-- Modal permisos -->
    <div id="modalPermisosRol" class="modal" style="display:none;">
    <div class="modal-content">
        <h2 id="tituloGestionPermisosRol" style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">
            Gestionar Permisos para [Nombre del Rol]
        </h2>

        <form id="formularioGestionPermisosRol">
          
            <input type="hidden" id="cargo_funcion" name="cargo_funcion">

            <!-- Contenedor dinámico de checkboxes -->
            <div id="funcion-checkboxes"
                style="display: flex; flex-wrap: wrap; gap: 10px; max-height: 300px; overflow-y: auto; margin-bottom: 20px;">
            </div>

            <!-- Plantilla de checkbox -->
            <template id="checkbox-template">
                <label class="custom-checkbox-container">
                    <input type="checkbox" value="" id="">
                    <span class="checkmark"></span>
                    <span></span> <!-- Texto del permiso -->
                </label>
            </template>

            <div class="form-buttons" style="text-align: right; margin-top: 20px;">
            <button type="button" id="guardarPermisosCargo">Guardar</button>
                <button type="button" class="btn-secondary" onclick="cerrarModalGestionPermisosRol()">Cancelar</button>
            </div>
        </form>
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
    <a href="../controlador/Reporte_Cargo.php" target="_blank">
        <button type="button">
            <img src="images/pdf.png" height="40px" width="40px">
        </button>
    </a>
</div>

    <!-- Tabla -->
    <table id="tablaCargo">
        <thead>
            <tr>
                <th>Cargo</th>
                <th>Estatus</th>
                <th></th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
    <!-- PAGINACION -->
    <div id="paginacion" class="pagination"></div>
									
									<script>
                                        

 const form = document.getElementById('formularioCargo');
const formMod = document.getElementById('formularioModificar');

// Paginación variables globales
let cargosFiltrados = [];
let paginaActual = 1;
const filasPorPagina = 10; // Cambia este valor para más/menos filas por página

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

// Registrar cargo
form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const datos = Object.fromEntries(new FormData(form).entries());
    datos.accion = 'registrar';

    try {
        const res = await fetch('../controlador/Cargos.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(datos)
        });

        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const resultado = await res.json();
        console.log("Respuesta registrar:", resultado);

        alert(resultado.message || "Registro procesado.");
        if (resultado.success) {
            cerrarModal();
            actualizarTabla();
        }
    } catch (err) {
        console.error("Error al registrar cargo:", err);
        alert("Error inesperado al registrar cargo. Revisa la consola.");
    }
});

// Modificar cargo
formMod.addEventListener('submit', async (e) => {
    e.preventDefault();

    const datos = {
        accion: 'modificar',
        modid_cargo: document.getElementById('modid_cargo').value,
        modncargo: document.getElementById('modncargo').value,
        modestatus: document.getElementById('modestatus').value
    };

    try {
        const res = await fetch('../controlador/Cargos.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(datos)
        });

        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const resultado = await res.json();
        console.log("Respuesta modificar:", resultado);

        alert(resultado.message || "Modificación realizada.");
        if (resultado.success) {
            cerrarModalModificar();
            actualizarTabla();
        }
    } catch (err) {
        console.error("Error al modificar cargo:", err);
        alert("Error inesperado al modificar. Revisa la consola.");
    }
});

// Activar/Inactivar cargo
async function cambiarEstatus(id, estatusActual) {
    const nuevo = estatusActual.toLowerCase() === 'activo' ? '2' : '1';
    const confirmar = confirm(`¿Deseas ${nuevo === '2' ? 'inactivar' : 'activar'} este cargo?`);
    if (!confirmar) return;

    try {
        const res = await fetch('../controlador/Cargos.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                accion: 'cambiarEstatus',
                id_cargo: id,
                nuevoEstatus: nuevo
            })
        });

        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const resultado = await res.json();
        console.log("Respuesta cambiar estatus:", resultado);

        alert(resultado.message);
        if (resultado.success) actualizarTabla();
    } catch (err) {
        console.error("Error al cambiar estatus:", err);
        alert("Error inesperado al cambiar estatus. Revisa la consola.");
    }
}

// Ver cargo
async function verCargo(id) {
    try {
        const res = await fetch(`../controlador/Cargos.php?id_cargo=${id}`);
        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const resultado = await res.json();
        console.log("Respuesta ver cargo:", resultado);

        if (resultado.success) {
            const c = resultado.data;
            document.getElementById('verid_cargo').value = c.id;
            document.getElementById('verncargo').value = c.ncargo;
            document.getElementById('verEstatus').value = c.nombre_estatus;
            document.getElementById('modalVer').style.display = 'block';
        } else {
            alert(resultado.message);
        }
    } catch (err) {
        console.error("Error al ver cargo:", err);
        alert("Error inesperado al ver cargo. Revisa la consola.");
    }
}

// Modificar (cargar datos en el modal)
async function modificarCargo(id) {
    try {
        const res = await fetch(`../controlador/Cargos.php?id_cargo=${id}`);
        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const resultado = await res.json();
        console.log("Respuesta obtener cargo para modificar:", resultado);

        if (resultado.success) {
            const c = resultado.data;
            document.getElementById('modid_cargo').value = c.id;
            document.getElementById('modncargo').value = c.ncargo;
            document.getElementById('modestatus').value = c.id_estatus;
            document.getElementById('modalModificar').style.display = 'block';
        } else {
            alert(resultado.message);
        }
    } catch (err) {
        console.error("Error al obtener cargo para modificar:", err);
        alert("Error inesperado. Revisa la consola.");
    }
}

// Función para actualizar la tabla y paginación
async function actualizarTabla() {
    const filtroNombre = document.getElementById('filtroNombre').value.toLowerCase();
    const filtroEstatus = document.getElementById('filtroEstatus').value;

    try {
        const res = await fetch('../controlador/Cargos.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ accion: 'listar' })
        });

        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const resultado = await res.json();
        console.log("Respuesta listar cargos:", resultado);

        // Filtrar y guardar en variable global
        cargosFiltrados = resultado.data
            .filter(cargo => {
                const coincideNombre = cargo.ncargo.toLowerCase().includes(filtroNombre);
                const coincideEstatus = !filtroEstatus || cargo.estatus.toLowerCase() === filtroEstatus;
                return coincideNombre && coincideEstatus;
            });

        // Si la página actual se sale del rango, volver a la última disponible
        const totalPaginas = Math.ceil(cargosFiltrados.length / filasPorPagina) || 1;
        if (paginaActual > totalPaginas) paginaActual = totalPaginas;

        renderTablaPaginada();
        renderPaginacion();
    } catch (err) {
        console.error("Error al listar cargos:", err);
        alert("Error inesperado al cargar la tabla. Revisa la consola.");
    }
}

// Renderizar la tabla según la página actual
function renderTablaPaginada() {
    const tbody = document.querySelector('#tablaCargo tbody');
    tbody.innerHTML = '';

    const inicio = (paginaActual - 1) * filasPorPagina;
    const fin = inicio + filasPorPagina;
    const cargosPagina = cargosFiltrados.slice(inicio, fin);

    cargosPagina.forEach(cargo => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${cargo.ncargo}</td>
            <td>${cargo.estatus}</td>
            <td>
                <button onclick="mostrarModalGestionPermisosRol('${cargo.id}', '${cargo.ncargo}')">Permisos</button>
            </td>
            <td>
            <?php if (in_array('Ver Cargo', $permisos)): ?>
                <button onclick="verCargo('${cargo.id}')">👁</button>
            <?php endif; ?>
                 <?php if (in_array('Modificar Cargo', $permisos)): ?>
                <button onclick="modificarCargo('${cargo.id}')">✏️</button>
            <?php endif; ?>
                <?php if (in_array('Cambiar Estatus del Cargo', $permisos)): ?>
                <button onclick="cambiarEstatus('${cargo.id}', '${cargo.estatus}')">
                    ${cargo.estatus === 'activo' ? '⛔' : '✅'}
                </button>
            <?php endif; ?>
            </td>
        `;
        tbody.appendChild(fila);
    });

    // Si no hay datos
    if (cargosPagina.length === 0) {
        const fila = document.createElement('tr');
        fila.innerHTML = `<td colspan="4" style="text-align:center;">No hay cargos para mostrar.</td>`;
        tbody.appendChild(fila);
    }
}

// Renderizar la paginación
function renderPaginacion() {
    const paginacionDiv = document.getElementById('paginacion');
    paginacionDiv.innerHTML = '';

    const totalPaginas = Math.ceil(cargosFiltrados.length / filasPorPagina) || 1;

    // Si solo hay una página, no mostrar paginación
    if (totalPaginas <= 1) return;

    // Botón anterior
    const btnPrev = document.createElement('button');
    btnPrev.textContent = '«';
    btnPrev.disabled = paginaActual === 1;
    btnPrev.onclick = () => { paginaActual--; renderTablaPaginada(); renderPaginacion(); };
    paginacionDiv.appendChild(btnPrev);

    // Mostrar máximo 5 páginas a la vez, con elipsis si hay muchas
    let start = Math.max(1, paginaActual - 2);
    let end = Math.min(totalPaginas, paginaActual + 2);

    if (paginaActual <= 3) {
        end = Math.min(5, totalPaginas);
    }
    if (paginaActual >= totalPaginas - 2) {
        start = Math.max(1, totalPaginas - 4);
    }

    if (start > 1) {
        addPageButton(1, paginacionDiv);
        if (start > 2) {
            const ellipsis = document.createElement('span');
            ellipsis.textContent = '...';
            ellipsis.className = 'ellipsis';
            paginacionDiv.appendChild(ellipsis);
        }
    }

    for (let i = start; i <= end; i++) {
        addPageButton(i, paginacionDiv);
    }

    if (end < totalPaginas) {
        if (end < totalPaginas - 1) {
            const ellipsis = document.createElement('span');
            ellipsis.textContent = '...';
            ellipsis.className = 'ellipsis';
            paginacionDiv.appendChild(ellipsis);
        }
        addPageButton(totalPaginas, paginacionDiv);
    }

    // Botón siguiente
    const btnNext = document.createElement('button');
    btnNext.textContent = '»';
    btnNext.disabled = paginaActual === totalPaginas;
    btnNext.onclick = () => { paginaActual++; renderTablaPaginada(); renderPaginacion(); };
    paginacionDiv.appendChild(btnNext);
}

function addPageButton(num, container) {
    const btn = document.createElement('button');
    btn.textContent = num;
    if (num === paginaActual) {
        btn.className = 'active';
        btn.disabled = true;
    }
    btn.onclick = () => {
        paginaActual = num;
        renderTablaPaginada();
        renderPaginacion();
    };
    container.appendChild(btn);
}

// Ejecutar al cargar el DOM
document.addEventListener('DOMContentLoaded', () => {
    actualizarTabla();

    const btnGuardar = document.getElementById('guardarPermisosCargo');
    if (btnGuardar) {
        btnGuardar.addEventListener('click', async (e) => {
            e.preventDefault();

            const checkboxes = document.querySelectorAll('#funcion-checkboxes input[type="checkbox"]:checked');
            const permisosSeleccionados = Array.from(checkboxes).map(cb => parseInt(cb.value));
            const id_cargo = parseInt(document.getElementById('cargo_funcion').value);

            try {
                const res = await fetch('../controlador/Funcion.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        accion: 'asignarPermisos',
                        id_cargo,
                        permisos: permisosSeleccionados
                    })
                });

                if (!res.ok) throw new Error(`HTTP ${res.status}`);

                const resultado = await res.json();
                console.log("Respuesta guardar permisos:", resultado);

                alert(resultado.message);
                if (resultado.success) {
                    cerrarModalGestionPermisosRol();
                    actualizarTabla();
                }
            } catch (err) {
                console.error("Error al guardar permisos:", err);
                alert("Error al guardar permisos. Revisa la consola.");
            }
        });
    }
});


function renderPermisosAgrupados(data, permisosAsignados = []) {
    const contenedor = document.getElementById("contenedor-permisos");
    contenedor.innerHTML = '';

    Object.keys(data).forEach(modulo => {
        const grupo = document.createElement("div");
        grupo.classList.add("grupo-modulo");

        const titulo = document.createElement("h4");
        titulo.textContent = modulo;
        grupo.appendChild(titulo);

        data[modulo].forEach(funcion => {
            const label = document.createElement("label");
            label.style.display = "block";

            const checkbox = document.createElement("input");
            checkbox.type = "checkbox";
            checkbox.name = "permisos[]";
            checkbox.value = funcion.id;
            checkbox.checked = permisosAsignados.includes(funcion.id);

            label.appendChild(checkbox);
            label.append(` ${funcion.nfuncion}`);
            grupo.appendChild(label);
        });

        contenedor.appendChild(grupo);
    });
}

// Inicializar
document.addEventListener('DOMContentLoaded', () => {
    actualizarTabla();
});

function mostrarModalGestionPermisosRol(id_cargo, ncargo) {
    document.getElementById('modalPermisosRol').style.display = 'block';
    document.getElementById('tituloGestionPermisosRol').textContent = `Gestionar Permisos para ${ncargo}`;
    document.getElementById('cargo_funcion').value = id_cargo;
    cargarPermisosCheckboxes(id_cargo);
}

async function cargarPermisosCheckboxes(id_cargo) {
    try {
        const [agrupadasRes, asignadasRes] = await Promise.all([
            fetch('../controlador/Funcion.php', {
                method: 'POST',
                body: JSON.stringify({ accion: 'listarAgrupadoPorModulo' }),
                headers: { 'Content-Type': 'application/json' }
            }).then(r => r.json()),
            fetch('../controlador/Funcion.php', {
                method: 'POST',
                body: JSON.stringify({ accion: 'listarParaCargo', id_cargo }),
                headers: { 'Content-Type': 'application/json' }
            }).then(r => r.json())
        ]);

        console.log("Permisos agrupados:", agrupadasRes);
        console.log("Permisos asignados:", asignadasRes);

        const asignadas = asignadasRes.data
            .filter(f => f.asignado)
            .map(f => parseInt(f.id));

        const contenedorCheckboxes = document.getElementById('funcion-checkboxes');
        contenedorCheckboxes.innerHTML = '';
        const template = document.getElementById('checkbox-template');

        for (const modulo in agrupadasRes.data) {
            const contenedorModulo = document.createElement('div');
            contenedorModulo.classList.add('modulo-group');

            const tituloModulo = document.createElement('h4');
            tituloModulo.textContent = modulo;
            contenedorModulo.appendChild(tituloModulo);

            agrupadasRes.data[modulo].forEach(f => {
                const clone = template.content.cloneNode(true);
                const input = clone.querySelector('input');
                const labelSpan = clone.querySelector('span:last-child');
                const labelContainer = clone.querySelector('label');

                input.value = f.id;
                input.id = `funcion-${f.id}`;
                input.checked = asignadas.includes(parseInt(f.id));

                labelSpan.textContent = f.nfuncion;
                labelContainer.setAttribute('for', `funcion-${f.id}`);

                contenedorModulo.appendChild(clone);
            });

            contenedorCheckboxes.appendChild(contenedorModulo);
        }
    } catch (err) {
        console.error("Error al cargar checkboxes de permisos:", err);
        alert("Error al cargar permisos. Revisa la consola.");
    }
}

function cerrarModalGestionPermisosRol() {
    const modal = document.getElementById('modalPermisosRol');
    if (modal) {
        modal.style.display = 'none';
    }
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