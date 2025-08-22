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
    <title>Permisos</title>
    <meta charset="utf-8" />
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

    .form-buttons{
        text-align: center;
        margin-top: 20px;
    }

    .btn-registrar {
        padding: 8px 16px;
        margin: 0 5px;
        border-radius: 4px;
        cursor: pointer;
    }

    /* 👉 Estilos de paginación MOVIDOS FUERA del @media */
    #paginacion button {
        background-color: #f0f0f0;
        color: #333;
        border: 1px solid #ccc;
        padding: 6px 12px;
        margin: 0 4px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
    }

    #paginacion button:hover {
        background-color: #e0e0e0;
    }

    #paginacion button:disabled {
        background-color: #dcdcdc;
        color: #999;
        cursor: default;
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
</style>

</head>
<body class="is-preload">
<div id="page-wrapper">
    <header id="header">
        <div class="logo container">
            <div>
                <h1><a>Gestionar Permisos</a></h1>
            </div>
        </div>
    </header>
    <?php require 'menu.php'; ?>
    <section id="main">
        <div class="container">
            <div class="content">
                <div class="container-principal">
                    <?php if (in_array('Registrar Permiso', $permisos)): ?>
                    <button class="btn-registrar" onclick="abrirModal()">Registrar</button>
                    <?php endif; ?>
                 <!-- Modal Registrar -->
    <div id="modalRegistro" class="modal" style="display:none;">
        <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Permiso</h2>

            <form id="formularioPermiso">
                <label for="nfuncion">Permiso:</label>
                <input type="text" name="nfuncion" id="nfuncion" required>
              <label for="descripcion">Descripción:</label>
            <textarea id="descripcion" name="descripcion"></textarea>
            <div class="form-group">
         <label for="modulo">Módulo</label>
         <select id="modulo" name="modulo">
            <option value="">Seleccione...</option>
        <option value="Equipo">Equipo</option>
        <option value="Componente">Componente</option>
        <option value="Usuario">Usuario</option>
        <option value="Cargo">Cargo</option>
        <option value="Repuesto">Repuesto</option>
        <option value="Mantenimiento">Mantenimiento</option>
        <option value="Orden de servicio">Orden de servicio</option>
        <option value="Marca">Marca</option>
        <option value="Modelo">Modelo</option>
        <option value="Grado de instruccion">Grado de instruccion</option>
        <option value="Tipo">Tipo</option>
        <option value="Permisos">Permisos</option>
        <option value="Encendido">Encendido</option>
        <option value="Consumible">Consumible</option>
        <option value="Tarea">Tareas</option>
        <option value="Solicitudes">Solicitud</option>
        <option value="Menu">Menu</option>
        <option value="SubMenu">SubMenu</option>
         </select>
        </div>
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
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Modificar Permiso</h2>

            <form id="formularioModificar">
                <label for="modid_funcion">ID:</label>
                <input type="text" id="modid_funcion" name="modid_funcion" disabled>
                 <label for="modnfuncion">Permiso:</label>
                <input type="text" id="modnfuncion" name="modnfuncion" required>
                  <label for="moddescripcion">Descripción:</label>
            <textarea id="moddescripcion" name="moddescripcion"></textarea>   
 <div class="form-group">
         <label for="modmodulo">Módulo</label>
         <select id="modmodulo" name="modmodulo">
            <option value="">Seleccione...</option>
        <option value="Equipo">Equipo</option>
        <option value="Componente">Componente</option>
        <option value="Usuario">Usuario</option>
        <option value="Cargo">Cargo</option>
        <option value="Repuesto">Repuesto</option>
        <option value="Mantenimiento">Mantenimiento</option>
        <option value="Orden de servicio">Orden de servicio</option>
        <option value="Marca">Marca</option>
        <option value="Modelo">Modelo</option>
        <option value="Grado de instruccion">Grado de instruccion</option>
        <option value="Tipo">Tipo</option>
        <option value="Permisos">Permisos</option>
          <option value="Encendido">Encendido</option>
          <option value="Consumible">Consumible</option>
          <option value="Tarea">Tareas</option>
        <option value="Solicitudes">Solicitud</option>
        <option value="Menu">Menu</option>
        <option value="SubMenu">SubMenu</option>
         </select>
        </div>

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
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Ver Permiso</h2>
         <form id="formularioVer">
            <label for="verid_funcion">ID:</label>
            <input type="text" id="verid_funcion" disabled>
             <label for="vernfuncion">Permiso:</label>
            <input type="text" id="vernfuncion" disabled>
            <label for="verdescripcion">Descripción:</label>
            <textarea id="verdescripcion" name="verdescripcion"></textarea>
        <label for="vermodulo">Modulo:</label>
            <input type="text" id="vermodulo" disabled>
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
    <a href="../controlador/Reporte_Funcion.php" target="_blank">
        <button type="button">
            <img src="images/pdf.png" height="40px" width="40px">
        </button>
    </a>
</div>

    <!-- Tabla -->
   <!-- Tabla -->
<table id="tablaFunciones" border="1">
    <thead>
        <tr>
            <th>Permiso</th>
            <th>Módulo</th>
            <th>Estatus</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>

<div id="paginacion" style="margin-top: 20px; text-align: center;"></div>

<script>
const form = document.getElementById('formularioPermiso');
const formMod = document.getElementById('formularioModificar');

let paginaActual = 1;
const registrosPorPagina = 10;
let datosFiltrados = [];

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
    const datos = Object.fromEntries(new FormData(form).entries());
    datos.accion = 'registrar';

    const res = await fetch('../controlador/Funcion.php', {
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
formMod.addEventListener('submit', async (f) => {
    f.preventDefault();

    const datos = {
        accion: 'modificar',
        modid_funcion: document.getElementById('modid_funcion').value,
        modnfuncion: document.getElementById('modnfuncion').value,
        modmodulo: document.getElementById('modmodulo').value,
        moddescripcion: document.getElementById('moddescripcion').value,
        modestatus: document.getElementById('modestatus').value
    };

    const res = await fetch('../controlador/Funcion.php', {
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

// Estatus
async function cambiarEstatus(id, estatusActual) {
    const nuevo = estatusActual.toLowerCase() === 'activo' ? '2' : '1';
    const confirmar = confirm(`¿Deseas ${nuevo === '2' ? 'inactivar' : 'activar'} este cargo?`);
    if (!confirmar) return;

    const res = await fetch('../controlador/Funcion.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            accion: 'cambiarEstatus',
            id_funcion: id,
            nuevoEstatus: nuevo
        })
    });

    const resultado = await res.json();
    alert(resultado.message);
    if (resultado.success) actualizarTabla();
}

// Ver
async function verFuncion(id) {
    const res = await fetch(`../controlador/Funcion.php?id_funcion=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const f = resultado.data;
        document.getElementById('verid_funcion').value = f.id;
        document.getElementById('vernfuncion').value = f.nfuncion;
        document.getElementById('vermodulo').value = f.modulo;
        document.getElementById('verdescripcion').value = f.descripcion;
        document.getElementById('verEstatus').value = f.nombre_estatus;
        document.getElementById('modalVer').style.display = 'block';
    } else {
        alert(resultado.message);
    }
}

// Modificar
async function modificarFuncion(id) {
    const res = await fetch(`../controlador/Funcion.php?id_funcion=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const f = resultado.data;
        document.getElementById('modid_funcion').value = f.id;
        document.getElementById('modnfuncion').value = f.nfuncion;
         document.getElementById('modmodulo').value = f.modulo;
        document.getElementById('moddescripcion').value = f.descripcion;
        document.getElementById('modestatus').value = f.id_estatus;
        document.getElementById('modalModificar').style.display = 'block';
    } else {
        alert(resultado.message);
    }
}

// Mostrar funciones con paginación
function mostrarPagina(pagina) {
    console.log("🔄 mostrarPagina llamada con página:", pagina);

    const tbody = document.querySelector('#tablaFunciones tbody');
    if (!tbody) {
        console.error("❌ tbody no encontrado con id 'tablaFunciones'");
        return;
    }

    tbody.innerHTML = '';

    const inicio = (pagina - 1) * registrosPorPagina;
    const fin = inicio + registrosPorPagina;

    const paginaDatos = datosFiltrados.slice(inicio, fin);
    console.log("📄 Mostrando registros del", inicio, "al", fin, "de", datosFiltrados.length);

    paginaDatos.forEach(funcion => {
        console.log("📝 Registro:", funcion); // Verifica que tenga estatus y demás datos
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${funcion.nfuncion}</td>
            <td>${funcion.modulo}</td>
            <td>${funcion.nestatus}</td>
            <td>
            <?php if (in_array('Ver Permiso', $permisos)): ?>
                <button onclick="verFuncion('${funcion.id}')">👁</button>
                <?php endif; ?>
                <?php if (in_array('Modificar Permiso', $permisos)): ?>
                <button onclick="modificarFuncion('${funcion.id}')">✏️</button>
                <?php endif; ?>
                <?php if (in_array('Cambiar Estatus del Permiso', $permisos)): ?>
                <button onclick="cambiarEstatus('${funcion.id}', '${funcion.estatus}')">
                    ${funcion.estatus === 'activo' ? '⛔' : '✅'}
                </button>
                <?php endif; ?>
            </td>
        `;
        tbody.appendChild(fila);
    });

    generarControlesPaginacion();
}

// Controles de paginación
function generarControlesPaginacion() {
    console.log("🔧 Generar controles de paginación");

    const contenedor = document.getElementById('paginacion');
    if (!contenedor) {
        console.error("❌ No se encontró el contenedor con id 'paginacion'");
        return;
    }

    contenedor.innerHTML = '';

    const totalPaginas = Math.ceil(datosFiltrados.length / registrosPorPagina);
    console.log("📊 Total de registros:", datosFiltrados.length);
    console.log("📑 Total de páginas:", totalPaginas);

    if (totalPaginas <= 1) {
        console.log("ℹ️ No se requieren controles de paginación (solo 1 página)");
        return;
    }

    if (paginaActual > 1) {
        const btnPrev = document.createElement('button');
        btnPrev.textContent = '« Anterior';
        btnPrev.onclick = () => {
            paginaActual--;
            mostrarPagina(paginaActual);
        };
        contenedor.appendChild(btnPrev);
    }

    for (let i = 1; i <= totalPaginas; i++) {
        const btn = document.createElement('button');
        btn.textContent = i;
        if (i === paginaActual) btn.disabled = true;
        btn.onclick = () => {
            paginaActual = i;
            mostrarPagina(i);
        };
        contenedor.appendChild(btn);
    }

    if (paginaActual < totalPaginas) {
        const btnNext = document.createElement('button');
        btnNext.textContent = 'Siguiente »';
        btnNext.onclick = () => {
            paginaActual++;
            mostrarPagina(paginaActual);
        };
        contenedor.appendChild(btnNext);
    }
}

async function actualizarTabla() {
    console.log('📦 Documento cargado, actualizando tabla...');

    const filtroNombre = document.getElementById('filtroNombre').value.toLowerCase();
    const filtroEstatus = document.getElementById('filtroEstatus').value;

    console.log('🔎 Filtro nombre:', filtroNombre);
    console.log('🔎 Filtro estatus:', filtroEstatus);

    const res = await fetch('../controlador/Funcion.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar' })
    });

    const resultado = await res.json();

    console.log('🗃 Datos obtenidos del backend:', resultado);

    if (!resultado.data || !Array.isArray(resultado.data)) {
        console.error('❌ Error: No se recibieron datos válidos del backend.');
        return;
    }

    // Filtrado con logs por registro
    datosFiltrados = resultado.data.filter(funcion => {
        const nombre = funcion.nfuncion?.toLowerCase() || '';
        const estatus = funcion.estatus?.toLowerCase() || '';
        const coincideNombre = nombre.includes(filtroNombre);
        const coincideEstatus = !filtroEstatus || estatus === filtroEstatus;

        console.log(`🧪 Evaluando: [${funcion.id}] ${nombre} | Estatus: ${estatus}`);
        console.log(`    ➤ Coincide nombre: ${coincideNombre}, Coincide estatus: ${coincideEstatus}`);

        return coincideNombre && coincideEstatus;
    });

    console.log('✅ Total datos filtrados:', datosFiltrados.length);

    paginaActual = 1;
    mostrarPagina(paginaActual);
}


// Inicializar
document.addEventListener('DOMContentLoaded', () => {
    console.log("📦 Documento cargado, actualizando tabla...");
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