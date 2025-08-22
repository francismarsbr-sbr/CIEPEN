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
    <title>Solicitud de Compra</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no" />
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
                <h1><a>Gestionar Solicitud de Compra</a></h1>
            </div>
        </div>
    </header>
   <?php require 'menu.php'; ?>
    <section id="main">
        <div class="container">
            <div class="content">
                <div class="container-principal">
                    <!-- Modal para ver detalles de la solicitud -->
<div id="modalVerSolicitud" style="display: none;" class="modal">
  <div class="modal-content">
    <span class="close" onclick="cerrarModalVer()">×</span>
    <h2>Detalle de Solicitud</h2>
    
    <table id="tablaDetalleSolicitud">
      <thead>
        <tr>
          <th>Tipo de Recurso</th>
          <th>Nombre del Recurso</th>
          <th>Cantidad</th>
          <th>Satisfecho</th>
        </tr>
      </thead>
      <tbody>
        <!-- Contenido dinámico cargado por JS -->
      </tbody>
    </table>

    <div style="margin-top: 15px; text-align: right;">
      <button onclick="cerrarModalVer()">Cerrar</button>
    </div>
  </div>
</div>

                
                 
									<input type="text" id="filtroSolicitudes" placeholder="Filtrar por nombre...">
									<!-- Tabla de registros -->
                                    
                                     <table id="tablaSolicitudes">
  <thead>
    <tr>
      <th>ID</th>
      <th>Solicitado Por</th>
      <th>Prioridad</th>
      <th>Fecha Solicitud</th>
      <th>Estado</th>
      <th>Acciones</th>
    </tr>
  </thead>
  <tbody></tbody>
</table>
									</div>
									
									<script>
                                        

   // Cargar tabla de solicitudes al iniciar
document.addEventListener('DOMContentLoaded', () => {
    actualizarTablaSolicitudes();
});

// Actualizar tabla
async function actualizarTablaSolicitudes() {
    const filtro = document.getElementById('filtroSolicitudes').value.toLowerCase();

    const res = await fetch('../controlador/Solicitudes.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar_solicitudes' })
    });

    const resultado = await res.json();

    if (!resultado.success) {
        alert('Error al cargar las solicitudes');
        return;
    }

    const tbody = document.querySelector('#tablaSolicitudes tbody');
    tbody.innerHTML = '';

    resultado.data
        .filter(sol => {
            const texto = `${sol.solicitado_por} ${sol.prioridad}`.toLowerCase();
            return texto.includes(filtro);
        })
        .forEach(sol => {
            const fila = document.createElement('tr');
            fila.innerHTML = `
                <td>${sol.id}</td>
                <td>${sol.solicitado_por}</td>
                <td>${sol.prioridad}</td>
                <td>${sol.fecha_solicitud}</td>
                <td>${sol.estatus_solicitud}</td>
                <td>
                <?php if (in_array('Ver Solicitud', $permisos)): ?>
                    <button onclick="verDetalleSolicitud(${sol.id})" title="Ver Detalles">👁</button>
                     <?php endif; ?>
                    <?php if (in_array('Exportar Solicitud', $permisos)): ?>
                   <a href="../controlador/Solicitudes.php?descargar=${sol.id}" target="_blank" title="Descargar PDF" class="btn-descargar">
    📄 
</a>
 <?php endif; ?>
                </td>
            `;
            tbody.appendChild(fila);
        });
}

// Ver detalles de la solicitud
async function verDetalleSolicitud(id_solicitud) {
    const res = await fetch('../controlador/Solicitudes.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'ver_detalle', id_solicitud })
    });

    const resultado = await res.json();

    if (resultado.success) {
        const tbody = document.querySelector('#tablaDetalleSolicitud tbody');
        tbody.innerHTML = '';
        resultado.data.forEach(item => {
            const fila = document.createElement('tr');
            fila.innerHTML = `
                <td>${item.tipo_recurso}</td>
                <td>${item.nombre_recurso}</td>
                <td>${item.cantidad}</td>
                <td>${item.satisfecho ? '✅' : '❌'}</td>
            `;
            tbody.appendChild(fila);
        });

        document.getElementById('modalVerSolicitud').style.display = 'block';
    } else {
        alert(resultado.message);
    }
}

// Cerrar modal
function cerrarModalVer() {
    document.getElementById('modalVerSolicitud').style.display = 'none';
}

function verificarSolicitudesAutomaticamente() {
  fetch('../controlador/Mantenimiento.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json'
    },
    body: JSON.stringify({
      accion: 'verificarYActualizarSolicitudes'
    })
  })
  .then(response => response.text()) // ⚠️ primero lo leemos como texto
  .then(text => {
    console.log('📥 Respuesta cruda del servidor:', text); // 🧪 log de depuración
    try {
      const data = JSON.parse(text); // 👈 intentamos convertir a JSON
      if (data.success) {
        console.log('✅ Verificación periódica completada:', data.data);
      } else {
        console.error('❌ Error en verificación periódica:', data.message);
      }
    } catch (error) {
      console.error('❌ Error al parsear JSON:', error);
      console.error('📄 Respuesta no válida como JSON:', text);
    }
  })
  .catch(error => {
    console.error('❌ Error de red al hacer fetch:', error);
  });
}

// Ejecutar una vez al cargar
document.addEventListener('DOMContentLoaded', () => {
  verificarSolicitudesAutomaticamente();
  // Repetir cada 5 minutos (300000 ms)
  setInterval(verificarSolicitudesAutomaticamente, 300000);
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