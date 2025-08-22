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
    <title>Equipos</title>
    <meta charset="utf-8" />
    <link rel="stylesheet" href="assets/css/main.css" />
    <link rel="stylesheet" href="assets/css/style.css" />
    <style>
/* Modal */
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

/* Contenido del modal */
.modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 20px;
    border: 1px solid #888;
    width: 80%;
    max-width: 800px;
    border-radius: 8px;
}

/* Alineación de campos en fila */
.form-row {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 15px;
}

/* Grupos de formulario */
.form-group {
    flex: 1 1 calc(33.333% - 10px); /* Tres campos por fila */
    margin-bottom: 10px;
    min-width: 200px;
}

/* Etiquetas */
.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
    color: #333;
}

/* Campos de entrada */
.form-group input,
.form-group select {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    background-color: #fff;
    box-sizing: border-box;
    font-size: 14px;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #2196F3;
    box-shadow: 0 0 5px rgba(33, 150, 243, 0.3);
}

/* Campos deshabilitados */
.form-group input:disabled {
    background-color: #f5f5f5;
    cursor: not-allowed;
    color: #666;
    border: 1px solid #ccc;
}

/* Estilo de los botones */
.form-buttons {
    text-align: center;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.form-buttons button {
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-weight: bold;
    margin: 0 5px;
    transition: background-color 0.3s ease;
}

.form-buttons button[type="submit"] {
    background-color: #2196F3;
    color: white;
}

.form-buttons button[type="submit"]:hover {
    background-color: #1976D2;
}

.form-buttons button[type="button"] {
    background-color: #6c757d;
    color: white;
}

.form-buttons button[type="button"]:hover {
    background-color: #5a6268;
}

/* Estilo para los campos tipo que se muestran dinámicamente */
.campos-tipo {
    margin-top: 10px;
}

.campos-tipo label {
    display: block;
    margin-bottom: 5px;
    font-weight: normal;
    color: #666;
}

.campos-tipo input[type="text"] {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    box-sizing: border-box;
    margin-bottom: 5px;
    font-size: 14px;
}

.custom-checkbox-container {
  display: inline-block;
  position: relative;
  padding-left: 28px;
  margin-bottom: 0;
  cursor: pointer;
  user-select: none;
}

.custom-checkbox-container input {
  position: absolute;
  opacity: 0;
  height: 0;
  width: 0;
}

.checkmark {
  position: absolute;
  top: 0;
  left: 0;
  height: 20px;
  width: 20px;
  background-color: #eee;
  border: 2px solid #ccc;
  border-radius: 4px;
}

.custom-checkbox-container:hover input ~ .checkmark {
  background-color: #ddd;
}

.custom-checkbox-container input:checked ~ .checkmark {
  background-color: #2196F3;
  border-color: #2196F3;
}

.checkmark:after {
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
/* Responsividad para pantallas pequeñas */
@media screen and (max-width: 768px) {
    .modal-content {
        width: 95%;
        margin: 10% auto;
        padding: 15px;
    }

    .form-row {
        flex-direction: column;
        gap: 10px;
    }

    .form-group {
        flex: 1 1 100%;
        min-width: 100%;
    }

    .form-buttons {
        margin-top: 15px;
    }

    .form-buttons button {
        width: 100%;
        margin: 5px 0;
    }
}

/* Responsividad para pantallas medianas */
@media screen and (max-width: 1024px) and (min-width: 769px) {
    .form-group {
        flex: 1 1 calc(50% - 10px); /* Dos campos por fila en tablets */
    }
}

    </style>
</head>
<body class="is-preload">
<div id="page-wrapper">
    <header id="header">
        <div class="logo container">
            <div>
                <h1><a>Gestionar Equipos</a></h1>
            </div>
        </div>
    </header>
    <?php require 'menu.php'; ?>
    <section id="main">
        <div class="container">
            <div class="content">
                <div class="container-principal">
                <?php if (in_array('Registrar Equipo', $permisos)): ?>
                <button onclick="abrirModal()">Registrar</button>
                <?php endif; ?>
<!-- Modal Registro -->
<div id="modalRegistro" class="modal">
    <div class="modal-content">
        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Equipo</h2>
        <form id="formularioEquipo" class="form-tres-columnas">
            <!-- Fila 1: Serial, Nombre, Modelo, Marca -->
            <div class="form-row">
                <div class="form-group">
                    <label for="serial">Serial:</label>
                    <input type="text" id="serial" required>
                </div>
                <div class="form-group">
                    <label for="nequipo">Nombre:</label>
                    <input type="text" id="nequipo" required>
                </div>
                <div class="form-group">
                    <label for="id_modelo">Modelo:</label>
                    <select id="id_modelo" required></select>
                </div>
                <div class="form-group">
                    <label for="id_marca">Marca:</label>
                    <select id="id_marca" required></select>
                </div>
            </div>

            <!-- Fila 2: Categoria, Tiempo de uso, Tipo -->
            <div class="form-row">
                <div class="form-group">
                    <label for="categoria_id">Categoria:</label>
                    <select id="categoria_id" name="categoria_id" required>
                        <option value="">Seleccione...</option>
                        <?php
                        include_once '../modelo/conexion.php';
                        $conn = Conexion::conectar();
                        $query = "SELECT id, nombre FROM categoria";
                        $result = pg_query($conn, $query);
                        while ($row = pg_fetch_assoc($result)) {
                            echo "<option value='" . $row['id'] . "'>" . $row['nombre'] . "</option>";
                        }
                        pg_free_result($result);
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="tiempo_uso_limite">Tiempo límite de uso (horas):</label>
                    <select id="tiempo_uso_limite" name="tiempo_uso_limite" required>
                        <option value="">Seleccione...</option>
                        <option value="600">10 horas</option>
                        <option value="1200">20 horas</option>
                        <option value="1800">30 horas</option>
                        <option value="2400">40 horas</option>
                        <option value="3000">50 horas</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="id_tipo">Tipo:</label>
                    <select id="id_tipo" required onchange="mostrarCamposTipo()">
                        <option value="">Seleccione</option>
                        <option value="1" id="electrico">Eléctrico</option>
                        <option value="2" id="mecanico">Mecánico</option>
                        <option value="3" id="refrigeracion">Refrigeración</option>
                    </select>
                </div>
                
            </div>

            <!-- Campos que se muestran según el tipo seleccionado -->
            <div id="tipo_electrico" class="campos-tipo" style="display: none;">
                <div class="form-row">
                    <div class="form-group">
                        <label for="voltaje_electrico">Voltaje:</label>
                        <input type="text" id="voltaje_electrico">
                    </div>
                    <div class="form-group">
                        <label for="potencia">Potencia:</label>
                        <input type="text" id="potencia">
                    </div>
                    <div class="form-group">
                        <label for="consumo_electrico">Consumo:</label>
                        <input type="text" id="consumo_electrico">
                    </div>
                    <div class="form-group">
                        <label for="rpm">RPM:</label>
                        <input type="text" id="rpm">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="frecuencia">Frecuencia:</label>
                        <input type="text" id="frecuencia">
                    </div>
                    <div class="form-group">
                        <!-- Espacio vacío para mantener alineación -->
                    </div>
                    <div class="form-group">
                        <!-- Espacio vacío para mantener alineación -->
                    </div>
                    <div class="form-group">
                        <!-- Espacio vacío para mantener alineación -->
                    </div>
                </div>
            </div>

            <div id="tipo_mecanico" class="campos-tipo" style="display: none;">
                <div class="form-row">
                    <div class="form-group">
                        <label for="rvm">RVM:</label>
                        <input type="text" id="rvm" name="rvm">
                    </div>
                    <div class="form-group">
                        <!-- Espacio vacío para mantener alineación -->
                    </div>
                    <div class="form-group">
                        <!-- Espacio vacío para mantener alineación -->
                    </div>
                    <div class="form-group">
                        <!-- Espacio vacío para mantener alineación -->
                    </div>
                </div>
            </div>

            <div id="tipo_refrigeracion" class="campos-tipo" style="display: none;">
                <div class="form-row">
                    <div class="form-group">
                        <label for="voltaje_refrigeracion">Voltaje:</label>
                        <input type="text" id="voltaje_refrigeracion">
                    </div>
                    <div class="form-group">
                        <label for="consumo_refrigeracion">Consumo:</label>
                        <input type="text" id="consumo_refrigeracion">
                    </div>
                    <div class="form-group">
                        <label for="btu">BTU:</label>
                        <input type="text" id="btu">
                    </div>
                    <div class="form-group">
                        <!-- Espacio vacío para mantener alineación -->
                    </div>
                </div>
            </div>

            <!-- Botones para guardar o cancelar -->
            <div class="form-buttons-modal">
                <button type="submit">Guardar</button>
                <button type="button" onclick="cerrarModal()">Cancelar</button>
            </div>
        </form>
    </div>
</div>


<!-- Modal Modificar -->
<div id="modalModificar" class="modal">
    <div class="modal-content">
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Modificar Equipos</h2>
        <form id="formularioModificar">
            <input type="hidden" id="modid">
            <div class="form-group"><label>Serial:</label><input type="text" name="modserial" id="modserial" required></div>
            <div class="form-group"><label>Nombre:</label><input type="text" name="modnequipo" id="modnequipo" required></div>
            <div class="form-group"><label>Modelo:</label><select name="modmodelo" id="modmodelo" required></select></div>
            <div class="form-group"><label>Marca:</label><select name="modmarca" id="modmarca" required></select></div>
            <div class="form-group"><label>Tipo:</label><select name="modtipo" id="modtipo" required></select></div>
            <div class="form-group"><label for="modcategoria">Categoria:</label>
                    <select id="modcategoria" name="modcategoria" required>
                        <option value="">Seleccione...</option>
                        <?php
                        include_once '../modelo/conexion.php';
                        $conn = Conexion::conectar();
                        $query = "SELECT id, nombre FROM categoria";
                        $result = pg_query($conn, $query);
                        while ($row = pg_fetch_assoc($result)) {
                            echo "<option value='" . $row['id'] . "'>" . $row['nombre'] . "</option>";
                        }
                        pg_free_result($result);
                        ?>
                    </select></div>
                         <div class="form-group">
        <label for="modtiempo_uso_limite">Tiempo límite de uso (horas):</label>
       <select id="modtiempo_uso_limite" name="modtiempo_uso_limite" required>
        <option value="">Seleccione...</option>
        <option value="600">10 horas</option>
        <option value="1200">20 horas</option>
        <option value="1800">30 horas</option>
        <option value="2400">40 horas</option>
        <option value="3000">50 horas</option>
       </select>
    </div>
            <div class="form-group">
        <label>Componentes:</label>
        <div id="componentes-checkboxes-modificar">
          </div>
      </div>
            <div class="form-group"><label>Estatus:</label><select name="modestatus" id="modestatus" required></select></div>
            <div class="form-buttons">
                <button type="submit">Guardar</button>
                <button type="button" onclick="cerrarModalModificar()">Cancelar</button>
            </div>
        </form>
    </div>
</div>
<div id="modalVer" class="modal">
    <div class="modal-content">
    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Ver Equipos</h2>
        <div class="form-group"><label>ID:</label><input type="text" id="verid" disabled></div>
        <div class="form-group"><label>Serial:</label><input type="text" id="verserial" disabled></div>
        <div class="form-group"><label>Nombre:</label><input type="text" id="vernequipo" disabled></div>
        <div class="form-group"><label>Modelo:</label><input type="text" id="vermodelo" disabled></div>
        <div class="form-group"><label>Marca:</label><input type="text" id="vermarca" disabled></div>
        <div class="form-group"><label>Tipo:</label><input type="text" id="vertipo" disabled></div>
        <div class="form-group"><label>Categoria:</label><input type="text" id="vercategoria" disabled></div>
            <div class="form-group"><label>Tiempo límite de uso (horas):</label><input type="text" id="vertiempo_uso_limite" disabled></div>
        <div class="form-group">
        <label>Componentes:</label>
        <div id="componentes-checkboxes-ver" disabled>
          </div>
          </div>
        <div class="form-group"><label>Estatus:</label><input type="text" id="verestatus" disabled></div>
        <div class="form-buttons">
            <button onclick="cerrarModalVer()">Cerrar</button>
        </div>
    </div>
</div>
<!-- MODAL ASIGNAR COMPONENTES -->
<div id="modalAsignarComponentes" class="modal" style="display: none;">
  <div class="modal-content">
   <h3 id="tituloModalAsignar">Asignar Componentes al Equipo</h3>
    <input type="hidden" id="equipoIdParaAsignar">

    <table id="tablaSeleccionComponentes" style="width: 100%; border-collapse: collapse;">
      <thead>
        <tr>
          <th>Seleccionar</th>
          <th>Código</th>
          <th>Nombre</th>
          <th>Modelo</th>
          <th>Marca</th>
          <th>Categoría</th>
          <th>Detalles</th>
          <th>Estado</th>
        </tr>
      </thead>
      <tbody>
        <!-- Se llenará con JS -->
      </tbody>
      
    </table>

    <button onclick="guardarComponentesAsignados()">Guardar</button>
    <button onclick="cerrarModalAsignar()">Cancelar</button>
  </div>
</div>
<div id="modalDesasignar" class="modal" style="display:none;">
  <div class="modal-content">
    <h3>Desasignar Componente</h3>
    <input type="hidden" id="idComponenteDesasignar">
    <input type="hidden" id="idEquipoDesasignar">

    <label for="fechaDesasignacion">Fecha de desasignación:</label>
    <input type="date" id="fechaDesasignacion"><br>

    <label for="justificacionDesasignacion">Justificación:</label>
    <textarea id="justificacionDesasignacion" rows="4"></textarea><br>

    <button onclick="confirmarDesasignacion()">Confirmar</button>
    <button onclick="document.getElementById('modalDesasignar').style.display='none'">Cancelar</button>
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
    <a href="../controlador/Reporte_Equipo.php" target="_blank">
        <button type="button">
            <img src="images/pdf.png" height="40px" width="40px">
        </button>
    </a>
</div>
<!-- Tabla -->
<table id="tablaEquipo">
    <thead>
        <tr>
            <th>Nombre</th>
            <th>Tipo</th>
            <th>Estatus</th>
            <th></th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>

    
									
									<script>
                                        
const modal = document.getElementById('modalRegistro');
const form = document.getElementById('formularioEquipo');

function abrirModal() {
    cargarSelects(); // Carga select de modelo, marca, tipo y estatus
    mostrarCamposTipo();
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
    document.getElementById('modalModificar').style.display = 'none';
    document.getElementById('formularioModificar').reset();
}

/// Cargar selects desde el backend
async function cargarSelects() {
    const urls = [
        { url: '/CIEPEN/controlador/Modelos.php', key: 'id_modelo', val: 'id', text: 'nmodelo' },
        { url: '../controlador/Marcas.php', key: 'id_marca', val: 'id', text: 'nmarca' },
        { url: '../controlador/Tipo.php', key: 'id_tipo', val: 'id_tipo', text: 'ntipo' },
        { url: '../controlador/Estatus.php', key: 'id_estatus', val: 'id_estatus', text: 'nestatus' }
    ];

    const results = await Promise.all(
        urls.map(async ({ url }) => {
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    body: JSON.stringify({ accion: 'listar' }),
                    headers: { 'Content-Type': 'application/json' }
                });
                const text = await res.text();
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error(`❌ Respuesta no válida de ${url}:`, text);
                    return { data: [] }; // evita romper la app
                }
            } catch (err) {
                console.error(`❌ Error de red con ${url}:`, err);
                return { data: [] };
            }
        })
    );

    // Asignar cada uno
    llenarSelect('id_modelo', results[0].data, 'id', 'nmodelo');
    llenarSelect('id_marca', results[1].data, 'id', 'nmarca');
    llenarSelect('id_tipo', results[2].data, 'id_tipo', 'ntipo');
    llenarSelect('id_estatus', results[3].data, 'id_estatus', 'nestatus');
}

function llenarSelect(id, data, valKey, textKey) {
    const select = document.getElementById(id);
    select.innerHTML = '<option value="">Seleccione...</option>';
    (data || []).forEach(item => {
        const option = document.createElement('option');
        option.value = item[valKey];
        option.textContent = item[textKey];
        select.appendChild(option);
    });
}


function mostrarCamposTipo() {
    const tipo = document.getElementById("id_tipo").value;

    // Oculta todos los bloques
    document.getElementById("tipo_electrico").style.display = "none";
    document.getElementById("tipo_mecanico").style.display = "none";
    document.getElementById("tipo_refrigeracion").style.display = "none";

    // Muestra solo el que corresponde
    if (tipo === "1") {
        document.getElementById("tipo_electrico").style.display = "block";
    } else if (tipo === "2") {
        document.getElementById("tipo_mecanico").style.display = "block";
    } else if (tipo === "3") {
        document.getElementById("tipo_refrigeracion").style.display = "block";
    }
}

// Guardar equipo
form.addEventListener('submit', async function(e) {
  e.preventDefault();

  const tipoSeleccionado = document.getElementById('id_tipo').value;
  const componentesSeleccionados = Array.from(document.querySelectorAll('#componentes-checkboxes input[type="checkbox"]:checked'))
    .map(checkbox => checkbox.value);

  const datos = {
    accion: 'registrar',
    nequipo: document.getElementById('nequipo').value,
    serial: document.getElementById('serial').value,
    id_modelo: document.getElementById('id_modelo').value,
    id_marca: document.getElementById('id_marca').value,
    id_tipo: tipoSeleccionado,
    categoria_id: document.getElementById('categoria_id').value,
    tiempo_uso_limite: document.getElementById('tiempo_uso_limite').value,
  };

  // Campos opcionales según tipo (tu código existente)
  if (tipoSeleccionado === "1") {
    datos.voltaje = document.getElementById('voltaje_electrico').value || null;
    datos.potencia = document.getElementById('potencia').value || null;
    datos.consumo = document.getElementById('consumo_electrico').value || null;
    datos.rpm = document.getElementById('rpm').value || null;
    datos.frecuencia = document.getElementById('frecuencia').value || null;
  } else if (tipoSeleccionado === "2") {
    datos.rvm = document.getElementById('rvm').value || null;
  } else if (tipoSeleccionado === "3") {
    datos.voltaje = document.getElementById('voltaje_refrigeracion').value || null;
    datos.consumo = document.getElementById('consumo_refrigeracion').value || null;
    datos.btu = document.getElementById('btu').value || null;
  }

  console.log("Datos que se enviarán:", datos); // Verifica que los IDs de componentes estén incluidos

  try {
    const res = await fetch('../controlador/Equipo.php', {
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
    alert('Error al guardar el equipo');
  }
});

async function verEquipo(id) {
  const resEquipo = await fetch(`../controlador/Equipo.php?id=${id}`);
  const resultadoEquipo = await resEquipo.json();

  if (resultadoEquipo.success) {
    const equipo = resultadoEquipo.data;
    document.getElementById('verid').value = equipo.id;
    document.getElementById('vernequipo').value = equipo.nequipo;
    document.getElementById('verserial').value = equipo.serial;
    document.getElementById('vermodelo').value = equipo.nmodelo;
    document.getElementById('vermarca').value = equipo.nmarca;
    document.getElementById('vertipo').value = equipo.ntipo;
    document.getElementById('vercategoria').value = equipo.nombre_categoria;
    const tiempoInput = document.getElementById('vertiempo_uso_limite');
if (tiempoInput) {
    const horas = parseInt(equipo.tiempo_uso_limite) / 60;
    tiempoInput.value = horas + ' horas';
}
    document.getElementById('verestatus').value = equipo.id_estatus;
  }
}

async function modificarEquipo(id) {
  const resEquipo = await fetch(`../controlador/Equipo.php?id=${id}`);
  const resultadoEquipo = await resEquipo.json();

  if (resultadoEquipo.success) {
    const equipo = resultadoEquipo.data;
    document.getElementById('modid').value = equipo.id;
    document.getElementById('modnequipo').value = equipo.nequipo;
    document.getElementById('modserial').value = equipo.serial;
    document.getElementById('modcategoria').value = equipo.categoria_id;
    document.getElementById('modtiempo_uso_limite').value = equipo.tiempo_uso_limite;

    await cargarSelectsModificar();
    document.getElementById('modmodelo').value = equipo.id_modelo;
    document.getElementById('modmarca').value = equipo.id_marca;
    document.getElementById('modtipo').value = equipo.id_tipo;
    document.getElementById('modestatus').value = equipo.id_estatus;

    document.getElementById('modalModificar').style.display = 'block';
  }
}


async function cambiarEstatus(id, estatusActual) {
  const nuevo = estatusActual.toLowerCase() === 'activo' ? '2' : '1';
  const confirmar = confirm(`¿Deseas ${nuevo === '2' ? 'inactivar' : 'activar'} este Equipo?`);
  if (!confirmar) return;

  const res = await fetch('../controlador/Equipo.php', {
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

// Tu función cargarSelectsModificar está bien así:
async function cargarSelectsModificar() {
    const [modelos, marcas, tipos, estatus] = await Promise.all([
        fetch('../controlador/Modelos.php', { method: 'POST', body: JSON.stringify({ accion: 'listar' }), headers: { 'Content-Type': 'application/json' } }).then(r => r.json()),
        fetch('../controlador/Marcas.php', { method: 'POST', body: JSON.stringify({ accion: 'listar' }), headers: { 'Content-Type': 'application/json' } }).then(r => r.json()),
        fetch('../controlador/Tipo.php', { method: 'POST', body: JSON.stringify({ accion: 'listar' }), headers: { 'Content-Type': 'application/json' } }).then(r => r.json()),
        fetch('../controlador/Estatus.php', { method: 'POST', body: JSON.stringify({ accion: 'listar' }), headers: { 'Content-Type': 'application/json' } }).then(r => r.json())
    ]);

    llenarSelect('modmodelo', modelos.data, 'id', 'nmodelo');
    llenarSelect('modmarca', marcas.data, 'id', 'nmarca');
    llenarSelect('modtipo', tipos.data, 'id_tipo', 'ntipo');
    llenarSelect('modestatus', estatus.data, 'id_estatus', 'nestatus');
}

document.getElementById('formularioModificar').addEventListener('submit', async function(e) {
    e.preventDefault();

    const idEquipo = document.getElementById('modid').value;
    const tipoSeleccionado = document.getElementById('modtipo').value;
    const componentesSeleccionados = Array.from(document.querySelectorAll('#componentes-checkboxes-modificar input[type="checkbox"]:checked'))
        .map(checkbox => checkbox.value);

    const datosModificacion = {
        accion: 'modificar', // Asumiendo que tu PHP espera 'modificar'
        id_equipo: parseInt(idEquipo),
        nequipo: document.getElementById('modnequipo').value,
        serial: document.getElementById('modserial').value,
        id_modelo: parseInt(document.getElementById('modmodelo').value),
        id_marca: parseInt(document.getElementById('modmarca').value),
        id_tipo: parseInt(tipoSeleccionado),
        categoria_id: parseInt(document.getElementById('modcategoria').value), // Importante: Asegúrate de que modcategoria exista y tenga valor
        tiempo_uso_limite: parseInt(document.getElementById('modtiempo_uso_limite').value), // Importante: Asegúrate de que modtiempo_uso_limite exista y tenga valor
        id_estatus: parseInt(document.getElementById('modestatus').value),
    };

    console.log("Datos que se enviarán para modificación:", datosModificacion); // Para depuración

    try {
        // --- TODO ESTE BLOQUE DEBE ESTAR DENTRO DEL TRY ---
        const res = await fetch('../controlador/Equipo.php', {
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
            alert('Error al modificar el equipo: ' + resultado.message);
        }
    } catch (error) {
        console.error('Error al modificar:', error);
        alert('Error de conexión al modificar el equipo.');
    }
});

// Asegúrate de tener una función cerrarModalModificar() definida en tu código
function cerrarModalModificar() {
  document.getElementById('modalModificar').style.display = 'none';
}

// Asegúrate de tener una función llenarSelect() definida en tu código
function llenarSelect(selectId, data, valueKey, textKey) {
  const selectElement = document.getElementById(selectId);
  selectElement.innerHTML = '<option value="">Seleccione</option>';
  if (data) {
    data.forEach(item => {
      const option = document.createElement('option');
      option.value = item[valueKey];
      option.textContent = item[textKey];
      selectElement.appendChild(option);
    });
  }
}



// Cargar tabla inicial
document.addEventListener('DOMContentLoaded', () => {
    actualizarTabla();
});

async function actualizarTabla() {
    const res = await fetch('../controlador/Equipo.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar' })
    });
    const resultado = await res.json();

    const tbody = document.querySelector('#tablaEquipo tbody');
    tbody.innerHTML = '';

    if (resultado.success) {
        resultado.data.forEach(e => {
            const fila = document.createElement('tr');
            fila.innerHTML = `
                <td>${e.nequipo}</td>
                <td>${e.ntipo}</td>
                <td>${e.estatus}</td>
                <td>
              <button onclick="abrirModalAsignarComponentes('${e.id}', '${e.nequipo}')">🧩 Componentes</button>
                </td>
                <td>
                    <button onclick="verEquipo('${e.id}')">👁</button>
                    <button onclick="modificarEquipo('${e.id}')">✏️</button>
                    <button onclick="cambiarEstatus('${e.id}', '${e.estatus}')">
                        ${e.estatus.toLowerCase() === 'activo' ? '⛔' : '✅'}
                    </button>
                    
                </td>
            `;
            tbody.appendChild(fila);
        });
    }
}

async function abrirModalAsignarComponentes(idEquipo, nequipo) {
    document.getElementById('equipoIdParaAsignar').value = idEquipo;
    document.getElementById('tituloModalAsignar').textContent = `Asignar Componentes al Equipo: ${nequipo}`;

    const res = await fetch('../controlador/Componente_Fisico.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar_con_detalles', id_equipo: idEquipo })
    });

    const data = await res.json();

    if (!data.success) {
        alert('Error al cargar componentes');
        return;
    }

    const tbody = document.querySelector('#tablaSeleccionComponentes tbody');
    tbody.innerHTML = '';

    data.data.forEach(comp => {
        const fila = document.createElement('tr');

        let checked = '';
        let disabled = '';

        // Marcar si está asignado al equipo actual
        if (comp.estado === 'asignado' && comp.equipo_id == idEquipo) {
            checked = 'checked';
        }

        fila.innerHTML = `
            <td>
                <label class="custom-checkbox-container">
                    <input type="checkbox" name="componentes[]" value="${comp.id}" ${checked} ${disabled} onchange="confirmarSeleccion(this)">
                    <span class="checkmark"></span>
                </label>
            </td>
            <td>${comp.codigo_interno}</td>
            <td>${comp.ncomponente}</td>
            <td>${comp.modelo}</td>
            <td>${comp.marca}</td>
            <td>${comp.tipo_nombre}</td>
            <td>${comp.detalle}</td>
            <td>${comp.estado}</td>
        `;

        tbody.appendChild(fila);
    });

    document.getElementById('modalAsignarComponentes').style.display = 'block';
}

function cerrarModalAsignar() {
    document.getElementById('modalAsignarComponentes').style.display = 'none';
}

function confirmarSeleccion(checkbox) {
  if (checkbox.checked) {
    const confirmado = confirm("¿Está seguro de asignar este componente al equipo?");
    if (!confirmado) {
      checkbox.checked = false;
    }
  } else {
    const confirmado = confirm("¿Está seguro de DESASIGNAR este componente del equipo?");
    if (!confirmado) {
      checkbox.checked = true;
    } else {
      // Mostrar modal de desasignación (fecha + justificación)
      const componenteId = checkbox.value;
      const equipoId = document.getElementById('equipoIdParaAsignar').value;

      abrirModalDesasignacion(componenteId, equipoId);
    }
  }
}

function guardarComponentesAsignados() {
  const equipoId = document.getElementById('equipoIdParaAsignar').value;
  const checkboxes = document.querySelectorAll('#tablaSeleccionComponentes tbody input[type="checkbox"]:checked');

  if (checkboxes.length === 0) {
    alert("Debe seleccionar al menos un componente.");
    return;
  }

  const componentesSeleccionados = Array.from(checkboxes).map(c => c.value);

  fetch('../controlador/Equipo.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      accion: 'asignarComponentes',
      id_equipo: equipoId,
      componentes: componentesSeleccionados
    })
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      alert("✅ Se ha asignado el/los componente(s) correctamente.");
      cerrarModalAsignar();
      actualizarTabla();
    } else {
      alert("❌ Error al asignar componentes: " + data.message);
    }
  })
  .catch(error => {
    console.error("Error:", error);
    alert("❌ Ocurrió un error al asignar los componentes.");
  });
}

function abrirModalDesasignacion(idComponente, idEquipo) {
  document.getElementById('idComponenteDesasignar').value = idComponente;
  document.getElementById('idEquipoDesasignar').value = idEquipo;
  document.getElementById('fechaDesasignacion').value = new Date().toISOString().split('T')[0];
  document.getElementById('modalDesasignar').style.display = 'block';
}

function cerrarModalDesasignar() {
    document.getElementById('modalDesasignar').style.display = 'none';
}

async function confirmarDesasignacion() {
  const idComponente = document.getElementById('idComponenteDesasignar').value;
  const idEquipo = document.getElementById('idEquipoDesasignar').value;
  const fecha = document.getElementById('fechaDesasignacion').value;
  const justificacion = document.getElementById('justificacionDesasignacion').value;

  if (!fecha || !justificacion.trim()) {
    alert('Por favor complete todos los campos requeridos.');
    return;
  }

  try {
    const res = await fetch('../controlador/Componente_Fisico.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        accion: 'desasignar_componente',
        id_equipo: idEquipo,
        id_componente: idComponente,
        fecha_desasignacion: fecha,
        justificacion: justificacion
      })
    });

    if (!res.ok) {
      throw new Error(`HTTP error! status: ${res.status}`);
    }

    const data = await res.json();
    
    if (data.success) {
      alert(data.mensaje || 'Componente desasignado correctamente.');
      document.getElementById('modalDesasignar').style.display = 'none';
      document.getElementById('justificacionDesasignacion').value = '';
      
      // Recargar el modal de componentes con los datos actualizados
      const nombreEquipo = document.getElementById('tituloModalAsignar').textContent.replace('Asignar Componentes al Equipo: ', '');
      await abrirModalAsignarComponentes(idEquipo, nombreEquipo);
      
      // También actualizar la tabla principal de equipos
      await actualizarTabla();
    } else {
      alert(data.mensaje || 'Error al desasignar el componente.');
    }

  } catch (error) {
    console.error('❌ Error en fetch:', error);
    alert('Ocurrió un error al intentar desasignar el componente. Verifique la conexión.');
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