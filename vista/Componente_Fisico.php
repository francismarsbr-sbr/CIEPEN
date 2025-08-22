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
        /* Paginación */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 20px 0;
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
                <?php if (in_array('Registrar Componente', $permisos)): ?>
                <button onclick="abrirModal()">Registrar</button>
                <?php endif; ?>

<!-- Modal Registro -->
<div id="modalRegistro" class="modal">
  <div class="modal-content">
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Componente</h2>

    <form id="formularioComponenteFisico">
      <!-- Primera fila: Serial, Componente, Modelo -->
      <div class="form-row" style="display: flex; gap: 20px; margin-bottom: 15px;">
        <div class="form-group" style="flex: 1;">
          <label for="serial">Serial:</label>
          <input type="text" id="serial" name="serial" required>
        </div>
        <div class="form-group" style="flex: 1;">
          <label for="ncomponente">Componente:</label>
          <select id="ncomponente" name="ncomponente" required>
            <option value="">Seleccione...</option>
            <option value="bateria">Batería</option>
            <option value="resistencia">Resistencia</option>
            <option value="motor">Motor</option>
            <option value="compresor">Compresor</option>
            <option value="condensador">Condensador</option>
            <option value="reductor">Reductor</option>
          </select>
        </div>
        <div class="form-group" style="flex: 1;">
          <label for="id_modelo">Modelo:</label>
          <select id="id_modelo" name="id_modelo" required>
            <option value="">Seleccione...</option>
            <?php
            include_once '../modelo/conexion.php';
            $conn = Conexion::conectar();
            $query = "SELECT id, nmodelo FROM modelo";
            $result = pg_query($conn, $query);
            while ($row = pg_fetch_assoc($result)) {
              echo "<option value='" . $row['id'] . "'>" . $row['nmodelo'] . "</option>";
            }
            pg_free_result($result);
            ?>
          </select>
        </div>
      </div>

      <!-- Segunda fila: Marca, Categoría -->
      <div class="form-row" style="display: flex; gap: 20px; margin-bottom: 15px;">
        <div class="form-group" style="flex: 1;">
          <label for="id_marca">Marca:</label>
          <select id="id_marca" name="id_marca" required>
            <option value="">Seleccione...</option>
            <?php
            $query = "SELECT id, nmarca FROM marca";
            $result = pg_query($conn, $query);
            while ($row = pg_fetch_assoc($result)) {
              echo "<option value='" . $row['id'] . "'>" . $row['nmarca'] . "</option>";
            }
            pg_free_result($result);
            ?>
          </select>
        </div>
        <div class="form-group" style="flex: 1;">
          <label for="id_tipo">Categoría:</label>
          <select id="id_tipo" name="id_tipo" required onchange="mostrarCamposTipo()">
            <option value="">Seleccione</option>
            <option value="1" id="electrico">Eléctrico</option>
            <option value="2" id="mecanico">Mecánico</option>
            <option value="3" id="refrigeracion">Refrigeración</option>
          </select>
        </div>
      </div>

      <!-- Eléctrico -->
      <div id="tipo_electrico" class="campos-tipo" style="display: none;">
        <div class="form-row" style="display: flex; gap: 20px; margin-bottom: 15px;">
          <div class="form-group" style="flex: 1;">
            <label for="voltaje_electrico">Voltaje:</label>
            <input type="text" id="voltaje_electrico" name="voltaje_electrico">
          </div>
          <div class="form-group" style="flex: 1;">
            <label for="potencia">Potencia:</label>
            <input type="text" id="potencia" name="potencia">
          </div>
          <div class="form-group" style="flex: 1;">
            <label for="consumo_electrico">Consumo:</label>
            <input type="text" id="consumo_electrico" name="consumo_electrico">
          </div>
        </div>
        <div class="form-row" style="display: flex; gap: 20px; margin-bottom: 15px;">
          <div class="form-group" style="flex: 1;">
            <label for="rpm">RPM:</label>
            <input type="text" id="rpm" name="rpm">
          </div>
          <div class="form-group" style="flex: 1;">
            <label for="frecuencia">Frecuencia:</label>
            <input type="text" id="frecuencia" name="frecuencia">
          </div>
        </div>
      </div>

      <!-- Mecánico -->
      <div id="tipo_mecanico" class="campos-tipo" style="display: none;">
        <div class="form-row" style="display: flex; gap: 20px; margin-bottom: 15px;">
          <div class="form-group" style="flex: 1;">
            <label for="rvm">RVM:</label>
            <input type="text" id="rvm" name="rvm">
          </div>
        </div>
      </div>

      <!-- Refrigeración -->
      <div id="tipo_refrigeracion" class="campos-tipo" style="display: none;">
        <div class="form-row" style="display: flex; gap: 20px; margin-bottom: 15px;">
          <div class="form-group" style="flex: 1;">
            <label for="voltaje_refrigeracion">Voltaje:</label>
            <input type="text" id="voltaje_refrigeracion" name="voltaje_refrigeracion">
          </div>
          <div class="form-group" style="flex: 1;">
            <label for="consumo_refrigeracion">Consumo:</label>
            <input type="text" id="consumo_refrigeracion" name="consumo_refrigeracion">
          </div>
          <div class="form-group" style="flex: 1;">
            <label for="btu">BTU:</label>
            <input type="text" id="btu" name="btu">
          </div>
        </div>
      </div>

      <!-- Botones de acción -->
      <div class="form-buttons" style="text-align: center; margin-top: 20px;">
        <button type="submit" class="btn-registrar">Guardar</button>
        <button type="button" class="btn-registrar" onclick="cerrarModal()">Cancelar</button>
      </div>
    </form>
  </div>
</div>

    <!-- Mensaje de código generado -->
    <p id="codigoGenerado" style="margin-top: 20px; font-weight: bold; text-align: center; color: green; display:none;"></p>
  </div>
</div>
<!-- Modal Modificar -->
<div id="modalModificar" class="modal">
  <div class="modal-content">
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Modificar Componente</h2>

    <form id="formularioModificarComponenteFisico">
      <!-- Primera fila: ID (oculto), Serial, Código Interno, Componente -->
<div class="form-row" style="display: flex; gap: 20px; margin-bottom: 15px; align-items: flex-end;">
  
  <!-- Primera fila: ID, Serial, Código Interno, Componente -->
<div class="form-row" style="display: flex; gap: 20px; margin-bottom: 15px; align-items: flex-end;">
  
  <!-- ID del componente (solo lectura) -->
  <div class="form-group" style="flex: 1;">
    <label for="modid">ID:</label>
    <input type="text" id="modid" name="modid" readonly>
  </div>

  <!-- Serial -->
  <div class="form-group" style="flex: 1;">
    <label for="modserial">Serial:</label>
    <input type="text" id="modserial" name="modserial" required>
  </div>

  <!-- Código Interno (solo lectura) -->
  <div class="form-group" style="flex: 1;">
    <label for="modcodigo_interno">Código Interno:</label>
    <input type="text" id="modcodigo_interno" name="modcodigo_interno" readonly>
  </div>

  <!-- Nombre del Componente -->
  <div class="form-group" style="flex: 1;">
    <label for="modncomponente">Componente:</label>
    <select id="modncomponente" name="modncomponente" required>
      <option value="">Seleccione...</option>
      <option value="bateria">Batería</option>
      <option value="resistencia">Resistencia</option>
      <option value="motor">Motor</option>
      <option value="compresor">Compresor</option>
      <option value="condensador">Condensador</option>
      <option value="reductor">Reductor</option>
    </select>
  </div>
</div>
      <!-- Segunda fila: Modelo, Marca, Categoría -->
      <div class="form-row" style="display: flex; gap: 20px; margin-bottom: 15px;">
        <div class="form-group" style="flex: 1;">
          <label for="modid_modelo">Modelo:</label>
          <select id="modid_modelo" name="modid_modelo" required>
            <option value="">Seleccione...</option>
            <?php
            include_once '../modelo/conexion.php';
            $conn = Conexion::conectar();
            $query = "SELECT id, nmodelo FROM modelo";
            $result = pg_query($conn, $query);
            while ($row = pg_fetch_assoc($result)) {
              echo "<option value='" . $row['id'] . "'>" . $row['nmodelo'] . "</option>";
            }
            pg_free_result($result);
            ?>
          </select>
        </div>
        <div class="form-group" style="flex: 1;">
          <label for="modid_marca">Marca:</label>
          <select id="modid_marca" name="modid_marca" required>
            <option value="">Seleccione...</option>
            <?php
            $query = "SELECT id, nmarca FROM marca";
            $result = pg_query($conn, $query);
            while ($row = pg_fetch_assoc($result)) {
              echo "<option value='" . $row['id'] . "'>" . $row['nmarca'] . "</option>";
            }
            pg_free_result($result);
            ?>
          </select>
        </div>
        <div class="form-group" style="flex: 1;">
          <label for="modid_tipo">Categoría:</label>
          <select id="modid_tipo" name="modid_tipo" required onchange="mostrarCamposTipo()">
            <option value="">Seleccione</option>
            <option value="1" id="electrico">Eléctrico</option>
            <option value="2" id="mecanico">Mecánico</option>
            <option value="3" id="refrigeracion">Refrigeración</option>
          </select>
        </div>
      </div>

      <!-- Eléctrico -->
      <div id="modtipo_electrico" class="campos-tipo" style="display: none;">
        <div class="form-row" style="display: flex; gap: 20px; margin-bottom: 15px;">
          <div class="form-group" style="flex: 1;">
            <label for="modvoltaje_electrico">Voltaje:</label>
            <input type="text" id="modvoltaje_electrico" name="modvoltaje_electrico">
          </div>
          <div class="form-group" style="flex: 1;">
            <label for="modpotencia">Potencia:</label>
            <input type="text" id="modpotencia" name="modpotencia">
          </div>
          <div class="form-group" style="flex: 1;">
            <label for="modconsumo_electrico">Consumo:</label>
            <input type="text" id="modconsumo_electrico" name="modconsumo_electrico">
          </div>
        </div>
        <div class="form-row" style="display: flex; gap: 20px; margin-bottom: 15px;">
          <div class="form-group" style="flex: 1;">
            <label for="modrpm">RPM:</label>
            <input type="text" id="modrpm" name="modrpm">
          </div>
          <div class="form-group" style="flex: 1;">
            <label for="modfrecuencia">Frecuencia:</label>
            <input type="text" id="modfrecuencia" name="modfrecuencia">
          </div>
        </div>
      </div>

      <!-- Mecánico -->
      <div id="modtipo_mecanico" class="campos-tipo" style="display: none;">
        <div class="form-row" style="display: flex; gap: 20px; margin-bottom: 15px;">
          <div class="form-group" style="flex: 1;">
            <label for="modrvm">RVM:</label>
            <input type="text" id="modrvm" name="modrvm">
          </div>
        </div>
      </div>

      <!-- Refrigeración -->
      <div id="modtipo_refrigeracion" class="campos-tipo" style="display: none;">
        <div class="form-row" style="display: flex; gap: 20px; margin-bottom: 15px;">
          <div class="form-group" style="flex: 1;">
            <label for="modvoltaje_refrigeracion">Voltaje:</label>
            <input type="text" id="modvoltaje_refrigeracion" name="modvoltaje_refrigeracion">
          </div>
          <div class="form-group" style="flex: 1;">
            <label for="modconsumo_refrigeracion">Consumo:</label>
            <input type="text" id="modconsumo_refrigeracion" name="modconsumo_refrigeracion">
          </div>
          <div class="form-group" style="flex: 1;">
            <label for="modbtu">BTU:</label>
            <input type="text" id="modbtu" name="modbtu">
          </div>
        </div>
      </div>

      <!-- Botones de acción -->
      <div class="form-buttons" style="text-align: center; margin-top: 20px;">
        <button type="submit" class="btn-registrar">Guardar</button>
        <button type="button" class="btn-registrar" onclick="cerrarModalModificar()">Cancelar</button>
      </div>
    </form>
  </div>
</div>


    <p id="codigoGenerado" style="margin-top: 20px; font-weight: bold; text-align: center; color: green; display: none;"></p>
  </div>
</div>
   <!-- Contenedor del filtro y botón PDF -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; max-width: 1000px; margin-left: auto; margin-right: auto;">

    <!-- Filtro de búsqueda a la izquierda -->
    <div>
        <input
            type="text"
            id="filtroNombre"
            placeholder="Buscar por nombre..."
            oninput="actualizarTabla()"
            style="padding: 8px 12px; width: 250px; border: 1px solid #ccc; border-radius: 4px;"
        >
    </div>

    <!-- Botón PDF a la derecha -->
    <div>
        <a href="../controlador/Reporte_Componente.php" target="_blank" style="text-decoration: none;">
            <button type="button" style="background: none; border: none; cursor: pointer;">
                <img src="images/pdf.png" height="40px" width="40px" alt="Descargar PDF">
            </button>
        </a>
    </div>
</div>

<!-- Tabla centrada -->
<div style="display: flex; justify-content: center;">
    <table id="tablaComponente" style="width: 1000px; border-collapse: collapse; text-align: center;">
        <thead>
            <tr>
                <th>Código</th>
                <th>Componente</th>
                <th>Serial</th>
                <th>Estado</th>
                <th>Fecha de Registro</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>
<!-- Paginación -->
<div id="paginacion" class="pagination"></div>
	
<script>
const modalRegistro = document.getElementById('modalRegistro');
const formRegistro = document.getElementById('formularioComponenteFisico');

const modalModificar = document.getElementById('modalModificar');
const formModificar = document.getElementById('formularioModificarComponenteFisico');

// Parámetros de paginación
let paginaActual = 1;
const elementosPorPagina = 10;
let totalPaginas = 1;
let datosComponente = [];

function abrirModal() {
    formRegistro.reset();
    modalRegistro.style.display = 'block';
}

function cerrarModal() {
    modalRegistro.style.display = 'none';
    formRegistro.reset();
}

function abrirModalModificar() {
    modalModificar.style.display = 'block';
}

function cerrarModalModificar() {
    modalModificar.style.display = 'none';
    formModificar.reset();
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

async function modificarComponente(id) {
    try {
        const resComponente = await fetch('../controlador/Componente_Fisico.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ accion: 'obtener', id: id })
        });

        const resultadoComponente = await resComponente.json();

        if (resultadoComponente.success && resultadoComponente.data) {
            const c = resultadoComponente.data;

            abrirModalModificar(); // Asegura que el modal esté visible

            // Helper para evitar errores si falta un campo
            const setInputValue = (id, value) => {
                const el = document.getElementById(id);
                if (el) el.value = value || '';
                else console.warn(`Elemento con ID '${id}' no encontrado`);
            };

            setInputValue('modid', c.id);
            setInputValue('modserial', c.serial);
            setInputValue('modcodigo_interno', c.codigo_interno);
            setInputValue('modncomponente', c.ncomponente);
            setInputValue('modid_modelo', c.id_modelo);
            setInputValue('modid_marca', c.id_marca);
            setInputValue('modid_tipo', c.id_tipo);

        } else {
            alert('No se pudo obtener el componente: ' + (resultadoComponente.message || 'Error desconocido'));
        }
    } catch (error) {
        console.error('Error al cargar el componente:', error);
        alert('Error al cargar el componente: ' + error.message);
    }
}

// Función para renderizar la tabla con paginación
function renderizarTabla() {
    const tbody = document.querySelector('#tablaComponente tbody');
    tbody.innerHTML = '';

    const filtroNombre = document.getElementById('filtroNombre')?.value.toLowerCase() || '';
    let componentesFiltrados = datosComponente.filter(c => {
        const cumpleNombre = c.ncomponente?.toLowerCase().includes(filtroNombre);
        return cumpleNombre;
    });

    // Calcular paginación
    totalPaginas = Math.ceil(componentesFiltrados.length / elementosPorPagina);
    if (paginaActual > totalPaginas) paginaActual = totalPaginas || 1;
    const inicio = (paginaActual - 1) * elementosPorPagina;
    const fin = inicio + elementosPorPagina;
    const componentesPagina = componentesFiltrados.slice(inicio, fin);

    componentesPagina.forEach(c => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${c.codigo_interno || '-'}</td>
            <td>${c.ncomponente || '-'}</td>
            <td>${c.serial || '-'}</td>
            <td>${c.estado || '-'}</td>
            <td>${c.fecha_creacion || '-'}</td>
            <td><button onclick="modificarComponente('${c.id}')">✏️</button></td>
        `;
        tbody.appendChild(fila);
    });

    renderizarPaginacion(totalPaginas, paginaActual);
}

// Función para renderizar los botones de paginación
function renderizarPaginacion(total, actual) {
    const paginacionDiv = document.getElementById('paginacion');
    paginacionDiv.innerHTML = '';

    if (total <= 1) return;

    // Botón anterior
    const btnPrev = document.createElement('button');
    btnPrev.textContent = 'Anterior';
    btnPrev.disabled = actual === 1;
    btnPrev.onclick = () => { paginaActual--; renderizarTabla(); };
    paginacionDiv.appendChild(btnPrev);

    // Números de página (máximo 5 visibles)
    let inicio = Math.max(1, actual - 2);
    let fin = Math.min(total, actual + 2);

    if (actual <= 3) {
        fin = Math.min(5, total);
    }
    if (actual >= total - 2) {
        inicio = Math.max(1, total - 4);
    }

    if (inicio > 1) {
        let btn = document.createElement('button');
        btn.textContent = '1';
        btn.onclick = () => { paginaActual = 1; renderizarTabla(); };
        paginacionDiv.appendChild(btn);
        if (inicio > 2) {
            let span = document.createElement('span');
            span.textContent = '...';
            span.className = 'ellipsis';
            paginacionDiv.appendChild(span);
        }
    }

    for (let i = inicio; i <= fin; i++) {
        let btn = document.createElement('button');
        btn.textContent = i;
        if (i === actual) {
            btn.className = 'active';
            btn.disabled = true;
        } else {
            btn.onclick = () => { paginaActual = i; renderizarTabla(); };
        }
        paginacionDiv.appendChild(btn);
    }

    if (fin < total) {
        if (fin < total - 1) {
            let span = document.createElement('span');
            span.textContent = '...';
            span.className = 'ellipsis';
            paginacionDiv.appendChild(span);
        }
        let btn = document.createElement('button');
        btn.textContent = total;
        btn.onclick = () => { paginaActual = total; renderizarTabla(); };
        paginacionDiv.appendChild(btn);
    }

    // Botón siguiente
    const btnNext = document.createElement('button');
    btnNext.textContent = 'Siguiente';
    btnNext.disabled = actual === total;
    btnNext.onclick = () => { paginaActual++; renderizarTabla(); };
    paginacionDiv.appendChild(btnNext);
}

async function actualizarTabla() {
    try {
        const res = await fetch('../controlador/Componente_Fisico.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ accion: 'listar' })
        });

        const resultado = await res.json();
        //console.log("Resultado recibido:", resultado);

        if (!resultado.success || !resultado.data) {
            datosComponente = [];
            renderizarTabla();
            console.warn('No se pudo cargar la lista de componentes');
            return;
        }

        datosComponente = resultado.data;
        paginaActual = 1; // Reiniciar a la primera página al actualizar
        renderizarTabla();

    } catch (error) {
        console.error('Error al actualizar la tabla:', error);
        alert('Hubo un problema al cargar los componentes.');
    }
}

// Ejecutar tabla al cargar la página
window.addEventListener('DOMContentLoaded', actualizarTabla);

// Formulario de registro
document.addEventListener('DOMContentLoaded', () => {
    const formRegistro = document.getElementById('formularioComponenteFisico');

    if (formRegistro) {
        formRegistro.addEventListener('submit', async function (e) {
            e.preventDefault();

            const tipoCategoria = document.getElementById('id_tipo');
            const tipoSeleccionado = tipoCategoria ? tipoCategoria.value : "";

            const datos = {
                accion: 'registrar',
                serial: document.getElementById('serial')?.value.trim() || '',
                fecha_creacion: new Date().toISOString().slice(0, 10),
                ncomponente: document.getElementById('ncomponente')?.value.trim() || '',
                id_modelo: document.getElementById('id_modelo')?.value || '',
                id_marca: document.getElementById('id_marca')?.value || '',
                id_tipo: tipoSeleccionado
            };

            if (tipoSeleccionado === "1") {
                datos.voltaje = document.getElementById('voltaje_electrico')?.value.trim() || null;
                datos.potencia = document.getElementById('potencia')?.value.trim() || null;
                datos.consumo = document.getElementById('consumo_electrico')?.value.trim() || null;
                datos.rpm = document.getElementById('rpm')?.value.trim() || null;
                datos.frecuencia = document.getElementById('frecuencia')?.value.trim() || null;
            } else if (tipoSeleccionado === "2") {
                datos.rvm = document.getElementById('rvm')?.value.trim() || null;
            } else if (tipoSeleccionado === "3") {
                datos.voltaje = document.getElementById('voltaje_refrigeracion')?.value.trim() || null;
                datos.consumo = document.getElementById('consumo_refrigeracion')?.value.trim() || null;
                datos.btu = document.getElementById('btu')?.value.trim() || null;
            }

            try {
                const res = await fetch('../controlador/Componente_Fisico.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(datos)
                });

                const resultado = await res.json();

                alert(resultado.message);

                if (resultado.success) {
                    const inputCodigoInterno = document.getElementById('codigo_interno');
                    if (resultado.data?.codigo_interno && inputCodigoInterno) {
                        inputCodigoInterno.value = resultado.data.codigo_interno;
                    }

                    cerrarModal();
                    if (typeof actualizarTabla === 'function') {
                        actualizarTabla();
                    }
                }
            } catch (error) {
                console.error('Error al guardar el componente físico:', error);
                alert('Error al guardar el componente físico');
            }
        });
    }

    const formModificar = document.getElementById('formularioModificarComponenteFisico');

    if (formModificar) {
        formModificar.addEventListener('submit', async function (e) {
            e.preventDefault();

            const datosModificacion = {
                accion: 'modificar',
                id: parseInt(document.getElementById('modid')?.value || 0),
                serial: document.getElementById('modserial')?.value || '',
                codigo_interno: document.getElementById('modcodigo_interno')?.value || '',
                ncomponente: document.getElementById('modncomponente')?.value || '',
                id_modelo: parseInt(document.getElementById('modid_modelo')?.value || 0),
                id_marca: parseInt(document.getElementById('modid_marca')?.value || 0),
                id_tipo: parseInt(document.getElementById('modid_tipo')?.value || 0),
                voltaje_electrico: document.getElementById('modvoltaje_electrico')?.value || null,
                potencia: document.getElementById('modpotencia')?.value || null,
                consumo_electrico: document.getElementById('modconsumo_electrico')?.value || null,
                rpm: document.getElementById('modrpm')?.value || null,
                frecuencia: document.getElementById('modfrecuencia')?.value || null,
                rvm: document.getElementById('modrvm')?.value || null,
                voltaje_refrigeracion: document.getElementById('modvoltaje_refrigeracion')?.value || null,
                consumo_refrigeracion: document.getElementById('modconsumo_refrigeracion')?.value || null,
                btu: document.getElementById('modbtu')?.value || null
            };

            try {
                const res = await fetch('../controlador/Componente_Fisico.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(datosModificacion)
                });

                const resultado = await res.json();

                alert(resultado.message);

                if (resultado.success) {
                    cerrarModalModificar();
                    actualizarTabla();
                } else {
                    alert('Error al modificar el componente: ' + resultado.message);
                }
            } catch (error) {
                console.error('Error en la modificación:', error);
                alert('Error de conexión al modificar el componente.');
            }
        });
    }

    // Limpiar código interno si se cambia el tipo
    const selectTipo = document.getElementById('id_tipo_componente');
    const inputCodigoInterno = document.getElementById('codigo_interno');
    if (selectTipo && inputCodigoInterno) {
        selectTipo.addEventListener('change', () => {
            inputCodigoInterno.value = '';
        });
    }
});

// Ejecutar tabla al cargar la página
window.addEventListener('DOMContentLoaded', actualizarTabla);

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