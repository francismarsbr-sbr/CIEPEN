<?php
session_start();
if (!isset($_SESSION['nombre_usuario'])) {
    header('Location: ../index.php');
    exit();
}
include_once '../modelo/conexion.php';
$conn = Conexion::conectar();

// Obtener datos para los selects
$sql_investigadores = "SELECT p.id, p.nombre, p.apellido FROM persona p 
                      INNER JOIN cargo c ON p.id_cargo = c.id 
                      WHERE c.ncargo = 'Investigador'";
$sql_equipos = "SELECT id, nequipo FROM equipo";
$sql_incidencias = "SELECT id, nincidencia FROM incidencia";

$investigadores = pg_query($conn, $sql_investigadores);
$equipos = pg_query($conn, $sql_equipos);
$incidencias = pg_query($conn, $sql_incidencias);

// Guardar los resultados en arrays para reutilizarlos
$investigadores_array = array();
while($row = pg_fetch_assoc($investigadores)) {
    $investigadores_array[] = $row;
}

$equipos_array = array();
while($row = pg_fetch_assoc($equipos)) {
    $equipos_array[] = $row;
}

$incidencias_array = array();
while($row = pg_fetch_assoc($incidencias)) {
    $incidencias_array[] = $row;
}
?>
<!DOCTYPE HTML>
<html>
<head>
    <title>Orden de Servicio</title>
    <meta charset="utf-8" />
    <link rel="stylesheet" href="assets/css/main.css" />
    <link rel="stylesheet" href="assets/css/style.css" />
    <!-- Agregar FullCalendar CSS -->
    <link href='https://cdn.jsdelivr.net/npm/@fullcalendar/core@4.4.0/main.min.css' rel='stylesheet' />
    <link href='https://cdn.jsdelivr.net/npm/@fullcalendar/daygrid@4.4.0/main.min.css' rel='stylesheet' />
    <link href='https://cdn.jsdelivr.net/npm/@fullcalendar/timegrid@4.4.0/main.min.css' rel='stylesheet' />
    <style>
        .modal { display: none; position: fixed; z-index: 1; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4); overflow: auto; }
        .modal-content { background-color: #fefefe; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 800px; border-radius: 8px; }
        .form-row { display: flex; flex-wrap: wrap; gap: 20px; margin-bottom: 20px; }
        .form-column { flex: 1; min-width: 300px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background-color: #fff; }
        .form-group input:disabled { background-color: #f5f5f5; cursor: not-allowed; color: #666; border: 1px solid #ccc; }
        .form-buttons { text-align: center; margin-top: 20px; }
        .btn-registrar { padding: 8px 16px; margin: 0 5px; border-radius: 4px; cursor: pointer; }
        #calendarioOrdenes { 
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

        /* Estilos para los botones de exportación */
        .export-buttons {
            margin: 20px 0;
            text-align: right;
        }

        .export-buttons button {
            padding: 8px 16px;
            margin-left: 10px;
            border-radius: 4px;
            cursor: pointer;
            color: white;
            border: none;
        }

 

        /* Ajuste para el select en la tabla */
        #tablaOrdenes select  {
            min-width: 120px;
            width: auto;
            padding: 4px;
            color: black;
        }
  
        /* Solo el select tendrá color de fondo según su valor */
        #tablaOrdenes select.pendiente {
            background-color: #FFEB3B;
        }
        #tablaOrdenes select.en-espera {
            background-color: #FF0000;
            color: white;
        }
        #tablaOrdenes select.procesado {
            background-color: #4CAF50;
            color: white;
        }

        /* Las opciones siempre serán blancas */
        #tablaOrdenes select option {
            background-color: white !important;
            color: black !important;
        }

        /* Estilos para eventos del calendario según estatus */
        .fc-event.pendiente {
            background-color: #FFEB3B !important;
            border-color: #FDD835 !important;
            color: #000 !important;
        }
        .fc-event.en-espera {
            background-color: #FF0000 !important;
            border-color: #FF0000 !important;
            color: #fff !important;
        }
        .fc-event.procesado {
            background-color: #4CAF50 !important;
            border-color: #388E3C !important;
            color: #fff !important;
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
    <!-- Agregar librería para exportar a Excel -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.16.9/xlsx.full.min.js"></script>
    <!-- Agregar librería para exportar a PDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.23/jspdf.plugin.autotable.min.js"></script>
    <script>
        function abrirModal() {
            document.getElementById('modalRegistro').style.display = 'block';
            document.getElementById('formularioOrden').reset();
        }

        function exportarExcel() {
            const tabla = document.getElementById('tablaOrdenes');
            const wb = XLSX.utils.table_to_book(tabla, {sheet: "Ordenes de Servicio"});
            XLSX.writeFile(wb, 'ordenes_servicio.xlsx');
        }

        function exportarPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            doc.autoTable({ 
                html: '#tablaOrdenes',
                startY: 20,
                styles: { fontSize: 8 },
                headStyles: { fillColor: [66, 139, 202] }
            });

            doc.save('ordenes_servicio.pdf');
        }
    </script>
</head>
<body class="is-preload">
<div id="page-wrapper">
    <header id="header">
        <div class="logo container">
            <div>
                <h1><a>Gestionar Órdenes de Servicio</a></h1>
            </div>
        </div>
    </header>
    <?php require 'menu.php'; ?>
    <section id="main">
        <div class="container">
            <div class="content">
                <div class="container-principal">
                    <?php if (in_array('Solicitar Orden de servicio', $permisos)): ?>
                    <button onclick="abrirModal()">Registrar</button>
                    <?php endif; ?>
                    <!-- Filtros -->
                    <div class="filtros-container">
                        <div class="filtro">
                            <select id="filtroInvestigador" onchange="aplicarFiltros()">
                                <option value="">Todos los investigadores</option>
                                <?php foreach($investigadores_array as $row): ?>
                                    <option value="<?php echo $row['nombre'] . ' ' . $row['apellido']; ?>"><?php echo $row['nombre'] . ' ' . $row['apellido']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filtro">
                            <select id="filtroEquipo" onchange="aplicarFiltros()">
                                <option value="">Todos los equipos</option>
                                <?php foreach($equipos_array as $row): ?>
                                    <option value="<?php echo $row['nequipo']; ?>"><?php echo $row['nequipo']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filtro">
                            <select id="filtroIncidencia" onchange="aplicarFiltros()">
                                <option value="">Todas las incidencias</option>
                                <?php foreach($incidencias_array as $row): ?>
                                    <option value="<?php echo $row['nincidencia']; ?>"><?php echo $row['nincidencia']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Modal Registro -->
                    <div id="modalRegistro" class="modal">
                        <div class="modal-content">
                        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Orden de Servicio</h2>
                            <form id="formularioOrden">
                                <div class="form-row">
                                    <div class="form-column">
                                        <div class="form-group">
                                            <label>Investigador:</label>
                                            <select id="investigador" name="investigador" required>
                                                <option value="">Seleccione...</option>
                                                <?php foreach($investigadores_array as $row): ?>
                                                    <option value="<?php echo $row['id']; ?>"><?php echo $row['nombre'] . ' ' . $row['apellido']; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Equipo:</label>
                                            <select id="equipo" name="equipo" required>
                                                <option value="">Seleccione...</option>
                                                <?php foreach($equipos_array as $row): ?>
                                                    <option value="<?php echo $row['id']; ?>"><?php echo $row['nequipo']; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Incidencia:</label>
                                            <select id="incidencia" name="incidencia" required>
                                                <option value="">Seleccione...</option>
                                                <?php foreach($incidencias_array as $row): ?>
                                                    <option value="<?php echo $row['id']; ?>"><?php echo $row['nincidencia']; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-column">
                                        <div class="form-group">
                                            <label>Fecha:</label>
                                            <input type="date" id="fecha" name="fecha" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Hora:</label>
                                            <input type="time" id="hora" name="hora" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Observaciones:</label>
                                            <textarea id="observacion" name="observacion" rows="4"></textarea>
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
                            <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Modificar Orden de Servicio</h2>
                            <form id="formularioModificar">
                                <input type="hidden" id="modid" name="modid">
                                <div class="form-row">
                                    <div class="form-column">
                                        <div class="form-group">
                                            <label>Investigador:</label>
                                            <select id="modinvestigador" name="modinvestigador" required>
                                                <option value="">Seleccione...</option>
                                                <?php foreach($investigadores_array as $row): ?>
                                                    <option value="<?php echo $row['id']; ?>"><?php echo $row['nombre'] . ' ' . $row['apellido']; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Equipo:</label>
                                            <select id="modequipo" name="modequipo" required>
                                                <option value="">Seleccione...</option>
                                                <?php foreach($equipos_array as $row): ?>
                                                    <option value="<?php echo $row['id']; ?>"><?php echo $row['nequipo']; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Incidencia:</label>
                                            <select id="modincidencia" name="modincidencia" required>
                                                <option value="">Seleccione...</option>
                                                <?php foreach($incidencias_array as $row): ?>
                                                    <option value="<?php echo $row['id']; ?>"><?php echo $row['nincidencia']; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-column">
                                        <div class="form-group">
                                            <label>Fecha:</label>
                                            <input type="date" id="modfecha" name="modfecha" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Hora:</label>
                                            <input type="time" id="modhora" name="modhora" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Observaciones:</label>
                                            <textarea id="modobservacion" name="modobservacion" rows="4"></textarea>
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

                    <!-- Modal Ver -->
                    <div id="modalVer" class="modal">
                        <div class="modal-content">
                            <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Ver Orden de Servicio</h2>
                            <div class="form-row">
                                <div class="form-column">
                                    <div class="form-group">
                                        <label>ID:</label>
                                        <input type="text" id="verid" disabled>
                                    </div>
                                    <div class="form-group">
                                        <label>Investigador:</label>
                                        <input type="text" id="verinvestigador" disabled>
                                    </div>
                                    <div class="form-group">
                                        <label>Equipo:</label>
                                        <input type="text" id="verequipo" disabled>
                                    </div>
                                    <div class="form-group">
                                        <label>Incidencia:</label>
                                        <input type="text" id="verincidencia" disabled>
                                    </div>
                                </div>
                                <div class="form-column">
                                    <div class="form-group">
                                        <label>Fecha:</label>
                                        <input type="text" id="verfecha" disabled>
                                    </div>
                                    <div class="form-group">
                                        <label>Hora:</label>
                                        <input type="text" id="verhora" disabled>
                                    </div>
                                    <div class="form-group">
                                        <label>Observaciones:</label>
                                        <textarea id="verobservacion" disabled rows="4"></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="form-buttons">
                                <button onclick="cerrarModalVer()">Cerrar</button>
                            </div>
                        </div>
                    </div>
                       <!-- Botones de exportación -->
                       <div class="export-buttons">
                        <button onclick="exportarExcel()"><img src="images/excel.png" height="40px" width="40px"></button>
                        <button onclick="exportarPDF()"><img src="images/pdf.png" height="40px" width="40px"></button>
                    </div>

                    <!-- Tabla -->
                    <table id="tablaOrdenes">
                        <thead>
                            <tr>
                                <th>Investigador</th>
                                <th>Equipo</th>
                                <th>Incidencia</th>
                                <th>Estatus</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>

                    <!-- Calendario -->
                    <div id="calendarioOrdenes"></div>

                    <script>
                        const estatusMap = {
    1: 'pendiente',
    2: 'en-espera',
    3: 'procesado'
};

const nombreToIdMap = {
    'pendiente': 1,
    'en-espera': 2,
    'procesado': 3
};

const modal = document.getElementById('modalRegistro');
const modalModificar = document.getElementById('modalModificar');
const form = document.getElementById('formularioOrden');

function abrirModal() {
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

async function actualizarEstatus(id, estatusNombre, prevValue) {
    const select = document.getElementById(`estatus-${id}`);
    const estatus = nombreToIdMap[estatusNombre] || 1;

    try {
        const formData = new FormData();
        formData.append('accion', 'actualizarEstatus');
        formData.append('id', id);
        formData.append('estatus', estatusNombre);

        const res = await fetch('../controlador/Orden.php', {
            method: 'POST',
            body: formData
        });

        const resultado = await res.json();
        if (resultado.success) {
            alert('Estatus actualizado correctamente');
            select.className = resultado.data;
            select.setAttribute('data-prev-value', resultado.data);
            
            // Actualizar el calendario inmediatamente
            if (window.calendar) {
                window.calendar.refetchEvents();
            }
        } else {
            alert('Error al actualizar el estatus: ' + resultado.message);
            select.value = prevValue;
            select.className = prevValue;
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al actualizar el estatus');
        select.value = prevValue;
        select.className = prevValue;
    }
}

form.addEventListener('submit', async function(e) {
    e.preventDefault();

    const formData = new FormData(form);
    formData.append('accion', 'registrar');

    const res = await fetch('../controlador/Orden.php', {
        method: 'POST',
        body: formData
    });

    const resultado = await res.json();
    alert(resultado.message);
    if (resultado.success) {
        cerrarModal();
        actualizarTabla();
        if (window.calendar) {
            window.calendar.refetchEvents();
        }
    }
});

async function actualizarTabla() {
    const res = await fetch('../controlador/Orden.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar' })
    });
    const resultado = await res.json();

    const tbody = document.querySelector('#tablaOrdenes tbody');
    tbody.innerHTML = '';

    if (resultado.success) {
        resultado.data.forEach(o => {
            const fila = document.createElement('tr');
            const select = document.createElement('select');
            select.id = `estatus-${o.id}`;
            
            const estatus = estatusMap[o.estatus_orden_id] || 'pendiente';
            select.setAttribute('data-prev-value', estatus);
            select.className = estatus;

            select.innerHTML = `
                <option value="pendiente" ${o.estatus_orden_id == 1 ? 'selected' : ''}>Pendiente</option>
                <option value="en-espera" ${o.estatus_orden_id == 2 ? 'selected' : ''}>En Espera</option>
                <option value="procesado" ${o.estatus_orden_id == 3 ? 'selected' : ''}>Procesado</option>
            `;

            select.addEventListener('change', function() {
                const prevValue = this.getAttribute('data-prev-value');
                const newValue = this.value;
                this.className = newValue;
                actualizarEstatus(o.id, newValue, prevValue);
            });

            fila.innerHTML = `
                <td>${o.investigador}</td>
                <td>${o.nequipo}</td>
                <td>${o.nincidencia}</td>
                <td></td>
                <td>
                <?php if (in_array('Ver Orden de servicio', $permisos)): ?>
                    <button onclick="verOrden('${o.id}')">👁</button>
                    <?php endif; ?>
                    <?php if (in_array('Modificar Orden de servicio', $permisos)): ?>
                    <button onclick="modificarOrden('${o.id}')">✏️</button>
                    <?php endif; ?>
                </td>
            `;
            fila.querySelector('td:nth-child(5)').appendChild(select);
            tbody.appendChild(fila);
        });

        aplicarFiltros();
        
        // Actualizar el calendario después de actualizar la tabla
        if (window.calendar) {
            window.calendar.refetchEvents();
        }
    }
}

function aplicarFiltros() {
    const filtroInvestigador = document.getElementById('filtroInvestigador').value.toLowerCase();
    const filtroEquipo = document.getElementById('filtroEquipo').value.toLowerCase();
    const filtroIncidencia = document.getElementById('filtroIncidencia').value.toLowerCase();

    const filas = document.querySelectorAll('#tablaOrdenes tbody tr');

    filas.forEach(fila => {
        const investigador = fila.cells[1].textContent.toLowerCase();
        const equipo = fila.cells[2].textContent.toLowerCase();
        const incidencia = fila.cells[3].textContent.toLowerCase();

        const coincideInvestigador = !filtroInvestigador || investigador.includes(filtroInvestigador);
        const coincideEquipo = !filtroEquipo || equipo.includes(filtroEquipo);
        const coincideIncidencia = !filtroIncidencia || incidencia.includes(filtroIncidencia);

        fila.style.display = coincideInvestigador && coincideEquipo && coincideIncidencia ? '' : 'none';
    });
}

async function verOrden(id) {
    const res = await fetch(`../controlador/Orden.php?id=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const o = resultado.data;
        document.getElementById('verid').value = o.id;
        document.getElementById('verinvestigador').value = o.investigador;
        document.getElementById('verequipo').value = o.nequipo;
        document.getElementById('verincidencia').value = o.nincidencia;
        document.getElementById('verfecha').value = o.fecha;
        document.getElementById('verhora').value = o.hora;
        document.getElementById('verobservacion').value = o.observacion;
        document.getElementById('modalVer').style.display = 'block';
    }
}

async function modificarOrden(id) {
    const res = await fetch(`../controlador/Orden.php?id=${id}`);
    const resultado = await res.json();

    if (resultado.success) {
        const o = resultado.data;
        document.getElementById('modid').value = o.id;
        document.getElementById('modequipo').value = o.id_equipo;
        document.getElementById('modincidencia').value = o.id_incidencia;
        document.getElementById('modfecha').value = o.fecha;
        document.getElementById('modhora').value = o.hora;
        document.getElementById('modobservacion').value = o.observacion;
        modalModificar.style.display = 'block';
    }
}

document.getElementById('formularioModificar').addEventListener('submit', async function (e) {
    e.preventDefault();

    const formData = new FormData(this);
    formData.append('accion', 'modificar');

    const res = await fetch('../controlador/Orden.php', {
        method: 'POST',
        body: formData
    });

    const resultado = await res.json();
    alert(resultado.message);

    if (resultado.success) {
        cerrarModalModificar();
        actualizarTabla();
        if (window.calendar) {
            window.calendar.refetchEvents();
        }
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const calendarEl = document.getElementById('calendarioOrdenes');
    const calendar = new FullCalendar.Calendar(calendarEl, {
        plugins: ['dayGrid', 'timeGrid', 'interaction'],
        initialView: 'dayGridMonth',
        locale: 'es',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: async function (fetchInfo, successCallback, failureCallback) {
            try {
                const res = await fetch('../controlador/Orden.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ accion: 'listar' })
                });
                const data = await res.json();

                if (data.success) {
                    const eventos = data.data.map(o => ({
                        title: `${o.investigador} - ${o.nequipo} (${o.nincidencia})`,
                        start: `${o.fecha}T${o.hora}`,
                        description: o.observacion,
                        className: estatusMap[o.estatus_orden_id] || 'pendiente'
                    }));
                    successCallback(eventos);
                } else {
                    failureCallback(new Error(data.message));
                }
            } catch (error) {
                failureCallback(error);
            }
        },
        eventDidMount: function (info) {
            info.el.title = info.event.extendedProps.description;
        }
    });
    calendar.render();
    window.calendar = calendar;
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