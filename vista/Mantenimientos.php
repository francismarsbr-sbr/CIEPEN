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

// Obtener el cargo del usuario logueado
$cargo_usuario = isset($_SESSION['cargo']) ? $_SESSION['cargo'] : '';
?>
<!DOCTYPE HTML>
<html>
<head>
   <link rel="icon" href="images/favicon.ico" type="image/x-icon">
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
/* Estilo general para el contenedor de tareas */
#listaTareas {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 10px;
}

/* Estilo del checkbox y etiqueta */
.tarea-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 16px;
    cursor: pointer;
}

/* Aplica estilo solo a los checkboxes dentro de labels */
label input[type="checkbox"] {
    appearance: none;
    -webkit-appearance: none;
    width: 18px;
    height: 18px;
    border: 2px solid #555;
    border-radius: 4px;
    background-color: white;
    position: relative;
    vertical-align: middle;
    margin-right: 8px;
    cursor: pointer;
    transition: all 0.2s ease-in-out;
}

label input[type="checkbox"]:checked {
    background-color: #4caf50;
    border-color: #4caf50;
}

label input[type="checkbox"]::after {
    content: '';
    position: absolute;
    top: 2px;
    left: 5px;
    width: 4px;
    height: 9px;
    border: solid white;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
    opacity: 0;
}

label input[type="checkbox"]:checked::after {
    opacity: 1;
}

/* Opcional: mejora el espaciado del label */
label {
    display: flex;
    align-items: center;
    font-size: 16px;
    margin-bottom: 8px;
    cursor: pointer;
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
    </style>
    <!-- Agregar FullCalendar JS -->
    <script src='https://cdn.jsdelivr.net/npm/@fullcalendar/core@4.4.0/main.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/@fullcalendar/daygrid@4.4.0/main.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/@fullcalendar/timegrid@4.4.0/main.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/@fullcalendar/interaction@4.4.0/main.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/@fullcalendar/core@4.4.0/locales/es.js'></script>
</head>
<body class="is-preload">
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
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">
      Solicitud de Recursos para Mantenimiento
    </h2>

    <form id="formularioRecursosRequeridos">
      <input type="hidden" id="idMantenimientoModal" name="idMantenimiento" />

      <div class="form-group">
        <label>Mantenimiento ID:</label>
        <input type="text" id="id" disabled />
      </div>
      <div class="form-group">
        <label>Equipo:</label>
        <input type="text" id="nequipo" disabled />
      </div>
      <div class="form-group">
        <label>Fecha Mantenimiento:</label>
        <input type="text" id="fechas" disabled />
      </div>
      <div class="form-group">
        <label>Tipo de Mantenimiento:</label>
        <input type="text" id="ntipo_mantenimiento" disabled />
      </div>

      <hr />

      <h5>Recursos Requeridos:</h5>
      <div class="form-group">
        <label>Tipo de recurso:</label>
        <label><input type="radio" name="tipoSeleccionado" value="repuesto" checked /> Repuesto</label>
        <label><input type="radio" name="tipoSeleccionado" value="consumible" /> Consumible</label>
      </div>

      <div id="recursosContainer"></div>
      <button type="button" class="btn btn-info mt-2" id="addRecursoBtn">
        <i class="fas fa-plus"></i> Añadir Recurso
      </button>

      <div class="form-group mt-3">
        <label for="observacionesSolicitud">Observaciones Adicionales:</label>
        <textarea id="observacionesSolicitud" name="observaciones" rows="3"></textarea>
      </div>

      <!-- Contenedor oculto que se muestra solo si algún recurso tiene stock 0 o menor -->
      <div id="camposPrioridadFecha" style="display: none;">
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
          <input type="date" id="fechaLimiteSolicitud" name="fecha_limite" />
        </div>
      </div>

      <div class="form-buttons">
        <button type="submit" id="btnEnviarSolicitud">Guardar</button>
        <button type="button" id="btnCancelarSolicitud" onclick="cerrarModalSolicitudRecursos()">
          Cancelar
        </button>
      </div>
    </form>
  </div>
</div>
<div id="modalprocesarmantenimiento" class="modal">
  <div class="modal-content">
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">
      Procesar Mantenimiento
    </h2>

    <form id="formularioRecursosRequeridos">
      <input type="hidden" id="proc_idMantenimientoModal" name="proc_idMantenimiento" />

      <div class="form-group">
        <label>Mantenimiento ID:</label>
        <input type="text" id="proc_id" disabled />
      </div>
      <div class="form-group">
        <label>Equipo:</label>
        <input type="text" id="proc_nequipo" disabled />
      </div>
      <div class="form-group">
        <label>Fecha Mantenimiento:</label>
        <input type="text" id="proc_fecha" disabled />
      </div>
           <div class="form-group">
        <label>Tipo de Equipo:</label>
        <input type="text" id="proc_tipo_equipo" disabled />
      </div>
      <div class="form-group">
        <label>Tipo de Mantenimiento:</label>
        <input type="text" id="proc_tipo" disabled />
      </div>

      <hr />

      <h5>Recursos Requeridos:</h5>
      <div class="form-group">
        <label>Tipo de recurso:</label>
        <label><input type="radio" name="proc_tipoSeleccionado" value="repuesto" checked /> Repuesto</label>
        <label><input type="radio" name="proc_tipoSeleccionado" value="consumible" /> Consumible</label>
      </div>

      <div id="proc_recursosContainer"></div>
      <button type="button" class="btn btn-info mt-2" id="proc_addRecursoBtn">
        <i class="fas fa-plus"></i> Añadir Recurso
      </button>

      <div class="form-group mt-3">
        <label for="proc_observacionesSolicitud">Observaciones Adicionales:</label>
        <textarea id="proc_observacionesSolicitud" name="proc_observaciones" rows="3"></textarea>
      </div>

      <div id="proc_camposPrioridadFecha" style="display: none;">
        <div class="form-group">
          <label for="proc_prioridadSolicitud">Prioridad de la Solicitud:</label>
          <select id="proc_prioridadSolicitud" name="proc_prioridad">
            <option value="baja">Baja</option>
            <option value="media" selected>Media</option>
            <option value="alta">Alta</option>
            <option value="urgente">Urgente</option>
          </select>
        </div>
        <div class="form-group">
          <label for="proc_fechaLimiteSolicitud">Fecha Límite Requerida (Opcional):</label>
          <input type="date" id="proc_fechaLimiteSolicitud" name="proc_fecha_limite" />
        </div>
      </div>

      <div class="form-buttons">
        <button type="button" id="proc_btnEnviarSolicitud">Guardar</button>
        <button type="button" id="proc_btnCancelarSolicitud" onclick="cerrarModalSolicitudRecursos()">
          Cancelar
        </button>
      </div>
    </form>
  </div>
</div>
<!-- Modal para tareas preventivas -->
<div id="modalTareasPreventivas" style="display: none; position: fixed; top: 0; left: 0; 
     width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 999;">
    <div style="background: white; padding: 20px; max-width: 600px; margin: 5% auto; border-radius: 8px; position: relative;">
        <h2>Tareas Preventivas para este mantenimiento</h2>
        <form id="formTareasPreventivas">
            <div id="tareasPreventivasLista" style="margin-top: 15px; max-height: 300px; overflow-y: auto;"></div>
            <div style="margin-top: 20px; text-align: right;">
                <button type="button" onclick="cerrarModalTareasPreventivas()">Cancelar</button>
               <button type="button" onclick="guardarTareasPreventivas()">Guardar</button>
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
                                <th></th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                    <!-- Controles de paginación -->
                    <div id="paginacionMantenimiento" style="margin-top: 15px; display: flex; justify-content: flex-end; align-items: center; gap: 10px;">
                        <button id="btnAnterior" type="button">Anterior</button>
                        <span id="infoPaginacion"></span>
                        <button id="btnSiguiente" type="button">Siguiente</button>
                    </div>

</div>

<script>
const permisos = <?php echo json_encode($permisos); ?>;
const cargoUsuario = <?php echo json_encode($cargo_usuario); ?>;
const modal = document.getElementById('modalRegistro');
const modalModificar = document.getElementById('modalModificar');
const form = document.getElementById('formularioMantenimiento');
const modalVer = document.getElementById('modalVer');
const detallesMantenimientoContent = document.getElementById('detallesMantenimientoContent');
let datosMantenimientos = []; // variable global para almacenar los mantenimientos

// Paginación
let paginaActual = 1;
const filasPorPagina = 10; // Cambia este valor para mostrar más o menos filas por página

// --- INICIO: ARREGLO PARA MANTENIMIENTOS LISTOS (SIEMPRE ACTUALIZADO DESDE sessionStorage) ---
function getMantenimientosListos() {
    // Lee el array de sessionStorage y lo parsea a array de strings
    let arr = [];
    try {
        arr = JSON.parse(sessionStorage.getItem('mantenimientosAlertados') || '[]');
        if (!Array.isArray(arr)) arr = [];
    } catch (e) {
        arr = [];
    }
    // Convertir a string para comparación segura
    return arr.map(x => String(x));
}
// --- FIN ---

function abrirModal() {
    modal.style.display = 'block';
    form.reset();
}

function cerrarModal() {
    modal.style.display = 'none';
    form.reset();
}
async function abrirModalProcesarMantenimiento(id) {
  const res = await fetch('../controlador/Mantenimiento.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      accion: 'obtenerDatosMantenimiento',
      id: id
    })
  });

  const data = await res.json();
  console.log("Datos recibidos:", data); // 🔍 DEBUG

  if (data.success) {
    prepararModalParaProcesamiento(data.data);
  } else {
    alert("No se pudo cargar el mantenimiento.");
  }
}

function cerrarModalVer() {
    const modal = document.getElementById('modalVer');
    if (modal) {
        modal.style.display = 'none';
        const detallesContent = document.getElementById('detallesMantenimientoContent');
        if (detallesContent) {
            detallesContent.innerHTML = '<p>Cargando detalles...</p>';
        }
    }
}

function cerrarModalModificar() {
    modalModificar.style.display = 'none';
    document.getElementById('formularioModificar').reset();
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
            idIncidencia.disabled = false;
        } else {
            idIncidencia.required = false;
            idIncidencia.disabled = true;
        }
    });

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const dataToSend = {
            accion: 'registrar',
            id_equipo: form.id_equipo.value,
            id_tipo_mantenimiento: form.id_tipo_mantenimiento.value,
            fecha: form.fecha.value,
            observaciones: form.observaciones.value,
            id_incidencia: form.id_incidencia.value || null,
            justificacion: form.justificacion.value || null
        };

        try {
            const res = await fetch('../controlador/Mantenimiento.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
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
        datosMantenimientos = resultado.data; // Guarda globalmente
        paginaActual = 1; // Reinicia a la primera página al recargar datos
        renderizarTablaPaginada();
        agregarValidacionSelects();
        aplicarFiltros();
    } else {
        console.error("Error cargando datos:", resultado.message);
    }
}

// --- REEMPLAZO: renderizarTablaPaginada para mostrar el botón "Procesar" correctamente ---
function renderizarTablaPaginada(filtrados = null) {
    const tbody = document.querySelector('#tablaMantenimiento tbody');
    tbody.innerHTML = '';

    // Si se pasan datos filtrados, usarlos, si no, usar todos
    const datos = filtrados || datosMantenimientos;

    // Calcular paginación
    const totalFilas = datos.length;
    const totalPaginas = Math.ceil(totalFilas / filasPorPagina);
    if (paginaActual > totalPaginas) paginaActual = totalPaginas > 0 ? totalPaginas : 1;
    if (paginaActual < 1) paginaActual = 1;
    const inicio = (paginaActual - 1) * filasPorPagina;
    const fin = inicio + filasPorPagina;
    const datosPagina = datos.slice(inicio, fin);

    // --- OBTENER SIEMPRE EL ARRAY ACTUALIZADO DE MANTENIMIENTOS LISTOS ---
    const idsListos = getMantenimientosListos();

    datosPagina.forEach(m => {
        let botonProcesar = '';
        const idMant = String(m.id);
        const estatusLower = (m.estatus_mant || '').toLowerCase();

        const tienePermiso = Array.isArray(permisos) && permisos.includes('Procesar Mantenimiento');

        // Mostrar botón "Procesar" si:
        // - Es pendiente (como antes)
        // - O es "en espera" y su id está en mantenimientosListos
        if (tienePermiso) {
            if (estatusLower === 'pendiente') {
                botonProcesar = `<button type="button" onclick="abrirModalSolicitudRecursos('${m.id}', '${m.nequipo}', '${m.fecha}', '${m.ntipo_mantenimiento}','${m.tipo_equipo}' )">⚙️ Procesar</button>`;
            } else if (estatusLower === 'en espera' && idsListos.includes(idMant)) {
                botonProcesar = `<button type="button" onclick="abrirModalProcesarMantenimiento('${m.id}', '${m.estatus_mant}')">⚙️ Procesar</button>`;
            }
        }

        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${m.nequipo}</td>
            <td>${m.ntipo_mantenimiento}</td>
            <td>${m.fecha}</td>
            <td>${m.estatus_mant}</td>
            <td>${botonProcesar}</td>
            <td>
                ${Array.isArray(permisos) && permisos.includes('Ver Mantenimiento') ? `<button onclick="verMantenimiento('${m.id}')">👁</button>` : ''}
                ${Array.isArray(permisos) && permisos.includes('Modificar Mantenimiento') ? `<button onclick="modificarMantenimiento('${m.id}')">✏️</button>` : ''}
            </td>
        `;
        tbody.appendChild(fila);
    });

    // Actualizar controles de paginación
    document.getElementById('infoPaginacion').textContent = `Página ${paginaActual} de ${totalPaginas || 1}`;
    document.getElementById('btnAnterior').disabled = paginaActual <= 1;
    document.getElementById('btnSiguiente').disabled = paginaActual >= totalPaginas;
}

// Eventos de paginación
document.getElementById('btnAnterior').addEventListener('click', function() {
    if (paginaActual > 1) {
        paginaActual--;
        aplicarFiltros(); // Para que respete los filtros activos
    }
});
document.getElementById('btnSiguiente').addEventListener('click', function() {
    // Calcular total de páginas según filtro actual
    const datosFiltrados = filtrarDatos();
    const totalPaginas = Math.ceil(datosFiltrados.length / filasPorPagina);
    if (paginaActual < totalPaginas) {
        paginaActual++;
        aplicarFiltros();
    }
});

// Función para filtrar datos según los selects de filtro
function filtrarDatos() {
    const equipo = document.getElementById('filtroEquipo').value;
    const tipo = document.getElementById('filtroTipoMantenimiento').value;
    const estatus = document.getElementById('filtroEstatus').value;

    return datosMantenimientos.filter(m => {
        let ok = true;
        if (equipo && m.nequipo !== equipo) ok = false;
        if (tipo && m.ntipo_mantenimiento !== tipo) ok = false;
        if (estatus && m.estatus_mant !== estatus) ok = false;
        return ok;
    });
}

// Reemplaza la función aplicarFiltros para que use la paginación
function aplicarFiltros() {
    const datosFiltrados = filtrarDatos();
    // Si la página actual se sale del rango por el filtro, vuelve a la 1
    const totalPaginas = Math.ceil(datosFiltrados.length / filasPorPagina);
    if (paginaActual > totalPaginas) paginaActual = 1;
    renderizarTablaPaginada(datosFiltrados);
}

function abrirModalSiPendiente(id, estatus) {
    // Acepta cualquier variante de 'pendiente'
    if (!estatus || estatus.toLowerCase() !== 'pendiente') return;

    const m = datosMantenimientos.find(item => item.id == id);
    if (!m) {
        alert('Mantenimiento no encontrado');
        return;
    }

    document.getElementById('idMantenimientoModal').value = m.id;
    document.getElementById('id').value = m.id;
    document.getElementById('id_equipo').value = m.id_equipo;
    document.getElementById('fecha').value = m.fecha;
    document.getElementById('tipo').value = m.ntipo_mantenimiento;

    const modalSolicitud = document.getElementById('modalSolicitudRecursos');
    modalSolicitud.style.display = 'block';
}

function cerrarModalSolicitudRecursos() {
    document.getElementById('modalSolicitudRecursos').style.display = 'none';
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

document.getElementById('formularioModificar').addEventListener('submit', async function (e) {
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
        calendar.refetchEvents();
    }
});
// Variables globales
let opcionesRepuestosGlobal = [];
let opcionesConsumiblesGlobal = [];
window.mantenimientoActualId = null;
window.observacionesPendientes = "";
window.formDataRecursosPreventivo = null;

// Función principal para abrir modal de solicitud de recursos
async function abrirModalSolicitudRecursos(id, nequipo, fecha, ntipo_mantenimiento, tipo_equipo) {
    console.log("abrirModalSolicitudRecursos recibió:", { id, nequipo, fecha, ntipo_mantenimiento, tipo_equipo });

    // Mostrar modal
    const modal = document.getElementById('modalSolicitudRecursos');
    modal.style.display = 'block';

    // Resetear formulario y limpiar antes de asignar valores
    const formRecursos = document.getElementById('formularioRecursosRequeridos');
    formRecursos.reset();

    // Asignar valores
    document.getElementById('idMantenimientoModal').value = id;
    document.getElementById('id').value = id;
    document.getElementById('nequipo').value = nequipo;
    document.getElementById('fechas').value = fecha;
    document.getElementById('ntipo_mantenimiento').value = ntipo_mantenimiento;

    // Limpiar y cargar opciones
    const container = document.getElementById('recursosContainer');
    container.innerHTML = '';
    await cargarOpcionesRecursos();

    // Agregar un recurso por defecto
    agregarRecurso('repuesto');

    formRecursos.onsubmit = async (e) => {
        e.preventDefault();

        const recursosInputs = formRecursos.querySelectorAll('input[name="recursos[]"]');
        const cantidadesInputs = formRecursos.querySelectorAll('input[name="cantidades[]"]');
        const tiposInputs = formRecursos.querySelectorAll('input[name="tipos[]"]');

        if (
            recursosInputs.length === 0 ||
            cantidadesInputs.length === 0 ||
            tiposInputs.length === 0 ||
            recursosInputs.length !== cantidadesInputs.length ||
            recursosInputs.length !== tiposInputs.length
        ) {
            alert('Recursos, cantidades o tipos vacíos o desparejos.');
            return;
        }

        // Verificar si hay recurso con stock 0
        let hayStockCero = false;
        for (let i = 0; i < recursosInputs.length; i++) {
            const recursoNombre = recursosInputs[i].value.trim();
            const tipo = tiposInputs[i].value.trim();
            const opciones = tipo === 'repuesto' ? opcionesRepuestosGlobal : opcionesConsumiblesGlobal;
            const recurso = opciones.find(r => r.nombre === recursoNombre);
            if (recurso && recurso.stock === 0) {
                hayStockCero = true;
                break;
            }
        }

        // Si es preventivo y hay stock 0 → procesar directo sin modal de tareas
        if (ntipo_mantenimiento.toLowerCase() === 'Preventivo' && hayStockCero) {
            const formData = new FormData(formRecursos);
            formData.append('accion', 'procesarMantenimiento');
            await enviarFormularioRecursos(formData);
            cerrarSolicitudRecursos();
            return; // Salir para no abrir modal tareas
        }

        // Si es preventivo y no hay stock 0 → abrir modal de tareas
        if (ntipo_mantenimiento.toLowerCase() === 'Preventivo') {
            window.mantenimientoActualId = id;
            window.formDataRecursosPreventivo = new FormData(formRecursos);
            modal.style.display = 'none';
            await mostrarTareasPreventivas(tipo_equipo);
            return;
        }

        // Si es correctivo, procesamos directamente
        const formData = new FormData(formRecursos);
        formData.append('accion', 'procesarMantenimiento');
        await enviarFormularioRecursos(formData);
    };

    // Cancelar
    document.getElementById('btnCancelarSolicitud').onclick = () => {
        modal.style.display = 'none';
    };

    // Activar botón agregar recurso
    document.getElementById('addRecursoBtn').onclick = () => {
        const tipoSeleccionado = document.querySelector('input[name="tipoSeleccionado"]:checked')?.value || 'repuesto';
        agregarRecurso(tipoSeleccionado);
    };
}

// Cargar opciones de recursos
async function cargarOpcionesRecursos() {
    try {
        // Repuestos
        const resRepuestos = await fetch('../controlador/Mantenimiento.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ accion: 'listarRepuestos' })
        });
        const dataRepuestos = await resRepuestos.json();
        opcionesRepuestosGlobal = (dataRepuestos.success && Array.isArray(dataRepuestos.data)) ? dataRepuestos.data : [];

        // Consumibles
        const resConsumibles = await fetch('../controlador/Mantenimiento.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ accion: 'listarConsumibles' })
        });
        const dataConsumibles = await resConsumibles.json();
        opcionesConsumiblesGlobal = (dataConsumibles.success && Array.isArray(dataConsumibles.data)) ? dataConsumibles.data : [];

    } catch (error) {
        console.error("Error al cargar opciones:", error);
        opcionesRepuestosGlobal = [];
        opcionesConsumiblesGlobal = [];
    }
}

// Agregar un nuevo recurso al formulario
function agregarRecurso(tipo) {
    const container = document.getElementById('recursosContainer');
    const index = container.children.length;
    const div = document.createElement('div');
    div.classList.add('form-group');

    let opcionesHTML = '';
    if (tipo === 'repuesto' && opcionesRepuestosGlobal.length) {
        opcionesRepuestosGlobal.forEach(rep => {
            const stockLabel = rep.stock > 0 ? `Stock: ${rep.stock}` : 'Sin stock';
            opcionesHTML += `<option value="${rep.nombre}" data-stock="${rep.stock}">${rep.nombre} - ${rep.modelo} (${stockLabel})</option>`;
        });
    } else if (tipo === 'consumible' && opcionesConsumiblesGlobal.length) {
        opcionesConsumiblesGlobal.forEach(cons => {
            const stockLabel = cons.stock > 0 ? `Stock: ${cons.stock}` : 'Sin stock';
            opcionesHTML += `<option value="${cons.nombre}" data-stock="${cons.stock}">${cons.nombre} - ${cons.marca} (${stockLabel})</option>`;
        });
    } else {
        opcionesHTML = '<option disabled>No hay elementos disponibles</option>';
    }

    div.innerHTML = `
        <label>${tipo.charAt(0).toUpperCase() + tipo.slice(1)} ${index + 1}:</label>
        <input list="${tipo}${index}" name="recursos[]" required placeholder="Nombre del ${tipo}">
        <datalist id="${tipo}${index}">${opcionesHTML}</datalist>
        <input type="number" name="cantidades[]" required placeholder="Cantidad" min="1" />
        <input type="hidden" name="tipos[]" value="${tipo}" />
        <button type="button" onclick="this.parentElement.remove(); actualizarCamposPrioridadFecha();">🗑</button>
    `;

    container.appendChild(div);

    // Escuchar cambios para actualizar visibilidad
    const inputRecurso = div.querySelector(`input[list]`);
    const inputCantidad = div.querySelector(`input[name="cantidades[]"]`);

    inputRecurso.addEventListener('input', actualizarCamposPrioridadFecha);
    inputCantidad.addEventListener('input', actualizarCamposPrioridadFecha);

    actualizarCamposPrioridadFecha();
}


// Mostrar/ocultar prioridad y fecha según stock
function actualizarCamposPrioridadFecha() {
    const inputsRecurso = document.querySelectorAll('#recursosContainer input[list]');
    let mostrarCampos = false;

    inputsRecurso.forEach(input => {
        const datalist = document.getElementById(input.getAttribute('list'));
        const option = Array.from(datalist.options).find(opt => opt.value === input.value);
        if (!option || parseInt(option.dataset.stock || "0") <= 0) {
            mostrarCampos = true;
        }
    });

    document.getElementById('camposPrioridadFecha').style.display = mostrarCampos ? 'block' : 'none';
}

// Enviar formulario recursos al backend
async function enviarFormularioRecursos(formData, esSolicitudCompra = false) {
    try {
        const res = await fetch('../controlador/Mantenimiento.php', {
            method: 'POST',
            body: formData
        });
        const text = await res.text();
        console.log("Respuesta cruda backend:", text);
        const data = JSON.parse(text);

        if (data.success) {
            let mensaje = "";
            if (esSolicitudCompra) {
                mensaje = "✅ Solicitud de compra generada con éxito.\n";
            } else {
                mensaje = "✅ Mantenimiento procesado con éxito.\n";
            }

            if (data.descuentoStock?.length) mensaje += `Stock descontado: ${data.descuentoStock.join(', ')}\n`;
            if (data.solicitudCompra?.length) mensaje += `Solicitud de compra para: ${data.solicitudCompra.join(', ')}\n`;
            if (data.enEspera?.length) mensaje += `En espera por: ${data.enEspera.join(', ')}\n`;

            alert(mensaje);
            cerrarSolicitudRecursos();
            if (typeof actualizarTabla === 'function') actualizarTabla();
            if (window.calendar) calendar.refetchEvents();
        } else {
            alert('❌ Error: ' + data.message);
        }
    } catch (error) {
        alert("⚠️ Error en la comunicación: " + error.message);
    }
}
// Cerrar modal
function cerrarSolicitudRecursos() {
    const modal = document.getElementById('modalSolicitudRecursos');
    modal.style.display = 'none';
    document.getElementById('recursosContainer').innerHTML = '';
    document.getElementById('formularioRecursosRequeridos').reset();
}
async function verificarReposicionesStock() {
    try {
        const res = await fetch('../controlador/Mantenimiento.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ accion: 'verificarReposicionesStock' })
        });

        const data = await res.json();

        // --- DEPURACIÓN: Mostrar exactamente qué responde el backend ---
        console.log("🔎 [verificarReposicionesStock] Respuesta recibida del backend:", data);

        // Normalizamos el array
        const mantenimientosListosArr = Array.isArray(data.mantenimientosListos) ? data.mantenimientosListos : [];

        // Filtramos solo los que el backend marca explícitamente como procesar: true
        const idsListos = mantenimientosListosArr
            .filter(m => m.procesar === true)
            .map(m => m.id_mantenimiento);

        // Guardamos SOLO los IDs realmente listos en sessionStorage
        sessionStorage.setItem('mantenimientosAlertados', JSON.stringify(idsListos));

        // Refrescamos la tabla y el calendario
        if (typeof actualizarTabla === 'function') actualizarTabla();
        if (window.calendar && typeof window.calendar.refetchEvents === 'function') window.calendar.refetchEvents();

        // Advertencia si no es un arreglo (por seguridad)
        if (!Array.isArray(data.mantenimientosListos)) {
            console.warn("⚠️ 'mantenimientosListos' no es un arreglo como se esperaba.");
        }
    } catch (error) {
        console.error('Error al verificar reposiciones de stock:', error);
        if (typeof actualizarTabla === 'function') actualizarTabla();
        if (window.calendar && typeof window.calendar.refetchEvents === 'function') window.calendar.refetchEvents();
    }
}

verificarReposicionesStock();
setInterval(verificarReposicionesStock, 40000);

function prepararModalParaProcesamiento(mantenimiento) {
  // Mostrar el contenido del objeto mantenimiento en consola
  console.log("Contenido del objeto mantenimiento recibido:");
  console.log(mantenimiento);

  // Rellenar los campos con datos
  document.getElementById('proc_id').value = mantenimiento.id;
  document.getElementById('proc_idMantenimientoModal').value = mantenimiento.id;
  document.getElementById('proc_nequipo').value = mantenimiento.equipo ?? mantenimiento.equipo ?? ''; // ajuste
  document.getElementById('proc_fecha').value = mantenimiento.fecha;
  document.getElementById('proc_tipo_equipo').value = mantenimiento.tipo_equipo ?? mantenimiento.tipoEquipo ?? ''; // ajuste
  document.getElementById('proc_tipo').value = mantenimiento.tipo;

  // Mostrar los recursos requeridos
  const container = document.getElementById('proc_recursosContainer');
  container.innerHTML = ''; // Limpiar anteriores

  if (Array.isArray(mantenimiento.recursos)) {
    mantenimiento.recursos.forEach(r => {
      const div = document.createElement('div');
      div.classList.add('form-group');
      div.innerHTML = `
        <label>${r.tipo.toUpperCase()}: ${r.nombre}</label>
        <input type="number" value="${r.cantidad}" readonly />
      `;
      container.appendChild(div);
    });
  } else {
    console.warn("No se encontró un arreglo válido en mantenimiento.recursos");
  }

  // Deshabilitar radios y ocultar botón de añadir recurso
  document.querySelectorAll('input[name="proc_tipoSeleccionado"]').forEach(r => r.disabled = true);
  document.getElementById('proc_addRecursoBtn').style.display = 'none';

  // Ocultar campos de prioridad/fecha límite
  document.getElementById('proc_camposPrioridadFecha').style.display = 'none';

  // Cambiar texto del botón
  const btn = document.getElementById('proc_btnEnviarSolicitud');
  btn.textContent = 'Procesar Mantenimiento';

  // Mostrar modal
  const modal = document.getElementById('modalprocesarmantenimiento');
  if (modal) {
    modal.style.display = 'block';
  } else {
    console.error('Modal no encontrado');
  }
}


async function procesarMantenimientoDesdeModal() {
  console.log("🔧 Botón 'Procesar Mantenimiento' clickeado");

  const id = document.getElementById('proc_idMantenimientoModal')?.value;
  const observaciones = document.getElementById('proc_observacionesSolicitud')?.value;
  const tipo = document.getElementById('proc_tipo')?.value;
  const tipo_equipo = document.getElementById('proc_tipo_equipo')?.value;

  console.log("📝 ID:", id);
  console.log("📝 Observaciones:", observaciones);
  console.log("🛠️ Tipo:", tipo);
  console.log("🔩 Tipo de equipo:", tipo_equipo);

  if (!id || !tipo) {
    alert('Error: datos del mantenimiento incompletos.');
    return;
  }

  if (tipo.toLowerCase() === 'preventivo') {
    // Si es preventivo, cerrar la modal de procesar y mostrar la de tareas preventivas
    window.mantenimientoActualId = id;
    window.observacionesPendientes = observaciones;
    // Cerrar la modal de procesar mantenimiento antes de mostrar la de tareas preventivas
    const modalProcesar = document.getElementById('modalprocesarmantenimiento');
    if (modalProcesar) {
      modalProcesar.style.display = 'none';
    }
    await mostrarTareasPreventivas(tipo_equipo);
    // La función guardarTareasPreventivas será llamada desde el flujo de tareas preventivas
  } else {
    // Si es correctivo, solo enviar id, observaciones y la fecha se pone en backend (NOW)
    try {
      const res = await fetch('../controlador/Mantenimiento.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          accion: 'procesarMantenimientos',
          id: id,
          observaciones: observaciones
          // No se envía recursos, cantidades ni tareas
        })
      });

      const data = await res.json();
      if (data.success) {
        alert('Mantenimiento procesado exitosamente.');
        document.getElementById('modalprocesarmantenimiento').style.display = 'none';
        if (typeof actualizarTabla === 'function') {
          actualizarTabla();
        }
      } else {
        alert('Error al procesar el mantenimiento: ' + (data.message || ''));
      }
    } catch (error) {
      alert('Error de red o del servidor: ' + error.message);
      console.error(error);
    }
  }
}



document.addEventListener('DOMContentLoaded', async () => {
  // Interceptar clic del botón en lugar del submit del formulario
  const botonProcesar = document.getElementById('proc_btnEnviarSolicitud');
  if (botonProcesar) {
    botonProcesar.addEventListener('click', function () {
      console.log("Botón 'Procesar Mantenimiento' clickeado");
      procesarMantenimientoDesdeModal();
    });
  }

  // Código para abrir el modal si hay parámetros en URL
  const params = new URLSearchParams(window.location.search);
  const id = params.get('id');
  const abrirModal = params.get('abrirModal');

  if (id && abrirModal === '1') {
    const res = await fetch('../controlador/Mantenimiento.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ accion: 'obtenerDatosMantenimiento', id })
    });

    const data = await res.json();
    if (data.success) {
      prepararModalParaProcesamiento(data.data);
    }
  }
});


function mostrarTareasPreventivas(tipo_equipo) {
  return new Promise(async (resolve) => {
    // Oculta modal recursos si está abierto
    const modalRecursos = document.getElementById('modalSolicitudRecursos');
    if (modalRecursos) modalRecursos.style.display = 'none';

    // Asegurarse de que la modal de procesar mantenimiento esté cerrada
    const modalProcesar = document.getElementById('modalprocesarmantenimiento');
    if (modalProcesar) modalProcesar.style.display = 'none';

    // Cargar tareas al modal
    let resultado;
    try {
      const res = await fetch('../controlador/Tareas.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'tareasPorTipo', tipo_equipo }),
      });
      resultado = await res.json();
    } catch (error) {
      alert("Error al procesar tareas preventivas");
      resolve(false);
      return;
    }

    if (!resultado.success) {
      alert("No se pudieron cargar las tareas preventivas");
      resolve(false);
      return;
    }

    const tareasContainer = document.getElementById('tareasPreventivasLista');
    tareasContainer.innerHTML = '';

    if (resultado.data.length === 0) {
      tareasContainer.innerHTML = "<p>No hay tareas disponibles para este tipo de equipo.</p>";
    } else {
      resultado.data.forEach((t) => {
        const div = document.createElement('div');
        div.innerHTML = `
          <label>
            <input type="checkbox" name="tareas_preventivas[]" value="${t.id}">
            ${t.descripcion}
          </label>
        `;
        tareasContainer.appendChild(div);
      });
    }

    // Mostrar modal tareas
    const modalTareas = document.getElementById('modalTareasPreventivas');
    modalTareas.style.display = 'block';

    // Botones guardar y cancelar
    const btnGuardar = document.getElementById('btnGuardarTareas');
    const btnCancelar = document.getElementById('btnCancelarTareas');

    // Remover listeners previos si existen
    if (modalTareas._guardarHandler) btnGuardar.removeEventListener('click', modalTareas._guardarHandler);
    if (modalTareas._cancelarHandler) btnCancelar.removeEventListener('click', modalTareas._cancelarHandler);

    // Definir handler guardar
    const guardarHandler = async () => {
      const tareasSeleccionadas = Array.from(document.querySelectorAll('input[name="tareas_preventivas[]"]:checked'));
      if (tareasSeleccionadas.length === 0) {
        alert('Debes seleccionar al menos una tarea preventiva.');
        return;
      }

      const tareas = tareasSeleccionadas.map((input) => ({
        tarea_id: input.value,
        realizada: true,
        fecha: new Date().toISOString(),
      }));

      try {
        // Aquí usa la variable global o pásala desde quien llame a esta función
        const mantenimientoId = window.mantenimientoActualId;
        if (!mantenimientoId) {
          alert('Error: No se ha definido el ID del mantenimiento.');
          return;
        }

        const res = await fetch('../controlador/Mantenimiento.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            accion: 'procesarMantenimiento',
            mantenimiento_id: mantenimientoId,
            observaciones: window.observacionesPendientes || '',
            tareas,
          }),
        });

        const data = await res.json();

        if (data.success) {
          alert('Tareas guardadas con éxito.');
          modalTareas.style.display = 'none';
          resolve(true); // Resuelve la promesa para continuar flujo
        } else {
          alert('Error: ' + data.message);
          resolve(false);
        }
      } catch (e) {
        alert('Error al guardar tareas.');
        resolve(false);
      }
    };

    const cancelarHandler = () => {
      modalTareas.style.display = 'none';
      resolve(false);
    };

    btnGuardar.addEventListener('click', guardarHandler);
    btnCancelar.addEventListener('click', cancelarHandler);

    modalTareas._guardarHandler = guardarHandler;
    modalTareas._cancelarHandler = cancelarHandler;
  });
}
async function guardarTareasPreventivas() {
    const idMantenimiento = window.mantenimientoActualId;
    const observaciones = window.observacionesPendientes || "";

    if (!idMantenimiento) {
        alert("⚠️ No se encontró información del mantenimiento preventivo.");
        return;
    }

    // Recolectar tareas seleccionadas
    const tareasSeleccionadas = Array.from(
        document.querySelectorAll('input[name="tareas_preventivas[]"]')
    )
        .map(input => ({
            tarea_id: input.value,
            realizada: input.checked,
            fecha: new Date().toISOString()
        }))
        .filter(t => t.realizada);

    if (!tareasSeleccionadas.length) {
        alert('Debes seleccionar al menos una tarea preventiva.');
        return;
    }

    // Verificar si tenemos toda la información de recursos y datos generales
    let tieneFormDataRecursos = !!window.formDataRecursosPreventivo;
    let tieneRecursos = false;
    let tieneDatosGenerales = false;

    if (tieneFormDataRecursos) {
        // Comprobamos si el FormData tiene recursos y datos generales
        // Esto depende de cómo se haya construido el FormData en tu flujo
        // Por ejemplo, podrías verificar si existen ciertas claves
        const formData = window.formDataRecursosPreventivo;
        // No hay forma directa de leer claves de FormData, así que intentamos inferirlo
        // Suponemos que si existe 'recursos' y 'id_equipo' o 'id_tipo_mantenimiento', están completos
        let recursosIncluidos = false;
        let datosGeneralesIncluidos = false;
        for (let pair of formData.entries()) {
            if (pair[0] === 'recursos') recursosIncluidos = true;
            if (pair[0] === 'id_equipo' || pair[0] === 'id_tipo_mantenimiento') datosGeneralesIncluidos = true;
        }
        tieneRecursos = recursosIncluidos;
        tieneDatosGenerales = datosGeneralesIncluidos;
    }

    // Si tenemos toda la información (recursos, observaciones y datos generales), flujo normal
    if (tieneFormDataRecursos && tieneRecursos && tieneDatosGenerales) {
        const formData = window.formDataRecursosPreventivo;
        formData.append('observaciones', observaciones);
        formData.append('tareas', JSON.stringify(tareasSeleccionadas));
        formData.append('accion', 'procesarMantenimiento');

        try {
            const res = await fetch('../controlador/Mantenimiento.php', {
                method: 'POST',
                body: formData
            });

            const raw = await res.text();
            console.log("📨 Respuesta cruda del servidor:", raw);

            let data;
            try {
                data = JSON.parse(raw);
            } catch (e) {
                alert('⚠️ Error al interpretar la respuesta del servidor.');
                console.error("❌ Error de parseo JSON:", e);
                return;
            }

            if (data.success) {
                alert('✅ Mantenimiento preventivo procesado con éxito.');
                cerrarModalTareasPreventivas();
                cerrarSolicitudRecursos();
                if (typeof actualizarTabla === 'function') actualizarTabla();
                if (window.calendar) calendar.refetchEvents();

                // Limpiar variables globales
                window.mantenimientoActualId = null;
                window.observacionesPendientes = "";
                window.formDataRecursosPreventivo = null;
            } else {
                alert('❌ Hubo un error: ' + data.message);
            }
        } catch (err) {
            alert('⚠️ Error de comunicación con el servidor.');
            console.error("❌ Error al guardar tareas:", err);
        }
    } else {
        // Si solo hay observaciones y fecha, llamar a la acción procesarMantenimientopreventivo
        try {
            const res = await fetch('../controlador/Mantenimiento.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    accion: 'procesarMantenimientos',
                    mantenimiento_id: idMantenimiento,
                    observaciones: observaciones,
                    tareas: tareasSeleccionadas
                })
            });

            const raw = await res.text();
            console.log("📨 Respuesta cruda del servidor:", raw);

            let data;
            try {
                data = JSON.parse(raw);
            } catch (e) {
                alert('⚠️ Error al interpretar la respuesta del servidor.');
                console.error("❌ Error de parseo JSON:", e);
                return;
            }

            if (data.success) {
                alert('✅ Mantenimiento preventivo procesado con éxito.');
                cerrarModalTareasPreventivas();
                cerrarSolicitudRecursos();
                if (typeof actualizarTabla === 'function') actualizarTabla();
                if (window.calendar) calendar.refetchEvents();

                // Limpiar variables globales
                window.mantenimientoActualId = null;
                window.observacionesPendientes = "";
                window.formDataRecursosPreventivo = null;
            } else {
                alert('❌ Hubo un error: ' + data.message);
            }
        } catch (err) {
            alert('⚠️ Error de comunicación con el servidor.');
            console.error("❌ Error al guardar tareas:", err);
        }
    }
}

function cerrarModalTareasPreventivas() {
    const modal = document.getElementById('modalTareasPreventivas');
    if (modal) modal.style.display = 'none';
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