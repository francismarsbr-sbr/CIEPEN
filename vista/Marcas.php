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
    <title>Marcas</title>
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
                <h1><a>Gestionar Marcas</a></h1>
            </div>
        </div>
    </header>
   <?php require 'menu.php'; ?>
    <section id="main">
        <div class="container">
            <div class="content">
                <div class="container-principal">
                    <?php if (in_array('Registrar Marca', $permisos)): ?>
                    <button class="btn-registrar" onclick="abrirModal()">Registrar</button>
                       <?php endif; ?>
                    <!-- Modal Registro -->
                    <div id="modalRegistro" class="modal" style="display:none;">
                        <div class="modal-content">
                        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Registrar Marcas</h2>

                            <form id="formularioMarca">
                                <div class="form-row">
                                    <div class="form-column">
                                        <div class="form-group">
                                            <label for="nmarca">Marca:</label>
                                            <input type="text" name="nmarca" id="nmarca" placeholder="Nombre de la Marca" required>
                                        </div>
                                         </div>
                                </div>
                                <div class="form-buttons">
                                    <button type="submit" class="btn-registrar">Aceptar</button>
                                    <button type="button" class="btn-registrar" onclick="cerrarModal()">Cancelar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <!-- Modal Modificar -->
                    <div id="modalModificar" class="modal">
                        <div class="modal-content">
                        <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Modificar Marca</h2>

                            <form id="formularioModificar">
                                <div class="form-row">
                                    <div class="form-column">
                                        <div class="form-group">
                                            <label for="modid_marca">ID:</label>
                                            <input type="text" name="modid_marca" id="modid_marca" disabled>
                                        </div>
                                        <div class="form-group">
                                            <label for="modnmarca">Marca:</label>
                                            <input type="text" name="modnmarca" id="modnmarca">
                                        </div>
                                        
                                    </div>
                                </div>
                                <div class="form-buttons">
                                    <button type="submit" class="btn-registrar">Guardar</button>
                                    <button type="button" class="btn-registrar" onclick="cerrarModalModificar()">Cancelar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <!-- Modal Ver -->
                    <div id="modalVer" class="modal">
                    <h2 style="text-align: center; font-size: 1.8em; margin-bottom: 20px;">Ver Grado de Instruccion</h2>

                        <div class="modal-content">
                            <div class="form-row">
                                <div class="form-column">
                                    <div class="form-group">
                                        <label for="verid">ID:</label>
                                        <input type="text" name="verid" id="verid_marca" disabled>
                                    </div>
                                    <div class="form-group">
                                        <label for="vernmarca">Marca:</label>
                                        <input type="text" name="vernmarca" id="vernmarca" disabled>
                                    </div>
                                </div>
                                </div>
                            </div>
                            <div class="form-buttons">
                                <button type="button" class="btn-registrar" onclick="cerrarModalVer()">Cerrar</button>
                            </div>
                        </div>
                    </div>

<div style="display: flex; align-items: center; justify-content: space-between;">
    <!-- Filtros -->
    <div class="filtros-tabla" style="display: flex; gap: 10px;">
        <input type="text" id="filtroNombre" placeholder="Buscar por nombre..." oninput="actualizarTabla()">
    <!-- Botón PDF -->
    <a href="../controlador/Reporte_Marca.php" target="_blank">
        <button type="button">
            <img src="images/pdf.png" height="40px" width="40px">
        </button>
    </a>
</div>
</div>
									
									<!-- Tabla de registros -->
                                    <table id="tablaMarca">
                                     <thead>
                                     <tr>
                                      <th>Marca</th>
                                    <th>Acciones</th>
                                    
                                   </tr>
                                     </thead>
                                     <tbody>
                   <!-- Aquí se insertarán los equipos dinámicamente -->
                                             </tbody>
                                        </table>
									</div>
									
									<script>
                                        

     const form = document.getElementById('formularioMarca');
    const formMod = document.getElementById('formularioModificar');

    function abrirModal() {
        document.getElementById('modalRegistro').style.display = 'block';
    }

    // Registrar Marca
    form.addEventListener('submit', async (m) => {
        m.preventDefault();
        const datos = Object.fromEntries(new FormData(form).entries());
        datos.accion = 'registrar';

        const res = await fetch('../controlador/Marcas.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(datos)
        });

        const resultado = await res.json();
        alert(resultado.message);
        if (resultado.success) {
            form.reset();
            cerrarModal();
            actualizarTabla();
        }
    });

    // Guardar modificación
    async function guardarModificacion(event) {
    event.preventDefault();

    const datos = {
        accion: 'modificar',
        modid_marca: document.getElementById('modid_marca').value,
        modnmarca: document.getElementById('modnmarca').value,
        };

    const res = await fetch('../controlador/Marcas.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(datos)
    });

    const resultado = await res.json();
    if (resultado.success) {
        alert('Marca modificada correctamente.');
        cerrarModalModificar();
        actualizarTabla();
    } else {
        alert('Error: ' + resultado.message);
    }
}
    // Actualizar tabla
  async function actualizarTabla() {
    const filtroNombre = document.getElementById('filtroNombre').value.toLowerCase();

    const res = await fetch('../controlador/Marcas.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'listar' })
    });

    const resultado = await res.json();

    if (!resultado.success) {
        alert('Error al cargar las Marcas');
        return;
    }

    const tbody = document.querySelector('#tablaMarca tbody');
    tbody.innerHTML = '';

    resultado.data
        .filter(marca => {
            const coincideNombre = marca.nmarca.toLowerCase().includes(filtroNombre);
    return coincideNombre;
})
        .forEach(marca => {
            const fila = document.createElement('tr');
            fila.innerHTML = `
                <td>${marca.nmarca}</td>
                <td>
                 <?php if (in_array('Modificar Marca', $permisos)): ?>
                    <button title="Modificar" onclick="modificarMarca('${marca.id}')">✏️ </button>
                       <?php endif; ?>
                </td>
            `;
            tbody.appendChild(fila);
        });
}

    // Ver Marca
    async function verMarca(id_marca) {
        const res = await fetch(`../controlador/Marcas.php?id_marca=${id_marca}`);
        const resultado = await res.json();

        if (resultado.success) {
            const marca = resultado.data;
            document.getElementById('verid_marca').value = marca.id_marca;
            document.getElementById('vernmarca').value = marca.nmarca;
            document.getElementById('modalVer').style.display = 'block';
        } else {
            alert(resultado.message);
        }
    }

   // Modificar Marca
    async function modificarMarca(id_marca) {
        try {
            const res = await fetch(`../controlador/Marcas.php?id_marca=${id_marca}`);
            const resultado = await res.json();

            if (resultado.success) {
                const marca = resultado.data;
                document.getElementById("modid_marca").value = marca.id;
                document.getElementById("modnmarca").value = marca.nmarca;
                document.getElementById('modalModificar').style.display = 'block';
            } else {
                throw new Error(resultado.message || 'Error al cargar los datos de la marca');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Error al cargar los datos de la marca: ' + error.message);
        }
    }

    // Cerrar modales
    function cerrarModal() {
        document.getElementById('modalRegistro').style.display = 'none';
        form.reset();
    }

    function cerrarModalVer() {
        document.getElementById('modalVer').style.display = 'none';
    }

    function cerrarModalModificar() {
        document.getElementById('modalModificar').style.display = 'none';
        document.getElementById('formularioModificar').reset();
    }

    // Inicializar tabla y formulario de modificación
    document.addEventListener('DOMContentLoaded', () => {
        actualizarTabla();
        
        // Agregar event listener para el formulario de modificación
        const formModificar = document.getElementById('formularioModificar');
        formModificar.addEventListener('submit', guardarModificacion);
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