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
    <title>Componentes</title>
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
        .pagination button { padding: 5px 10px; border: 1px solid #888; background: #fff; border-radius: 3px; cursor: pointer; }
        .pagination button.active, .pagination button:disabled { background: #888; color: #fff; cursor: default; }
        @media screen and (max-width: 768px) {
            .modal-content { width: 95%; margin: 10% auto; }
            .form-column { min-width: 100%; }
        }
    </style>
</head>
<body class="is-preload">
<div id="page-wrapper">
    <header id="header">
    
    </header>
    <?php require 'menu.php'; ?>
    <section id="main">
        <div class="container">
            <div class="content">
                <div class="container-principal">
                <?php if (in_array('Registrar Componente', $permisos)): ?>
                <button onclick="abrirModal()">Registrar</button>
                <?php endif; ?>

<!-- Modal Registro -->
<div id="modalRegistro" class="modal">
  <div class="modal-content">
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Componente</h2>

    <form id="formularioComponente" method="POST" action="procesar_componente.php">

      <div style="display: flex; flex-wrap: wrap; gap: 20px;">

        <!-- Datos tipo_componente -->
        <div style="flex: 1;">
          <div class="form-group">
            <label>Nombre Componente (Tipo):</label>
            <input type="text" id="ncomponente" name="ncomponente" required>
          </div>
          <div class="form-group">
            <label>Modelo:</label>
            <select id="id_modelo" name="id_modelo" required></select>
          </div>
          <div class="form-group">
            <label>Marca:</label>
            <select id="id_marca" name="id_marca" required></select>
          </div>
          <div class="form-group">
            <label>Categoría (Tipo):</label>
            <select id="id_tipo_categoria" name="id_tipo_categoria" required onchange="mostrarCamposTipo()">
              <option value="">Seleccione</option>
              <option value="1" id="electrico">Eléctrico</option>
              <option value="2" id="mecanico">Mecánico</option>
              <option value="3" id="refrigeracion">Refrigeración</option>
            </select>
          </div>
        </div>

        <!-- Datos componente físico -->
        <div style="flex: 1;">
          <div class="form-group">
            <label>Código Interno:</label>
            <input type="text" id="codigo_interno" name="codigo_interno" required>
          </div>
          <div class="form-group">
            <label>Serial:</label>
            <input type="text" id="serial" name="serial" required>
          </div>
          <div class="form-group">
            <label>Estado:</label>
            <select id="estado" name="estado" required>
              <option value="disponible">Disponible</option>
              <option value="asignado">Asignado</option>
              <option value="agotado">Agotado</option>
              <option value="dañado">Dañado</option>
              <option value="inactivo">Inactivo</option>
            </select>
          </div>
        </div>

      </div>

      <!-- Campos específicos según categoría -->
      <!-- Eléctrico -->
      <div id="tipo_electrico" class="campos-tipo" style="display: none;">
        <label>Voltaje:</label>
        <input type="text" id="voltaje_electrico" name="voltaje_electrico">
        <label>Potencia:</label>
        <input type="text" id="potencia" name="potencia">
        <label>Consumo:</label>
        <input type="text" id="consumo_electrico" name="consumo_electrico">
        <label>RPM:</label>
        <input type="text" id="rpm" name="rpm">
        <label>Frecuencia:</label>
        <input type="text" id="frecuencia" name="frecuencia">
      </div>

      <!-- Mecánico -->
      <div id="tipo_mecanico" class="campos-tipo" style="display: none;">
        <label>RVM:</label>
        <input type="text" id="rvm" name="rvm">
      </div>

      <!-- Refrigeración -->
      <div id="tipo_refrigeracion" class="campos-tipo" style="display: none;">
        <label>Voltaje:</label>
        <input type="text" id="voltaje_refrigeracion" name="voltaje_refrigeracion">
        <label>Consumo:</label>
        <input type="text" id="consumo_refrigeracion" name="consumo_refrigeracion">
        <label>BTU:</label>
        <input type="text" id="btu" name="btu">
      </div>

      <div class="form-buttons" style="margin-top:20px;">
        <button type="submit">Guardar</button>
        <button type="button" onclick="cerrarModal()">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Modificar -->
<div id="modalModificar" class="modal">
    <div class="modal-content">
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Modificar Componente</h2>

        <form id="formularioModificar">
            <input type="hidden" id="modid">
            <div style="display: flex; flex-wrap: wrap; gap: 20px;">
                <div style="flex: 1;">
                    <div class="form-group">
                        <label>Nombre:</label>
                        <input type="text" id="modncomponente" required>
                    </div>
                    <div class="form-group">
                        <label>Serial:</label>
                        <input type="text" id="modserial" required>
                    </div>
                    <div class="form-group">
                        <label>Modelo:</label>
                        <select id="modmodelo" required></select>
                    </div>
                    <div class="form-group">
                        <label>Marca:</label>
                        <select id="modmarca" required></select>
                    </div>
                </div>

                <div style="flex: 1;">
                    <div class="form-group">
                        <label>Tipo:</label>
                        <select id="modtipo" required onchange="mostrarCamposTipoMod()">
                            <option value="">Seleccione</option>
                            <option value="1">Eléctrico</option>
                            <option value="2">Mecánico</option>
                            <option value="3">Refrigeración</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Estatus:</label>
                        <select id="modestatus" required></select>
                    </div>

                    <div id="modtipo_electrico" class="campos-tipo" style="display: none;">
                        <label>Voltaje:</label><input type="text" id="modvoltaje">
                        <label>Amperaje:</label><input type="text" id="modamperaje">
                    </div>

                    <div id="modtipo_mecanico" class="campos-tipo" style="display: none;">
                        <label>Potencia:</label><input type="text" id="modpotencia">
                        <label>Torque:</label><input type="text" id="modtorque">
                    </div>

                    <div id="modtipo_refrigeracion" class="campos-tipo" style="display: none;">
                        <label>Tipo de Gas:</label><input type="text" id="modgas">
                        <label>Capacidad Frío:</label><input type="text" id="modcapacidad_frio">
                    </div>
                </div>
            </div>

            <div class="form-buttons">
                <button type="submit">Guardar</button>
                <button type="button" onclick="cerrarModalModificar()">Cancelar</button>
            </div>
        </form>
    </div>
</div>
<div id="modalVer" class="modal">
    <div class="modal-content">
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Ver Componente</h2>
        <div style="display: flex; flex-wrap: wrap; gap: 20px;">
            <div style="flex: 1;">
                <div class="form-group">
                    <label>ID:</label>
                    <input type="text" id="verid" disabled>
                </div>
                <div class="form-group">
                    <label>Nombre:</label>
                    <input type="text" id="verncomponente" disabled>
                </div>
                <div class="form-group">
                    <label>Serial:</label>
                    <input type="text" id="verserial" disabled>
                </div>
                <div class="form-group">
                    <label>Modelo:</label>
                    <input type="text" id="vermodelo" disabled>
                </div>
                <div class="form-group">
                    <label>Marca:</label>
                    <input type="text" id="vermarca" disabled>
                </div>
            </div>

            <div style="flex: 1;">
                <div class="form-group">
                    <label>Tipo:</label>
                    <input type="text" id="vertipo" disabled>
                </div>
                <div class="form-group">
                    <label>Estatus:</label>
                    <input type="text" id="verestatus" disabled>
                </div>

                <div id="vertipo_electrico" class="campos-tipo" style="display: none;">
                    <label>Voltaje:</label><input type="text" id="vervoltaje" disabled>
                    <label>Amperaje:</label><input type="text" id="veramperaje" disabled>
                </div>

                <div id="vertipo_mecanico" class="campos-tipo" style="display: none;">
                    <label>Potencia:</label><input type="text" id="verpotencia" disabled>
                    <label>Torque:</label><input type="text" id="vertorque" disabled>
                </div>

                <div id="vertipo_refrigeracion" class="campos-tipo" style="display: none;">
                    <label>Tipo de Gas:</label><input type="text" id="vergas" disabled>
                    <label>Capacidad Frío:</label><input type="text" id="vercapacidad_frio" disabled>
                </div>
            </div>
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
    <a href="../controlador/Reporte_Componente.php" target="_blank">
        <button type="button">
            <img src="images/pdf.png" height="40px" width="40px">
        </button>
    </a>
</div>
<!-- Tabla -->
<table id="tablaComponente">
    <thead>
        <tr>
            <th>Nombre</th>
            <th>Serial</th>
            <th>Modelo</th>
            <th>Marca</th>
            <th>Tipo</th>
            <th>Estatus</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
<!-- Paginación -->
<div id="paginacion" class="pagination"></div>

<script>
const modal = document.getElementById('modalRegistro');
const form = document.getElementById('formularioComponente');

// Paginación
let paginaActual = 1;
const elementosPorPagina = 10;
let totalPaginas = 1;
let componentesFiltradosGlobal = [];

function abrirModal() {
    form.reset();
    cargarSelects().then(() => {
        mostrarCamposTipo();
        modal.style.display = 'block';
    });
}

function cerrarModal() {
    modal.style.display = 'none';
    form.reset();
}

function cerrarModalVer() {
    document.getElementById('modalVer').style.display = 'none';
}

function cerrarModalModificar() {
    document.getElementById('modalModificar').style.display = 'none';
    document.getElementById('formularioModificar').reset();
}

// Cargar selects desde el backend
async function cargarSelects() {
    const [modelos, marcas, tipos, estatus] = await Promise.all([
        fetch('/CIEPEN/controlador/Modelos.php', { method: 'POST', body: JSON.stringify({ accion: 'listar' }), headers: { 'Content-Type': 'application/json' } }).then(r => r.json()),
        fetch('../controlador/Marcas.php', { method: 'POST', body: JSON.stringify({ accion: 'listar' }), headers: { 'Content-Type': 'application/json' } }).then(r => r.json()),
        fetch('../controlador/Tipo.php', { method: 'POST', body: JSON.stringify({ accion: 'listar' }), headers: { 'Content-Type': 'application/json' } }).then(r => r.json()),
        fetch('../controlador/Estatus.php', { method: 'POST', body: JSON.stringify({ accion: 'listar' }), headers: { 'Content-Type': 'application/json' } }).then(r => r.json())
    ]);

    llenarSelect('id_modelo', modelos.data, 'id', 'nmodelo');
    llenarSelect('id_marca', marcas.data, 'id', 'nmarca');
    llenarSelect('id_tipo', tipos.data, 'id_tipo', 'ntipo');
    // Estatus no está en el formulario de registro, solo en modificación y tabla.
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

// Guardar componente
form.addEventListener('submit', async function(e) {
    e.preventDefault();

    const tipoSeleccionado = document.getElementById('id_tipo').value;

    if (!tipoSeleccionado) {
        alert('Seleccione un tipo válido');
        return;
    }

    const datos = {
        accion: 'registrar',
        ncomponente: document.getElementById('ncomponente').value.trim(),
        serial: document.getElementById('serial').value.trim(),
        id_modelo: document.getElementById('id_modelo').value,
        id_marca: document.getElementById('id_marca').value,
        id_tipo: tipoSeleccionado,
    };

    // Campos opcionales según tipo
    if (tipoSeleccionado === "1") { // Eléctrico
        datos.voltaje = document.getElementById('voltaje_electrico').value.trim() || null;
        datos.potencia = document.getElementById('potencia').value.trim() || null;
        datos.consumo = document.getElementById('consumo_electrico').value.trim() || null;
        datos.rpm = document.getElementById('rpm').value.trim() || null;
        datos.frecuencia = document.getElementById('frecuencia').value.trim() || null;
    } else if (tipoSeleccionado === "2") { // Mecánico
        datos.rvm = document.getElementById('rvm').value.trim() || null;
    } else if (tipoSeleccionado === "3") { // Refrigeración
        datos.voltaje = document.getElementById('voltaje_refrigeracion').value.trim() || null;
        datos.consumo = document.getElementById('consumo_refrigeracion').value.trim() || null;
        datos.btu = document.getElementById('btu').value.trim() || null;
    }

    try {
        const res = await fetch('../controlador/Componente.php', {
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
        console.error('Error al guardar:', error);
        alert('Error al guardar el componente');
    }
});

async function actualizarTabla() {
    const res = await fetch('../controlador/Componente.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar' })
    });
    const resultado = await res.json();

    const tbody = document.querySelector('#tablaComponente tbody');
    tbody.innerHTML = '';

    if (resultado.success) {
        const filtroNombre = document.getElementById('filtroNombre')?.value.toLowerCase() || '';
        const filtroEstatus = document.getElementById('filtroEstatus')?.value.toLowerCase() || '';

        // Guardar los filtrados en variable global para paginar
        componentesFiltradosGlobal = resultado.data.filter(e => {
            const cumpleNombre = e.ncomponente.toLowerCase().includes(filtroNombre);
            const cumpleEstatus = !filtroEstatus || e.estatus.toLowerCase() === filtroEstatus;
            return cumpleNombre && cumpleEstatus;
        });

        totalPaginas = Math.ceil(componentesFiltradosGlobal.length / elementosPorPagina);
        if (paginaActual > totalPaginas) paginaActual = totalPaginas || 1;

        renderizarTablaPaginada();
        renderizarPaginacion();
    }
}

function renderizarTablaPaginada() {
    const tbody = document.querySelector('#tablaComponente tbody');
    tbody.innerHTML = '';
    const inicio = (paginaActual - 1) * elementosPorPagina;
    const fin = inicio + elementosPorPagina;
    const paginaDatos = componentesFiltradosGlobal.slice(inicio, fin);

    paginaDatos.forEach(e => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${e.ncomponente}</td>
            <td>${e.serial}</td>
            <td>${e.nmodelo}</td>
            <td>${e.nmarca}</td>
            <td>${e.ntipo}</td>
            <td>${e.estatus}</td>
            <td>
                <button onclick="verComponente('${e.id}')">👁</button>
                <button onclick="modificarComponente('${e.id}')">✏️</button>
                <button onclick="cambiarEstatus('${e.id}', '${e.estatus}')">
                    ${e.estatus.toLowerCase() === 'activo' ? '⛔' : '✅'}
                </button>
            </td>
        `;
        tbody.appendChild(fila);
    });
}

function renderizarPaginacion() {
    const pagDiv = document.getElementById('paginacion');
    pagDiv.innerHTML = '';

    if (totalPaginas <= 1) return;

    // Botón anterior
    const btnPrev = document.createElement('button');
    btnPrev.textContent = 'Anterior';
    btnPrev.disabled = paginaActual === 1;
    btnPrev.onclick = () => { paginaActual--; renderizarTablaPaginada(); renderizarPaginacion(); };
    pagDiv.appendChild(btnPrev);

    // Números de página (máximo 7 botones)
    let start = Math.max(1, paginaActual - 3);
    let end = Math.min(totalPaginas, paginaActual + 3);
    if (paginaActual <= 4) end = Math.min(7, totalPaginas);
    if (paginaActual > totalPaginas - 4) start = Math.max(1, totalPaginas - 6);

    for (let i = start; i <= end; i++) {
        const btn = document.createElement('button');
        btn.textContent = i;
        if (i === paginaActual) btn.classList.add('active');
        btn.disabled = i === paginaActual;
        btn.onclick = () => { paginaActual = i; renderizarTablaPaginada(); renderizarPaginacion(); };
        pagDiv.appendChild(btn);
    }

    // Botón siguiente
    const btnNext = document.createElement('button');
    btnNext.textContent = 'Siguiente';
    btnNext.disabled = paginaActual === totalPaginas;
    btnNext.onclick = () => { paginaActual++; renderizarTablaPaginada(); renderizarPaginacion(); };
    pagDiv.appendChild(btnNext);
}

function mostrarCamposTipo() {
    const tipo = document.getElementById("id_tipo").value;

    document.querySelectorAll('.campos-tipo').forEach(div => div.style.display = 'none');

    if (tipo === "1") {
        document.getElementById("tipo_electrico").style.display = "block";
    } else if (tipo === "2") {
        document.getElementById("tipo_mecanico").style.display = "block";
    } else if (tipo === "3") {
        document.getElementById("tipo_refrigeracion").style.display = "block";
    }
}

document.addEventListener('DOMContentLoaded', () => {
    actualizarTabla();
    // Paginación reactiva a filtros
    document.getElementById('filtroNombre').addEventListener('input', () => { paginaActual = 1; actualizarTabla(); });
    document.getElementById('filtroEstatus').addEventListener('change', () => { paginaActual = 1; actualizarTabla(); });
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