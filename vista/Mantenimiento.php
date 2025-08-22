<?php
session_start();
if (!isset($_SESSION['nombre_usuario'])) {
    header('Location: ../index.php');
    exit();
}
include_once '../modelo/conexion.php';
$conn = Conexion::conectar();
 
// Obtener datos para los selects
$sql_equipos = "SELECT id, nequipo FROM equipo";
$sql_tipos = "SELECT id, ntmantenimiento FROM tipo_mantenimiento"; 

$equipos = pg_query($conn, $sql_equipos);
$tipos = pg_query($conn, $sql_tipos);

// Guardar los resultados en arrays para reutilizarlos
$equipos_array = array();
while($row = pg_fetch_assoc($equipos)) {
    $equipos_array[] = $row;
}
$tipos_array = array();
while($row = pg_fetch_assoc($tipos)) {
    $tipos_array[] = $row;
}
?>
<!DOCTYPE HTML>
<html>
<head>
    <title>Mantenimiento</title>
    <meta charset="utf-8" />
    <link rel="stylesheet" href="assets/css/main.css" />
    <link rel="stylesheet" href="assets/css/style.css" />
    <!-- Agregar FullCalendar CSS -->
    <link href='https://cdn.jsdelivr.net/npm/@fullcalendar/core@4.4.0/main.min.css' rel='stylesheet' />
    <link href='https://cdn.jsdelivr.net/npm/@fullcalendar/daygrid@4.4.0/main.min.css' rel='stylesheet' />
    <link href='https://cdn.jsdelivr.net/npm/@fullcalendar/timegrid@4.4.0/main.min.css' rel='stylesheet' />
    <style>
        #calendarioMantenimientos { 
            margin-top: 30px;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        /* Estilos para los filtros */
        .filtros-container {
            margin: 20px 0;
            padding: 15px;
            background: #f5f5f5;
            border-radius: 8px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filtro {
            flex: 1;
            min-width: 200px;
        }
        .filtro select, .filtro input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: white;
        }

        /* Ajuste para el select en la tabla */
        #tablaMantenimiento select  {
            min-width: 120px;
            width: auto;
            padding: 4px;
            background-color: white;
            color: black;
        }
  

        /* Contenedor de los radios */
label {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 16px;
  margin-right: 16px;
  cursor: pointer;
}

/* Estilizar el input radio */
input[type="radio"] {
  appearance: none;
  width: 18px;
  height: 18px;
  border: 2px solid #007BFF;
  border-radius: 50%;
  outline: none;
  cursor: pointer;
  position: relative;
  transition: 0.2s ease-in-out;
}

/* Relleno interno al seleccionar */
input[type="radio"]:checked::before {
  content: '';
  position: absolute;
  top: 4px;
  left: 4px;
  width: 8px;
  height: 8px;
  background: #007BFF;
  border-radius: 50%;
}

/* Mejorar accesibilidad visual al enfocar */
input[type="radio"]:focus {
  box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.3);
}

.modal {
    display: none; /* asumo que usas display:block para mostrar */
    position: fixed;
    z-index: 1050; /* encima de otros elementos */
    left: 0;
    top: 0;
    width: 100vw;
    height: 100vh;
    overflow: auto;
    background-color: rgba(0,0,0,0.5);
    padding: 1rem;
    box-sizing: border-box;
}

.modal-content {
    background-color: white;
    margin: auto;
    padding: 1.5rem;
    border-radius: 8px;
    max-width: 600px;
    width: 100%;
    box-sizing: border-box;
    box-shadow: 0 0 15px rgba(0,0,0,0.2);
}

/* Responsive ajustes */
@media screen and (max-width: 768px) {
    .modal-content {
        max-width: 100%;
        height: 90vh; /* opcional: que no sea demasiado alta */
        overflow-y: auto;
        margin: auto;
        padding: 1rem;
        border-radius: 0;
    }
}
        @media screen and (max-width: 768px) {
            .modal-content { width: 95%; margin: 10% auto; }
            .form-column { min-width: 100%; }
            .filtro { min-width: 100%; }
        }
        /* Paginación */
        .pagination {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            margin: 10px 0 0 0;
            gap: 4px;
            flex-wrap: wrap;
        }
        .pagination button, .pagination span {
            border: 1px solid #ccc;
            background: #fff;
            color: #333;
            padding: 4px 10px;
            margin: 0 2px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1em;
        }
        .pagination button[disabled], .pagination .active {
            background: #007BFF;
            color: #fff;
            border-color: #007BFF;
            cursor: default;
        }
        .pagination .active {
            font-weight: bold;
        }
    </style>
    <!-- Agregar FullCalendar JS -->
    <script src='https://cdn.jsdelivr.net/npm/@fullcalendar/core@4.4.0/main.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/@fullcalendar/daygrid@4.4.0/main.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/@fullcalendar/timegrid@4.4.0/main.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/@fullcalendar/interaction@4.4.0/main.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/@fullcalendar/core@4.4.0/locales/es.js'></script>
</head>
<body class="is-preload">
<div id="page-wrapper">
    <header id="header">
        <div class="logo container">
            <div>
                <h1><a>Gestionar Mantenimientos</a></h1>
            </div>
        </div>
    </header>
    <?php require 'menu.php'; ?>
    <section id="main">
        <div class="container">
            <div class="content">
                <div class="container-principal">
                     <?php if (in_array('Solicitar Mantenimiento', $permisos)): ?>
                <button onclick="abrirModal()">Solicitar</button>
                <?php endif; ?>
                   <!-- Contenedor principal -->
<div style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
    <!-- Filtros -->
    <div class="filtros-container" style="display: flex; gap: 10px;">
        <div class="filtro">
            <select id="filtroEquipo" onchange="aplicarFiltros()">
                <option value="">Todos los equipos</option>
                <?php foreach($equipos_array as $row): ?>
                    <option value="<?php echo $row['nequipo']; ?>"><?php echo $row['nequipo']; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filtro">
            <select id="filtroTipoMantenimiento" onchange="aplicarFiltros()">
                <option value="">Todos los tipos</option>
                <?php foreach($tipos_array as $row): ?>
                    <option value="<?php echo $row['ntmantenimiento']; ?>"><?php echo $row['ntmantenimiento']; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filtro">
            <select id="filtroEstatus" onchange="aplicarFiltros()">
                <option value="">Todos los estados</option>
                <option value="pendiente">Pendiente</option>
                <option value="en espera">En espera</option>
                <option value="procesado">Procesado</option>
            </select>
        </div>
    </div>

    <!-- Botón PDF -->
    <a href="../controlador/Reporte_Mantenimiento.php" target="_blank" style="display: flex; align-items: center;">
        <button type="button" style="border: none; background: none; cursor: pointer;">
            <img src="images/pdf.png" height="40px" width="40px" alt="PDF">
        </button>
    </a>
</div>

                  

                    <!-- Modal Registro -->
<!-- Modal Registro -->
<div id="modalRegistro" class="modal">
  <div class="modal-content">
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Mantenimiento</h2>
    <form id="formularioMantenimiento">
      <div class="form-row">
        <div class="form-column">
          <div class="form-group">
            <label for="id_equipo">Equipo:</label>
            <select id="id_equipo" name="id_equipo" required>
              <option value="">Seleccione...</option>
              <?php foreach($equipos_array as $row): ?>
                <option value="<?php echo $row['id']; ?>"><?php echo $row['nequipo']; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="id_tipo_mantenimiento">Tipo de Mantenimiento:</label>
            <select id="id_tipo_mantenimiento" name="id_tipo_mantenimiento" required>
              <option value="">Seleccione...</option>
              <?php foreach($tipos_array as $row): ?>
                <option value="<?php echo $row['id']; ?>"><?php echo $row['ntmantenimiento']; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group" id="justificacionContainer" style="display: none;">
            <label for="justificacion">Justificación:</label>
            <textarea id="justificacion" name="justificacion" rows="4" placeholder="Explique por qué solicita el mantenimiento antes de tiempo..."></textarea>
          </div>
          <div class="form-group">
            <label for="id_incidencia">Incidencia:</label>
            <select id="id_incidencia" name="id_incidencia" required>
              <option value="">Seleccione...</option>
              <?php
              include_once '../modelo/conexion.php';
              $conn = Conexion::conectar();
              $query = "SELECT id, nincidencia FROM incidencia";
              $result = pg_query($conn, $query);
              while ($row = pg_fetch_assoc($result)) {
                echo "<option value='" . $row['id'] . "'>" . $row['nincidencia'] . "</option>";
              }
              pg_free_result($result);
              ?>
            </select>
          </div>
        </div>

        <div class="form-column">
          <div class="form-group">
            <label for="fecha">Fecha:</label>
            <input type="date" id="fecha" name="fecha" required>
          </div>
          <div class="form-group">
            <label for="observaciones">Observaciones:</label>
            <textarea id="observaciones" name="observaciones" rows="8"></textarea>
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
                    <div id="modalVer" class="modal">
                        <div class="modal-content">
                        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Ver Mantenimiento</h2>

                            <form id="formularioModificar">
                                <input type="hidden" id="verid" name="verid" readonly>
                                 <div class="form-group">
                                    <label>Equipo:</label>
                                    <input type="text" id="verequipo" name="verequipo" required readonly>
                                </div>
                                <div class="form-group">
                                    <label>Tipo de Mantenimiento:</label>
                                    <input type="text" id="verid_tipo_mantenimiento" name="verid_tipo_mantenimiento" required readonly>
                                </div>
                                <div class="form-group">
                                    <label>Justificacion:</label>
                                    <input type="text" id="verjustificacion" name="verjustificacion" required readonly>
                                </div>
                                <div class="form-group">
                                    <label>Incidencia:</label>
                                    <input type="text" id="verincidencia" name="verincidencia" required readonly>
                                </div>
                                <div class="form-group">
                                    <label>Fecha:</label>
                                    <input type="text" id="verfecha" name="verfecha" required readonly>
                                </div>
                                <div class="form-group">
                                    <label>Observaciones:</label>
                                    <textarea id="verobservaciones" name="verobservaciones" rows="4" readonly></textarea>
                                </div>
                            </form>
                            <div class="modal-header">
                            <h2>Detalles del Mantenimiento</h2>
                         <span class="close-button" onclick="cerrarModalVer()">&times;</span>
                    </div>
                    <div class="modal-body" id="detallesMantenimientoContent">
                         <p>Cargando detalles...</p> 
                     </div>
                    <div class="modal-footer">
              <button type="button" class="btn btn-secondary" onclick="cerrarModalVer()">Cerrar</button>
                </div>
                        </div>
                    </div>

                   <div id="modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Detalles del Mantenimiento</h2>
            <span class="close-button" onclick="cerrarModalVer()">&times;</span>
        </div>
        <div class="modal-body" id="detallesMantenimientoContent">
            <p>Cargando detalles...</p> 
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="cerrarModalVer()">Cerrar</button>
        </div>
    </div>
</div>
                     <!-- Modal En espera -->
    <div id="modalSolicitudRecursos" class="modal">
    <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Solicitud de Recursos para Mantenimiento</h2>

        <form id="formularioRecursosRequeridos">
            <input type="hidden" id="idMantenimientoModal" name="idMantenimiento">
            
            <div class="form-group">
                <label>Mantenimiento ID:</label>
                <input type="text" id="id" disabled>
            </div>
            <div class="form-group">
                <label>Equipo:</label>
                <input type="text" id="id_equipo" disabled>
            </div>
            <div class="form-group">
                <label>Fecha Mantenimiento:</label>
                <input type="text" id="fecha" disabled>
            </div>
            <div class="form-group">
                <label>Tipo de Mantenimiento:</label>
                <input type="text" id="tipo" disabled>
            </div>

            <hr>

            <h5>Recursos Requeridos:</h5>
            <div class="form-group">
          <label>Tipo de recurso:</label>
         <label><input type="radio" name="tipoSeleccionado" value="repuesto" checked> Repuesto</label>
         <label><input type="radio" name="tipoSeleccionado" value="consumible"> Consumible</label>
        </div>

            <div id="recursosContainer">
                </div>
            <button type="button" class="btn btn-info mt-2" id="addRecursoBtn">
                <i class="fas fa-plus"></i> Añadir Recurso
            </button>

            <div class="form-group mt-3">
                <label for="observacionesSolicitud">Observaciones Adicionales:</label>
                <textarea id="observacionesSolicitud" name="observaciones" rows="3"></textarea>
            </div>

            <div class="form-group">
                <label for="prioridadSolicitud">Prioridad de la Solicitud:</label>
                <select id="prioridadSolicitud" name="prioridad">
                    <option value="baja">Baja</option>
                    <option value="media" selected>Media</option>
                    <option value="alta">Alta</option>
                    <option value="urgente">Urgente</option>
                </select>
            </div>
            <div class="form-group">
                <label for="fechaLimiteSolicitud">Fecha Límite Requerida (Opcional):</label>
                <input type="date" id="fechaLimiteSolicitud" name="fecha_limite">
            </div>
            
            <div class="form-buttons">
                <button type="submit" id="btnEnviarSolicitud">Guardar Solicitud y PDF</button>
                <button type="button" id="btnCancelarSolicitud" onclick="cerrarModalSolicitudRecursos()">Cancelar</button>
            </div>
        </form>
    </div>
</div>
                     <!-- Modal Procesar -->

<div id="modalProcesarMantenimiento" class="modal">
  <div class="modal-content">
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">
      Procesar Mantenimiento y Asignar Recursos
    </h2>

    <form id="formularioProcesarMantenimiento">
      <input type="hidden" id="idMantenimientoProcesar" name="idMantenimiento" />

      <div class="form-group">
        <label>Mantenimiento ID:</label>
        <input type="text" id="infoProcesarId" disabled />
      </div>
      <div class="form-group">
        <label>Equipo:</label>
        <input type="text" id="infoProcesarEquipo" disabled />
      </div>
      <div class="form-group">
        <label>Fecha Mantenimiento:</label>
        <input type="text" id="infoProcesarFecha" disabled />
      </div>
      <div class="form-group">
        <label>Tipo de Mantenimiento:</label>
        <input type="text" id="infoProcesarTipo" disabled />
      </div>

      <hr />

      <h5>Seleccionar Recursos Disponibles:</h5>
      <div class="form-group">
        <label>Tipo de recurso:</label>
        <label><input type="radio" name="tipoSeleccionadoProcesar" value="repuesto" checked /> Repuesto</label>
        <label><input type="radio" name="tipoSeleccionadoProcesar" value="consumible" /> Consumible</label>
      </div>

      <div id="recursosDisponiblesContainer"></div>

      <button type="button" class="btn btn-info mt-2" id="addRecursoProcesarBtn">
        <i class="fas fa-plus"></i> Añadir Recurso
      </button>

      <div class="form-buttons mt-4">
        <button type="submit" class="btn btn-success" id="btnProcesarMantenimiento">
          Procesar Mantenimiento
        </button>
        <button type="button" class="btn btn-secondary" onclick="cerrarModalProcesarMantenimiento()">
          Cancelar
        </button>
      </div>
    </form>
  </div>
</div>

                    

                    <!-- Tabla -->
                    <table id="tablaMantenimiento">
                        <thead>
                            <tr>
                                <th>Equipo</th>
                                <th>Tipo Mantenimiento</th>
                                <th>Fecha</th>
                                <th>Estatus</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                    <div id="tablaMantenimientoPagination" class="pagination"></div>
                    <!-- Calendario -->
                    <div id="calendarioMantenimientos"></div>  
                  
                    <script>
                      const permisos = <?php echo json_encode($permisos); ?>;
const modal = document.getElementById('modalRegistro');
const modalModificar = document.getElementById('modalModificar');
const modalSolicitudRecursos = document.getElementById('modalSolicitudRecursos');
const modalProcesarMantenimiento = document.getElementById('modalProcesarMantenimiento');
const form = document.getElementById('formularioMantenimiento');
const modalVer = document.getElementById('modalVer');
const detallesMantenimientoContent = document.getElementById('detallesMantenimientoContent');

// --- PAGINACIÓN ---
let tablaMantenimientoData = []; // Todos los datos de la tabla
let tablaMantenimientoCurrentPage = 1;
const tablaMantenimientoRowsPerPage = 10; // Cambia aquí la cantidad de filas por página

function renderTablaMantenimientoPage(page) {
    const tbody = document.querySelector('#tablaMantenimiento tbody');
    tbody.innerHTML = '';
    const start = (page - 1) * tablaMantenimientoRowsPerPage;
    const end = start + tablaMantenimientoRowsPerPage;
    const pageData = tablaMantenimientoData.slice(start, end);

    pageData.forEach(m => {
        const isDisabled = m.estatus_mant === 'procesado' ? 'disabled' : '';

        // Generar las opciones del select según el estado actual
        let options = '';

        if (m.estatus_mant === 'pendiente') {
            options += `<option value="pendiente" selected>Pendiente</option>`;
            options += `<option value="en espera">En espera</option>`;
            options += `<option value="procesado">Procesado</option>`;
        } else if (m.estatus_mant === 'en espera') {
            options += `<option value="en espera" selected>En espera</option>`;
            options += `<option value="procesado">Procesado</option>`;
        } else if (m.estatus_mant === 'procesado') {
            options += `<option value="procesado" selected>Procesado</option>`;
        }

        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${m.nequipo}</td>
            <td>${m.ntipo_mantenimiento}</td>
            <td>${m.fecha}</td>
            <td>
                ${
                    permisos.includes('Cambiar estatus del Mantenimiento') ?
                    `<select class="estatus-select"
                             data-id="${m.id}"
                             data-original-value="${m.estatus_mant}"
                             ${isDisabled}>
                        ${options}
                    </select>` : m.estatus_mant
                }
            </td>
            <td>
                ${permisos.includes('Ver Mantenimiento') ? `<button onclick="verMantenimiento('${m.id}')">👁</button>` : ''}
                ${permisos.includes('Modificar Mantenimiento') ? `<button onclick="modificarMantenimiento('${m.id}')">✏️</button>` : ''}
            </td>
        `;
        tbody.appendChild(fila);
    });

    agregarValidacionSelects();
    aplicarFiltros();
    renderTablaMantenimientoPagination();
}

function renderTablaMantenimientoPagination() {
    const pagDiv = document.getElementById('tablaMantenimientoPagination');
    pagDiv.innerHTML = '';
    const totalRows = tablaMantenimientoData.length;
    const totalPages = Math.ceil(totalRows / tablaMantenimientoRowsPerPage);

    if (totalPages <= 1) {
        pagDiv.style.display = 'none';
        return;
    }
    pagDiv.style.display = 'flex';

    // Botón anterior
    const prevBtn = document.createElement('button');
    prevBtn.textContent = '«';
    prevBtn.disabled = tablaMantenimientoCurrentPage === 1;
    prevBtn.onclick = () => {
        if (tablaMantenimientoCurrentPage > 1) {
            tablaMantenimientoCurrentPage--;
            renderTablaMantenimientoPage(tablaMantenimientoCurrentPage);
        }
    };
    pagDiv.appendChild(prevBtn);

    // Números de página
    for (let i = 1; i <= totalPages; i++) {
        const pageBtn = document.createElement('button');
        pageBtn.textContent = i;
        if (i === tablaMantenimientoCurrentPage) {
            pageBtn.classList.add('active');
            pageBtn.disabled = true;
        }
        pageBtn.onclick = () => {
            tablaMantenimientoCurrentPage = i;
            renderTablaMantenimientoPage(tablaMantenimientoCurrentPage);
        };
        pagDiv.appendChild(pageBtn);
    }

    // Botón siguiente
    const nextBtn = document.createElement('button');
    nextBtn.textContent = '»';
    nextBtn.disabled = tablaMantenimientoCurrentPage === totalPages;
    nextBtn.onclick = () => {
        if (tablaMantenimientoCurrentPage < totalPages) {
            tablaMantenimientoCurrentPage++;
            renderTablaMantenimientoPage(tablaMantenimientoCurrentPage);
        }
    };
    pagDiv.appendChild(nextBtn);
}

// --- FIN PAGINACIÓN ---

function abrirModal() {
    modal.style.display = 'block';
    form.reset();
}

function cerrarModal() {
    modal.style.display = 'none';
    form.reset();
}

function cerrarModalVer() {
    console.log("Intentando cerrar el modal 'modalVer'..."); // Mensaje útil para depuración

    const modal = document.getElementById('modalVer');
    if (modal) {
        modal.style.display = 'none'; // Oculta el modal
        
        // Opcional: Limpiar el contenido si es necesario cada vez que se cierra.
        // Esto evita que se muestre contenido viejo si abres el modal para otro elemento.
        const detallesContent = document.getElementById('detallesMantenimientoContent');
        if (detallesContent) {
            detallesContent.innerHTML = '<p>Cargando detalles...</p>'; // Vuelve al estado inicial
        }
    } else {
        console.error("Error: El elemento con ID 'modalVer' no fue encontrado.");
    }
}


function cerrarModalModificar() {
    modalModificar.style.display = 'none';
    document.getElementById('formularioModificar').reset();
}
function cerrarSolicitudRecursos() {
    modalSolicitudRecursos.style.display = 'none';
    document.getElementById('formularioRecursosRequeridos').reset();
    document.getElementById('recursosContainer').innerHTML = '';
}
function cerrarModalProcesarMantenimiento() {
    document.getElementById('modalProcesarMantenimiento').style.display = 'none'; // Corregido el ID
    document.getElementById('formularioProcesarMantenimiento').reset();
    document.getElementById('recursosDisponiblesContainer').innerHTML = ''; // Corregido el ID aquí también
}

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formularioMantenimiento');
    const tipoMantenimientoSelect = document.getElementById('id_tipo_mantenimiento');
    const justificacionContainer = document.getElementById('justificacionContainer');
    const justificacion = document.getElementById('justificacion');
    const idIncidencia = document.getElementById('id_incidencia');

    tipoMantenimientoSelect.addEventListener('change', function () {
        const tipo = this.options[this.selectedIndex].text.toLowerCase();
        if (tipo.includes('preventivo')) {
            const confirmar = confirm("Está generando un mantenimiento preventivo antes del tiempo límite de uso del equipo. ¿Desea continuar?");
            if (confirmar) {
                justificacionContainer.style.display = 'block';
            } else {
                this.value = "";
                justificacionContainer.style.display = 'none';
            }
        } else {
            justificacionContainer.style.display = 'none';
        }

        if (tipo.includes('correctivo')) {
            idIncidencia.required = true;
        } else {
            idIncidencia.disabled = true;
        }
    });

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        // Construimos un objeto con los datos del formulario
        const dataToSend = {
            accion: 'registrar',
            id_equipo: form.id_equipo.value,
            id_tipo_mantenimiento: form.id_tipo_mantenimiento.value,
            fecha: form.fecha.value,
            observaciones: form.observaciones.value,
            id_incidencia: form.id_incidencia.value || null,
            justificacion: form.justificacion.value || null
        };

        // Enviar JSON
        try {
            const res = await fetch('../controlador/Mantenimiento.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'  // Muy importante para JSON
                },
                body: JSON.stringify(dataToSend)
            });

            const resultado = await res.json();
            alert(resultado.message);

            if (resultado.success) {
                cerrarModal();
                actualizarTabla();
                calendar?.refetchEvents?.();
            }
        } catch (error) {
            console.error('Error en la solicitud:', error);
            alert('Error al enviar los datos.');
        }
    });
});


async function actualizarTabla() {
    const res = await fetch('../controlador/Mantenimiento.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar' })
    });

    const resultado = await res.json();

    if (resultado.success) {
        tablaMantenimientoData = resultado.data;
        tablaMantenimientoCurrentPage = 1;
        renderTablaMantenimientoPage(tablaMantenimientoCurrentPage);
    } else {
        console.error("Error cargando datos:", resultado.message);
        // Limpiar tabla y paginación si hay error
        document.querySelector('#tablaMantenimiento tbody').innerHTML = '';
        document.getElementById('tablaMantenimientoPagination').innerHTML = '';
    }
}

// 👉 Lógica para evitar cambios no permitidos en estatus
function agregarValidacionSelects() {
    document.querySelectorAll('.estatus-select').forEach(select => {
        const original = select.dataset.originalValue;

        select.addEventListener('change', function () {
            if (original === 'en espera' && this.value === 'pendiente') {
                alert('No puedes volver a cambiar el estado a "pendiente" una vez que ha sido cambiado a "en espera".');
                this.value = original; // Revertir
            }

            if (original === 'procesado' && this.value !== 'procesado') {
                alert('No puedes modificar el estatus una vez que está "procesado".');
                this.value = original;
            }
        });
    });
}



// Listener para detectar cambios en selects de estatus
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('estatus-select')) {
        const select = e.target;
        const id = select.dataset.id;
        const estatus = select.value;
        const tipoMantenimiento = select.dataset.tipo;
        const fecha = select.dataset.fecha;
        const idEquipo = select.dataset.idEquipo;
        const idTipoMantenimiento = select.dataset.idTipoMantenimiento;

        // Aquí debug
        console.log("Actualizar estatus", {id, estatus, tipoMantenimiento, fecha, idEquipo, idTipoMantenimiento});

        actualizarEstatus(id, estatus, tipoMantenimiento, fecha, idEquipo, idTipoMantenimiento);
    }
});

// Función actualizar estatus con control de errores y mensajes
async function actualizarEstatus(idMantenimiento, estatus, tipoMantenimiento, fechaMantenimiento, idEquipo, idTipoMantenimiento, nombreEquipo, serialEquipo) {
    // Primero, recupera la información completa del mantenimiento para el modal,
    // ya que `obtenerMantenimientoPorId` te da más detalles como nombre del equipo y serial.
    // Esto es importante para el modal de procesamiento.
    let datosMantenimientoCompletos = {};
    try {
        console.log("Intentando obtener datos para idMantenimiento:", idMantenimiento);
        const resMantenimiento = await fetch('../controlador/Mantenimiento.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                accion: 'obtenerMantenimientoPorId', // Asegúrate de tener esta acción en tu Mantenimiento.php
                id: idMantenimiento
            })
        });
        const dataMantenimiento = await resMantenimiento.json();
        if (dataMantenimiento.success && dataMantenimiento.data) {
            datosMantenimientoCompletos = dataMantenimiento.data;
        } else {
            console.error("Error al obtener datos completos del mantenimiento:", dataMantenimiento.message);
            alert("No se pudo obtener la información completa del mantenimiento.");
            // Revertir el select si no se pudo obtener la info para el modal
            const selectElement = document.querySelector(`select.estatus-select[data-id="${idMantenimiento}"]`);
            if (selectElement) {
                selectElement.value = selectElement.dataset.originalValue; // Vuelve al valor original
            }
            return;
        }
    } catch (error) {
        console.error("Error de conexión al obtener datos del mantenimiento:", error);
        alert("Error de conexión al obtener la información del mantenimiento.");
        const selectElement = document.querySelector(`select.estatus-select[data-id="${idMantenimiento}"]`);
        if (selectElement) {
            selectElement.value = selectElement.dataset.originalValue;
        }
        return;
    }


    if (estatus === 'en espera') {
        // La actualización del estatus a 'en espera' se hará DENTRO de la función
        // que maneja el submit del modal de solicitud de recursos.
        const solicitudExitosa = await mostrarModalSolicitudRecursos(
            idMantenimiento,
            datosMantenimientoCompletos.nombre_tipo_mantenimiento, // Usar nombre completo del tipo de mantenimiento
            datosMantenimientoCompletos.fecha,
            datosMantenimientoCompletos.nequipo,
            datosMantenimientoCompletos.id_tipo_mantenimiento,
            datosMantenimientoCompletos.nequipo, // Pasar nombre del equipo
            datosMantenimientoCompletos.serial // Pasar serial del equipo
        );

        if (!solicitudExitosa) {
            const selectElement = document.querySelector(`select.estatus-select[data-id="${idMantenimiento}"]`);
            if (selectElement) {
                // Revertir a 'pendiente' si se cancela o falla la solicitud
                selectElement.value = selectElement.dataset.originalValue;
            }
            console.log("Solicitud de recursos cancelada o fallida, estatus no se actualizó en backend.");
            return;
        }
        // Si solicitudExitosa es true, el backend ya actualizó el estatus a 'en_espera'
        // y el formularioRecursosRequeridos (dentro del modal) ya llamó a actualizarTabla().
        return;
    } else if (estatus === 'procesado') {
        // Si el estatus es 'procesado', ABRE el modal de procesamiento.
        // La actualización real del estatus y los recursos se hará al hacer submit en ESE modal.
        await abrirModalProcesarMantenimiento(datosMantenimientoCompletos); // Pasa los datos completos
        return; // No hagas el fetch aquí, lo hará el formularioProcesarMantenimiento
    }

    // Si el estatus no es 'en_espera' ni 'procesado' (ej. 'cancelado' o si vuelves a 'pendiente'),
    // entonces procedemos con la actualización normal del estatus en el backend.
    try {
        const res = await fetch('../controlador/Mantenimiento.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                accion: 'actualizarEstatus', // Esta acción SOLO cambia el estatus sin lógica de recursos
                id: idMantenimiento,
                estatus: estatus
            })
        });

        const data = await res.json();

        if (data.success) {
            console.log("Estatus actualizado correctamente");
            await actualizarTabla();
            if (window.calendar) {
                calendar.refetchEvents();
            }
        } else {
            alert("Error al actualizar estatus: " + data.message);
            // Revertir el select si hay un error en el backend
            const selectElement = document.querySelector(`select.estatus-select[data-id="${idMantenimiento}"]`);
            if (selectElement) {
                selectElement.value = selectElement.dataset.originalValue;
            }
        }
    } catch (error) {
        alert("Error de conexión al actualizar estatus");
        console.error("Error actualizarEstatus:", error);
        const selectElement = document.querySelector(`select.estatus-select[data-id="${idMantenimiento}"]`);
        if (selectElement) {
            selectElement.value = selectElement.dataset.originalValue;
        }
    }
}


function aplicarFiltros() {
    const filtroEquipo = document.getElementById('filtroEquipo').value.toLowerCase();
    const filtroTipo = document.getElementById('filtroTipoMantenimiento').value.toLowerCase();
    const filtroEstatus = document.getElementById('filtroEstatus').value.toLowerCase();

    // PAGINACIÓN: Solo filtrar los datos de la página actual
    const tbody = document.querySelector('#tablaMantenimiento tbody');
    const filas = Array.from(tbody.querySelectorAll('tr'));

    filas.forEach(fila => {
        const equipo = fila.cells[0].textContent.toLowerCase();
        const tipo = fila.cells[1].textContent.toLowerCase();
        const estatus = fila.cells[3].querySelector('select')?.value.toLowerCase() || fila.cells[3].textContent.toLowerCase();

        const coincideEquipo = !filtroEquipo || equipo.includes(filtroEquipo);
        const coincideTipo = !filtroTipo || tipo.includes(filtroTipo);
        const coincideEstatus = !filtroEstatus || estatus === filtroEstatus;

        fila.style.display = coincideEquipo && coincideTipo && coincideEstatus ? '' : 'none';
    });
}



async function verMantenimiento(id) {
    const res = await fetch(`../controlador/Mantenimiento.php?id=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const m = resultado.data;
        document.getElementById('verid').value = m.id;
        document.getElementById('verequipo').value = m.nequipo;
        document.getElementById('vertipo_mantenimiento').value = m.ntipo_mantenimiento;
        document.getElementById('verfecha').value = m.fecha;
        document.getElementById('verobservaciones').value = m.observaciones;
        document.getElementById('modalVer').style.display = 'block';
    }
}

async function modificarMantenimiento(id) {
    const res = await fetch(`../controlador/Mantenimiento.php?id=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const m = resultado.data;
        document.getElementById('modid').value = m.id;
        document.getElementById('modequipo').value = m.id_equipo;
        document.getElementById('modtipo_mantenimiento').value = m.id_tipo_mantenimiento;
        document.getElementById('modfecha').value = m.fecha;
        document.getElementById('modobservaciones').value = m.observaciones;
        modalModificar.style.display = 'block';
    }
}

document.getElementById('formularioModificar').addEventListener('submit', async function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    formData.append('accion', 'modificar');

    const res = await fetch('../controlador/Mantenimiento.php', {
        method: 'POST',
        body: formData
    });

    const resultado = await res.json();
    alert(resultado.message);

    if (resultado.success) {
        cerrarModalModificar();
        actualizarTabla();
        calendar.refetchEvents(); // Actualizar calendario
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendarioMantenimientos');
    const calendar = new FullCalendar.Calendar(calendarEl, {
        plugins: ['dayGrid', 'timeGrid', 'interaction'],
        initialView: 'dayGridMonth',
        locale: 'es',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: async function(fetchInfo, successCallback, failureCallback) {
            try {
                const res = await fetch('../controlador/Mantenimiento.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ accion: 'listarEventos' })
                });

                const text = await res.text();
                console.log("Respuesta cruda del backend:", text);

                let data;
                try {
                    data = JSON.parse(text);
                } catch (jsonError) {
                    console.error("Error al parsear JSON:", jsonError);
                    failureCallback(new Error("La respuesta no es JSON válido. Revisa el backend."));
                    return;
                }

                const colorPorEstatus = {
                    pendiente: '#facc15',    // Amarillo
                    'en espera': '#60a5fa', // Azul
                    procesado: '#4ade80',   // Verde
                };

                if (Array.isArray(data)) {
                    const eventos = data.map(m => ({
                        id: m.id || m.id_mantenimiento, // Asegúrate de tener el ID correcto
                        title: m.title || `Equipo ${m.id_equipo} - ${m.status || m.estatus_mant}`,
                        start: m.start || m.fecha,       // Asegúrate de tener fecha completa
                        description: m.description || m.observaciones || '',
                        color: colorPorEstatus[(m.status || m.estatus_mant)?.toLowerCase()] || '#ccc'
                    }));
                    successCallback(eventos);
                } else {
                    failureCallback(new Error(data?.message || 'Respuesta inesperada del backend.'));
                }
            } catch (error) {
                console.error('Error cargando eventos:', error);
                failureCallback(error);
            }
        },
        eventDidMount: function(info) {
            info.el.title = info.event.extendedProps.description;
        }
    });
    calendar.render();

    // Exponer el calendario globalmente
    window.calendar = calendar;
});


// Mostrar modal y llenar datos
function mostrarModalSolicitudRecursos(id, fecha, id_equipo, tipo_mantenimiento) {
    return new Promise((resolve) => {
        modalSolicitudRecursos.style.display = 'block';

        document.getElementById('idMantenimientoModal').value = id;
        document.getElementById('id').value = id; // Asegúrate de que este campo exista en tu HTML
        document.getElementById('id_equipo').value = id_equipo;
        document.getElementById('fecha').value = fecha;
        document.getElementById('tipo').value =tipo_mantenimiento;

        document.getElementById('recursosContainer').innerHTML = '';

        const formRecursos = document.getElementById('formularioRecursosRequeridos');
        const btnCancelar = document.getElementById('btnCancelarSolicitud');

        // Limpiar listeners previos para evitar que se disparen múltiples veces
        // al abrir y cerrar la modal
        const existingSubmitHandler = formRecursos._submitHandler; // Guarda la referencia al handler
        const existingCancelHandler = btnCancelar._cancelHandler;

        if (existingSubmitHandler) {
            formRecursos.removeEventListener('submit', existingSubmitHandler);
        }
        if (existingCancelHandler) {
            btnCancelar.removeEventListener('click', existingCancelHandler);
        }

        // Definir el nuevo submit handler
        const newSubmitHandler = async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('accion', 'guardarSolicitudRecursos');

            try {
                const res = await fetch('../controlador/Mantenimiento.php', {
                    method: 'POST',
                    body: formData,
                });
                const text = await res.text();
                console.log("Respuesta cruda del backend:", text);

                const data = JSON.parse(text);

                if (data.success) {
                    alert("Solicitud enviada correctamente. PDF generado.");
                    cerrarSolicitudRecursos();
                    // Importante: actualizamos la tabla aquí, ya que el estado se cambió en el backend
                    actualizarTabla(); 
                    if (window.calendar) {
                        calendar.refetchEvents();
                    }
                    resolve(true); // Resolviendo la promesa con éxito
                } else {
                    alert("Error: " + data.message);
                    resolve(false); // Falló el guardado de la solicitud
                }
            } catch (error) {
                alert("Error al enviar la solicitud: " + error.message);
                console.error("Error en fetch:", error);
                resolve(false); // Falló la comunicación
            }
            // Eliminar el listener después de la ejecución (o usar {once: true} si tu entorno lo soporta)
            formRecursos.removeEventListener('submit', newSubmitHandler);
            btnCancelar.removeEventListener('click', newCancelHandler); // Asegurarse de remover ambos
        };

        // Definir el nuevo cancel handler
        const newCancelHandler = function() {
            modalSolicitudRecursos.style.display = 'none';
            resolve(false); // Resolviendo la promesa indicando cancelación
            // Eliminar el listener después de la ejecución
            formRecursos.removeEventListener('submit', newSubmitHandler);
            btnCancelar.removeEventListener('click', newCancelHandler); // Asegurarse de remover ambos
        };

        // Asignar los nuevos handlers y guardar referencias
        formRecursos.addEventListener('submit', newSubmitHandler);
        btnCancelar.addEventListener('click', newCancelHandler);
        formRecursos._submitHandler = newSubmitHandler;
        btnCancelar._cancelHandler = newCancelHandler;
    });
}

// Aquí tu código EXACTO para el botón de agregar recursos, sin cambios:

document.getElementById('addRecursoBtn').addEventListener('click', async () => {
    const tipoSeleccionado = document.querySelector('input[name="tipoSeleccionado"]:checked').value;
    const container = document.getElementById('recursosContainer');
    const index = container.children.length;
    const div = document.createElement('div');
    div.classList.add('form-group');

    let opciones = '';
    let opcionesConsumibles = '';

    try {
        if (tipoSeleccionado === 'repuesto') {
            const res = await fetch('../controlador/Mantenimiento.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ accion: 'repuestosAgotados' })
            });
            const data = await res.json();

            // *** CAMBIO CLAVE AQUÍ: data.data.repuestos ***
            if (data.success && Array.isArray(data.data.repuestos)) {
                data.data.repuestos.forEach(rep => { // *** Y AQUÍ TAMBIÉN ***
                    opciones += `<option value="${rep.nrepuesto}">${rep.nrepuesto} - ${rep.modelo} (Stock: ${rep.stock_actual})</option>`;
                });
            } else {
                console.warn('Advertencia: No se pudieron cargar los repuestos o la propiedad "repuestos" no es un array en la respuesta.', data);
            }

            div.innerHTML = `
                <label>Repuesto ${index + 1} (agotado):</label>
                <input list="repuestosAgotados${index}" name="recursos[]" required placeholder="Nombre del repuesto">
                <datalist id="repuestosAgotados${index}">
                    ${opciones}
                </datalist>
                <input type="number" name="cantidades[]" required placeholder="Cantidad" min="1" />
                <input type="hidden" name="tipos[]" value="repuesto" />
                <button type="button" onclick="this.parentElement.remove()">🗑</button>
            `;
        } else if (tipoSeleccionado === 'consumible') {
            const res = await fetch('../controlador/Mantenimiento.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ accion: 'consumiblesAgotados' })
            });
            const data = await res.json();

            // *** CAMBIO CLAVE AQUÍ: data.data.consumibles ***
            if (data.success && Array.isArray(data.data.consumibles)) {
                data.data.consumibles.forEach(cons => { // *** Y AQUÍ TAMBIÉN ***
                    opcionesConsumibles += `<option value="${cons.nconsumible}">${cons.nconsumible} - ${cons.marca} (Stock: ${cons.stock_actual})</option>`;
                });
            } else {
                console.warn('Advertencia: No se pudieron cargar los consumibles o la propiedad "consumibles" no es un array en la respuesta.', data);
            }

            div.innerHTML = `
                <label>Consumible ${index + 1}:</label>
                <input list="consumiblesAgotados${index}" name="recursos[]" required placeholder="Nombre del consumible">
                <datalist id="consumiblesAgotados${index}">
                    ${opcionesConsumibles}
                </datalist>
                <input type="number" name="cantidades[]" required placeholder="Cantidad" min="1" />
                <input type="hidden" name="tipos[]" value="consumible" />
                <button type="button" onclick="this.parentElement.remove()">🗑</button>
            `;
        }
    } catch (error) {
        console.error("Error al obtener recursos agotados:", error);
        alert("Ocurrió un error al cargar los recursos. Por favor, inténtalo de nuevo.");
    }

    container.appendChild(div);
});
// Guardar solicitud de recursos
document.getElementById('formularioRecursosRequeridos').addEventListener('submit', async function (e) {
    e.preventDefault();

    const formData = new FormData(this);
    formData.append('accion', 'guardarSolicitudRecursos');
    // Asegúrate de que el id del mantenimiento siempre se adjunte al formData
    // Ya lo tienes en los campos ocultos de la modal.

    const res = await fetch('../controlador/Mantenimiento.php', {
        method: 'POST',
        body: formData
    });

    const text = await res.text();
    console.log("Respuesta cruda del backend:", text); // Para depuración

    try {
        const data = JSON.parse(text);
        if (data.success) {
            alert('Solicitud guardada correctamente. PDF generado.');
            cerrarSolicitudRecursos();
            actualizarTabla(); // Esto es clave: si el backend actualizó el estatus, esto lo reflejará
            if (window.calendar) {
                calendar.refetchEvents();
            }
            // Importante: La promesa de mostrarModalSolicitudRecursos se resuelve aquí con true
            // Esto permite que el flujo de actualizarEstatus continúe y finalice.
        } else {
            alert('Error al guardar solicitud: ' + data.message);
        }
    } catch (e) {
        console.error("No es JSON válido:", e);
        alert("Error: respuesta del servidor no es JSON válido.");
    }
});


// Asegúrate de que estas variables de modal existan, si no, defínelas:
// const modalProcesarMantenimiento = document.getElementById('modalProcesarMantenimiento');
// const formularioProcesarMantenimiento = document.getElementById('formularioProcesarMantenimiento');

// Variables para almacenar los recursos disponibles cargados del backend
let repuestosDisponibles = [];
let consumiblesDisponibles = [];
let recursosAgregadosCount = 0; // Para dar IDs únicos a los campos dinámicos
// --- Función para Abrir el Modal de Procesar Mantenimiento ---
async function abrirModalProcesarMantenimiento(datosMantenimiento) {
    // datosMantenimiento debe ser un objeto con:
    // id, nequipo, serial, fecha_mantenimiento, nombre_tipo_mantenimiento, id_equipo, id_tipo_mantenimiento

    // Llenar los campos de información del mantenimiento
    document.getElementById('idMantenimientoProcesar').value = datosMantenimiento.id;
    document.getElementById('infoProcesarId').value = datosMantenimiento.id;
    document.getElementById('infoProcesarEquipo').value = `${datosMantenimiento.nequipo} (Serial: ${datosMantenimiento.serial})`;
    document.getElementById('infoProcesarFecha').value = datosMantenimiento.fecha;
    document.getElementById('infoProcesarTipo').value = datosMantenimiento.ntipo_mantenimiento;

    // Guardar IDs para uso posterior en el submit
    document.getElementById('formularioProcesarMantenimiento').dataset.idEquipo = datosMantenimiento.id_equipo;
    document.getElementById('formularioProcesarMantenimiento').dataset.idTipoMantenimiento = datosMantenimiento.id_tipo_mantenimiento;
    document.getElementById('formularioProcesarMantenimiento').dataset.tipoMantenimientoNombre = datosMantenimiento.nombre_tipo_mantenimiento; // Para el log o futuras necesidades

    // Restablecer los recursos seleccionados previamente
    document.getElementById('recursosDisponiblesContainer').innerHTML = '';
    recursosAgregadosCount = 0; // Resetear contador

    // Cargar los recursos (repuestos y consumibles) desde el backend
    // Solo carga si no los has cargado antes o si quieres refrescarlos
    if (repuestosDisponibles.length === 0 || consumiblesDisponibles.length === 0) {
        await cargarRecursosDisponibles();
    }

    // Asegurarse de que el radio button de "Repuesto" esté seleccionado por defecto y cargar el primer recurso
    document.querySelector('input[name="tipoSeleccionadoProcesar"][value="repuesto"]').checked = true;
    agregarCampoRecurso('repuesto'); // Añadir el primer campo de selección de repuesto

    // Mostrar el modal
    modalProcesarMantenimiento.style.display = 'block';
}

// --- Función para Cerrar el Modal de Procesar Mantenimiento ---
function cerrarModalProcesarMantenimiento() {
    modalProcesarMantenimiento.style.display = 'none';
    formularioProcesarMantenimiento.reset();
    document.getElementById('recursosDisponiblesContainer').innerHTML = '';
    recursosAgregadosCount = 0; // Resetear el contador al cerrar
}


// --- Función para Cargar Repuestos y Consumibles desde el Backend ---
async function cargarRecursosDisponibles() {
    try {
        // Carga repuestos
        const resRepuestos = await fetch('../controlador/Mantenimiento.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ accion: 'listarRepuestos' })
        });
        const dataRepuestos = await resRepuestos.json();
        if (dataRepuestos.success) {
            repuestosDisponibles = dataRepuestos.data;
            console.log("Repuestos cargados para procesar:", repuestosDisponibles);
        } else {
            console.error("Error al cargar repuestos para procesar:", dataRepuestos.message);
            alert("Error al cargar la lista de repuestos. Por favor, recarga la página.");
        }

        // Carga consumibles
        const resConsumibles = await await fetch('../controlador/Mantenimiento.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ accion: 'listarConsumibles' })
        });
        const dataConsumibles = await resConsumibles.json();
        if (dataConsumibles.success) {
            consumiblesDisponibles = dataConsumibles.data;
            console.log("Consumibles cargados para procesar:", consumiblesDisponibles);
        } else {
            console.error("Error al cargar consumibles para procesar:", dataConsumibles.message);
            alert("Error al cargar la lista de consumibles. Por favor, recarga la página.");
        }
    } catch (error) {
        console.error("Error de conexión al cargar recursos:", error);
        alert("Error de conexión al cargar recursos.");
    }
}

// --- Función para Abrir el Modal de Procesar Mantenimiento ---
async function abrirModalProcesarMantenimiento(datosMantenimiento) {
    // Rellenar la información del mantenimiento en el modal
    document.getElementById('idMantenimientoProcesar').value = datosMantenimiento.id;
    document.getElementById('infoProcesarId').value = datosMantenimiento.id;
    document.getElementById('infoProcesarEquipo').value = datosMantenimiento.nequipo;
    document.getElementById('infoProcesarFecha').value = datosMantenimiento.fecha;
    document.getElementById('infoProcesarTipo').value = datosMantenimiento.nombre_tipo_mantenimiento;

    // Limpiar campos de recursos al abrir el modal para un nuevo mantenimiento
    const recursosContainer = document.getElementById('recursosDisponiblesContainer');
    if (recursosContainer) {
        recursosContainer.innerHTML = '';
    }
    recursosAgregadosCount = 0; // Resetear el contador

    // Asegurarse de que el radio de "Repuesto" esté seleccionado por defecto
    const radioRepuesto = document.querySelector('input[name="tipoSeleccionadoProcesar"][value="repuesto"]');
    if (radioRepuesto) {
        radioRepuesto.checked = true;
    }

    // Cargar los recursos (repuestos y consumibles) desde el backend
    await cargarRecursosDisponibles();

    // No añadir un campo inicial aquí. El usuario usará el botón "Añadir Recurso"
    // para agregar el primer campo después de seleccionar el tipo.

    // Mostrar el modal
    const modalElement = document.getElementById('modalProcesarMantenimiento');
    if (modalElement) {
        modalElement.style.display = 'block'; // O modalElement.classList.add('active');
        modalElement.setAttribute('aria-hidden', 'false');
    }
}


// --- Función para Cerrar el Modal de Procesar Mantenimiento ---
function cerrarModalProcesarMantenimiento() {
    const modalElement = document.getElementById('modalProcesarMantenimiento');
    if (modalElement) {
        modalElement.style.display = 'none'; // O modalElement.classList.remove('active');
        modalElement.setAttribute('aria-hidden', 'true');
    }
    document.getElementById('formularioProcesarMantenimiento').reset();
    document.getElementById('recursosDisponiblesContainer').innerHTML = '';
    recursosAgregadosCount = 0;

    // También, limpiar los datalists creados dinámicamente para evitar que se queden en el DOM
    const datalistRepuesto = document.getElementById('datalist-recursos-procesar-repuesto');
    if (datalistRepuesto) datalistRepuesto.remove();
    const datalistConsumible = document.getElementById('datalist-recursos-procesar-consumible');
    if (datalistConsumible) datalistConsumible.remove();
}


// --- Función para Agregar Dinámicamente Campos de Input con Datalist ---
function agregarCampoRecurso(tipoInicial) {
    const container = document.getElementById('recursosDisponiblesContainer');
    const index = recursosAgregadosCount++;

    const divGroup = document.createElement('div');
    divGroup.className = 'recurso-group form-group d-flex align-items-end mb-2';
    divGroup.id = `recursoGroup-${index}`;

    const inputRecurso = document.createElement('input');
    inputRecurso.type = 'text';
    inputRecurso.className = 'form-control flex-grow-1 mr-2';
    inputRecurso.name = `recurso_nombre_${index}`;
    inputRecurso.id = `recurso_nombre-${index}`;
    // Ajuste en el placeholder para ser más general
    inputRecurso.placeholder = `Escriba el nombre del ${tipoInicial === 'repuesto' ? 'repuesto (nombre, modelo)' : 'consumible (nombre, marca)'}`;
    inputRecurso.setAttribute('list', `datalist-recursos-procesar-${tipoInicial}`);
    inputRecurso.setAttribute('data-tipo-recurso', tipoInicial);
    inputRecurso.required = true;

    // Listener para validar que el valor ingresado es de la lista al perder el foco
    inputRecurso.addEventListener('blur', function() {
        const enteredValue = this.value.trim();
        const datalistOptions = Array.from(this.list.options);
        const isValidOption = datalistOptions.some(option => option.value === enteredValue);

        if (!isValidOption && enteredValue !== "") {
            alert(`El recurso "${enteredValue}" no es una opción válida de la lista para ${tipoInicial}. Por favor, selecciona una de las sugerencias.`);
            this.value = ''; // Limpia el campo si no es válido
            this.focus(); // Vuelve a poner el foco para que el usuario corrija
        }
    });

    const inputCantidad = document.createElement('input');
    inputCantidad.type = 'number';
    inputCantidad.className = 'form-control w-25 mr-2';
    inputCantidad.name = `cantidad_${index}`;
    inputCantidad.placeholder = 'Cantidad';
    inputCantidad.min = '1';
    inputCantidad.value = '1';
    inputCantidad.required = true;
    inputCantidad.addEventListener('input', function() {
        if (parseInt(this.value) < 1 || isNaN(parseInt(this.value))) {
            this.value = 1;
        }
    });

    const deleteBtn = document.createElement('button');
    deleteBtn.type = 'button';
    deleteBtn.className = 'btn btn-danger btn-sm';
    deleteBtn.innerHTML = '<i class="fas fa-times"></i>';
    deleteBtn.onclick = () => divGroup.remove();

    divGroup.appendChild(inputRecurso);
    divGroup.appendChild(inputCantidad);
    divGroup.appendChild(deleteBtn);
    container.appendChild(divGroup);

    // Llenar el datalist asociado a este tipo (si ya no existe)
    llenarDatalistRecursosProcesar(tipoInicial);
}

// --- Función Auxiliar para Llenar un Datalist de Recursos para Procesar ---
function llenarDatalistRecursosProcesar(tipo) {
    let datalistId = `datalist-recursos-procesar-${tipo}`;
    let datalist = document.getElementById(datalistId);

    // Si el datalist no existe, crearlo y añadirlo al body
    if (!datalist) {
        datalist = document.createElement('datalist');
        datalist.id = datalistId;
        document.body.appendChild(datalist);
    }
    datalist.innerHTML = ''; // Limpiar opciones anteriores

    const recursos = tipo === 'repuesto' ? repuestosDisponibles : consumiblesDisponibles;

    // Filtrar recursos con stock > 0
    const recursosDisponiblesFiltrados = recursos.filter(recurso => parseInt(recurso.stock) > 0);

    if (recursosDisponiblesFiltrados.length === 0) {
        const option = document.createElement('option');
        option.value = `No hay ${tipo === 'repuesto' ? 'repuestos' : 'consumibles'} disponibles.`;
        datalist.appendChild(option);
    } else {
        recursosDisponiblesFiltrados.forEach(recurso => {
            const option = document.createElement('option');
            let displayValue = `${recurso.nombre} (Stock: ${recurso.stock})`;

            // --- CAMBIO CLAVE AQUÍ: AÑADIR MODELO/MARCA ---
            if (tipo === 'repuesto' && recurso.modelo) {
                displayValue = `${recurso.nombre} (Modelo: ${recurso.modelo}, Stock: ${recurso.stock})`;
            } else if (tipo === 'consumible' && recurso.marca) {
                displayValue = `${recurso.nombre} (Marca: ${recurso.marca}, Stock: ${recurso.stock})`;
            }
            // --------------------------------------------------

            option.value = displayValue;
            option.setAttribute('data-id', recurso.id);
            datalist.appendChild(option);
        });
    }
}

// --- Event Listener para el botón "Añadir Recurso" en modal PROCESAR ---
document.getElementById('addRecursoProcesarBtn').addEventListener('click', () => {
    const tipoSeleccionadoRadio = document.querySelector('input[name="tipoSeleccionadoProcesar"]:checked');
    if (tipoSeleccionadoRadio) {
        const tipoSeleccionado = tipoSeleccionadoRadio.value;
        agregarCampoRecurso(tipoSeleccionado);
    } else {
        alert("Por favor, selecciona si es 'Repuesto' o 'Consumible' antes de añadir un recurso.");
    }
});


// --- Event Listeners para los Radio Buttons de Tipo de Recurso en modal PROCESAR ---
document.querySelectorAll('input[name="tipoSeleccionadoProcesar"]').forEach(radio => {
    radio.addEventListener('change', (e) => {
        // Al cambiar el radio, solo aseguramos que el datalist correspondiente esté poblado/refrescado.
        // No limpiamos los campos existentes, ya que queremos permitir recursos mixtos.
        llenarDatalistRecursosProcesar(e.target.value);
    });
});


// --- Event Listener para el Formulario de Procesar Mantenimiento (Submit) ---
const formularioProcesarMantenimiento = document.getElementById('formularioProcesarMantenimiento');
if (formularioProcesarMantenimiento) {
    formularioProcesarMantenimiento.addEventListener('submit', async function(e) {
        e.preventDefault();

        const idMantenimiento = document.getElementById('idMantenimientoProcesar').value;
        const recursosUtilizados = [];

        const recursoGroups = document.querySelectorAll('.recurso-group');

        if (recursoGroups.length === 0) {
            alert('Debes añadir al menos un recurso para procesar el mantenimiento.');
            return;
        }

        for (const group of recursoGroups) {
            const inputRecursoNombre = group.querySelector('input[type="text"]');
            const inputCantidad = group.querySelector('input[type="number"]');
            const tipoRecursoCampo = inputRecursoNombre.getAttribute('data-tipo-recurso'); // Obtener el tipo de ESTE campo

            if (!inputRecursoNombre || !inputCantidad || !inputRecursoNombre.value.trim()) {
                alert('Por favor, asegúrate de que todos los campos de recurso están completos o elimina los vacíos.');
                return;
            }

            const nombreIngresado = inputRecursoNombre.value.trim();
            const cantidadSolicitada = parseInt(inputCantidad.value);

            // Determinar la lista de recursos a buscar según el tipo de recurso de ESTE CAMPO
            const recursosListaCompleta = tipoRecursoCampo === 'repuesto' ? repuestosDisponibles : consumiblesDisponibles;
            const recursoEncontrado = recursosListaCompleta.find(r => {
                // Modificar la búsqueda para coincidir con el formato extendido del datalist
                let searchString = `${r.nombre} (Stock: ${r.stock})`;
                if (tipoRecursoCampo === 'repuesto' && r.modelo) {
                    searchString = `${r.nombre} (Modelo: ${r.modelo}, Stock: ${r.stock})`;
                } else if (tipoRecursoCampo === 'consumible' && r.marca) {
                    searchString = `${r.nombre} (Marca: ${r.marca}, Stock: ${r.stock})`;
                }
                return searchString === nombreIngresado || r.nombre === nombreIngresado; // Permitir coincidencia exacta o solo por nombre
            });


            if (!recursoEncontrado) {
                alert(`El recurso "${nombreIngresado}" no es válido o no se encontró en la lista de disponibles para el tipo ${tipoRecursoCampo}.`);
                return;
            }

            const stockActual = parseInt(recursoEncontrado.stock);

            if (cantidadSolicitada <= 0 || isNaN(cantidadSolicitada)) {
                alert(`La cantidad para "${recursoEncontrado.nombre}" debe ser un número positivo.`);
                return;
            }
            if (cantidadSolicitada > stockActual) {
                alert(`Stock insuficiente para "${recursoEncontrado.nombre}". Disponible: ${stockActual}, Solicitado: ${cantidadSolicitada}.`);
                return;
            }

            recursosUtilizados.push({
                id_recurso: parseInt(recursoEncontrado.id),
                cantidad: cantidadSolicitada,
                tipo_recurso: tipoRecursoCampo
            });
        }

        console.log("Recursos a enviar para procesar (mixto, con detalles):", recursosUtilizados);

        const datosProcesamiento = {
            accion: 'procesarMantenimiento',
            id: parseInt(idMantenimiento),
            recursos_utilizados: recursosUtilizados
        };

        console.log("Datos finales que se enviarán para procesar mantenimiento (mixto, con detalles):", datosProcesamiento);

        try {
            const res = await fetch('../controlador/Mantenimiento.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(datosProcesamiento)
            });

            const resultado = await res.json();
            alert(resultado.message);

            if (resultado.success) {
                cerrarModalProcesarMantenimiento();
                if (typeof actualizarTabla === 'function') {
                    await actualizarTabla();
                }
                if (window.calendar && typeof calendar.refetchEvents === 'function') {
                    calendar.refetchEvents();
                }
            } else {
                console.error("Error al procesar mantenimiento:", resultado.message);
                alert('Error al procesar el mantenimiento: ' + resultado.message);
            }
        } catch (error) {
            console.error('Error de conexión o validación al procesar mantenimiento:', error);
            alert('Error de conexión al procesar el mantenimiento.');
        }
    });
}
function safeValue(value) {
  return value == null ? '' : value;
}

async function verMantenimiento(idMantenimiento) {
  console.log("Iniciando verMantenimiento con ID:", idMantenimiento);

  try {
    const res = await fetch('../controlador/Mantenimiento.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        accion: 'obtenerMantenimientoDetallado',
        id: idMantenimiento
      })
    });

    const resultado = await res.json();

    if (resultado.success && resultado.data) {
      const m = resultado.data;

      console.log("Datos detallados del mantenimiento recibidos:", m);

      // Equipo (nombre, no ID)
      const elEquipo = document.getElementById('verequipo');
      if (elEquipo) {
        console.log("Asignando equipo:", m.nequipo || m.id_equipo);
        elEquipo.value = m.nequipo || m.id_equipo || '';
      }

      // Tipo de mantenimiento
      const elTipo = document.getElementById('verid_tipo_mantenimiento');
      if (elTipo) {
        console.log("Asignando ntipo_mantenimiento:", m.ntipo_mantenimiento);
        elTipo.value = m.ntipo_mantenimiento || '';
      }

      // Obtener los contenedores (div.form-group) de justificación e incidencia
      const justificacionGroup = document.querySelector('#verjustificacion').closest('.form-group');
      const incidenciaGroup = document.querySelector('#verincidencia').closest('.form-group');

      const justificacionInput = document.getElementById('verjustificacion');
      const incidenciaInput = document.getElementById('verincidencia');

      const tipo = m.ntipo_mantenimiento ? m.ntipo_mantenimiento.toLowerCase() : '';

      if (tipo === 'preventivo') {
        // Preventivo: ocultar ambos si están vacíos, mostrar si hay datos
        if ((!m.justificacion || m.justificacion.trim() === '') && (!m.nincidencia || m.nincidencia === '')) {
          console.log("Preventivo sin justificación ni incidencia - ocultando ambos campos");
          justificacionGroup.style.display = 'none';
          incidenciaGroup.style.display = 'none';
          justificacionInput.value = '';
          incidenciaInput.value = '';
        } else {
          justificacionGroup.style.display = 'block';
          incidenciaGroup.style.display = 'block';
          justificacionInput.value = m.justificacion || '';
          incidenciaInput.value = m.nincidencia || '';
        }
      } else if (tipo === 'correctivo') {
        // Correctivo: incidencia siempre visible (debe tener algo)
        incidenciaGroup.style.display = 'block';
        incidenciaInput.value = m.nincidencia || '';

        // Justificación puede estar vacía, si vacía ocultar
        if (!m.justificacion || m.justificacion.trim() === '') {
          console.log("Correctivo sin justificación - ocultando justificación");
          justificacionGroup.style.display = 'none';
          justificacionInput.value = '';
        } else {
          justificacionGroup.style.display = 'block';
          justificacionInput.value = m.justificacion;
        }
      } else {
        // Otros casos: mostrar ambos siempre
        justificacionGroup.style.display = 'block';
        incidenciaGroup.style.display = 'block';
        justificacionInput.value = m.justificacion || '';
        incidenciaInput.value = m.nincidencia || '';
      }

      // Fecha
      const elFecha = document.getElementById('verfecha');
      if (elFecha) {
        console.log("Asignando fecha:", m.fecha);
        elFecha.value = m.fecha || '';
      }

      // Observaciones
      const elObservaciones = document.getElementById('verobservaciones');
      if (elObservaciones) {
        console.log("Asignando observaciones:", m.observaciones);
        elObservaciones.value = m.observaciones || '';
      }

      // Construcción del contenido para recursos según estatus
      let contentHTML = `
        <p><strong>Estatus:</strong> <span style="font-weight: bold; color: ${obtenerColorEstatus(m.estatus_mant)}">${m.estatus_mant?.toUpperCase() || 'N/A'}</span></p>
      `;

      if (m.estatus_mant === 'en espera') {
        console.log("El estatus es 'en espera', mostrando recursos_solicitados.");
        console.log("Recursos solicitados:", m.recursos_solicitados);

        contentHTML += `
          <h3>Recursos Solicitados:</h3>
          ${m.recursos_solicitados && m.recursos_solicitados.length > 0 ? `
            <table>
              <thead>
                <tr>
                  <th>Recurso</th>
                  <th>Cantidad Solicitada</th>
                </tr>
              </thead>
              <tbody>
                ${m.recursos_solicitados.map(r => `
                  <tr>
                    <td>${r.nombre_recurso}</td>
                    <td>${r.cantidad}</td>
                  </tr>
                `).join('')}
              </tbody>
            </table>
          ` : `<p>No se han solicitado recursos aún.</p>`}
        `;
      } else if (m.estatus_mant === 'procesado') {
        console.log("El estatus es 'procesado', mostrando recursos_utilizados.");
        console.log("Recursos utilizados:", m.recursos_utilizados);

        contentHTML += `
          <h3>Recursos Utilizados:</h3>
          ${m.recursos_utilizados && m.recursos_utilizados.length > 0 ? `
            <table>
              <thead>
                <tr>
                  <th>Recurso</th>
                  <th>Cantidad Utilizada</th>
                  <th>Fecha de Uso</th>
                </tr>
              </thead>
              <tbody>
                ${m.recursos_utilizados.map(r => `
                  <tr>
                    <td>${r.nombre_recurso}</td>
                    <td>${r.cantidad_utilizada}</td>
                    <td>${r.fecha_uso || 'N/A'}</td>
                  </tr>
                `).join('')}
              </tbody>
            </table>
          ` : `<p>No se utilizaron recursos para este mantenimiento.</p>`}
        `;
      } else {
        console.log("El estatus no es 'en espera' ni 'procesado'.");
        contentHTML += `<p>No hay recursos para mostrar.</p>`;
      }

      const detallesDiv = document.getElementById('detallesMantenimientoContent');
      if (detallesDiv) {
        console.log("Mostrando detalles en el modal.");
        detallesDiv.innerHTML = contentHTML;
      }

      const modal = document.getElementById('modalVer');
      if (modal) {
        console.log("Abriendo modal de detalles.");
        modal.style.display = "block";
      }
    } else {
      console.error("Error al cargar detalles:", resultado.message);
      alert("Error al cargar los detalles del mantenimiento: " + (resultado.message || ''));
    }
  } catch (error) {
    console.error("Error en verMantenimiento:", error);
    alert("Error de conexión al obtener los detalles del mantenimiento.");
  }
}



// Función auxiliar para colorear el estatus (opcional, pero útil)
function obtenerColorEstatus(estatus) {
    switch (estatus.toLowerCase()) {
        case 'pendiente': return '#FFC107'; // Amarillo
        case 'en espera': return '#03A9F4'; // Azul claro
        case 'procesado': return '#4CAF50'; // Verde
        case 'cancelado': return '#F44336'; // Rojo
        default: return '#000000'; // Negro
    }
}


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