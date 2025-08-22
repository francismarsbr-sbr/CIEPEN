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
    <title>Reportes</title>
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
        /* Ajuste para los selects dinámicos uno al lado del otro */
        .filtros-row {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 10px;
        }
        .filtros-row .filtro-col {
            flex: 1 1 200px;
            min-width: 180px;
        }
        @media screen and (max-width: 768px) {
            .modal-content { width: 95%; margin: 10% auto; }
            .form-column { min-width: 100%; }
            .filtros-row { flex-direction: column; gap: 0; }
            .filtros-row .filtro-col { min-width: 100%; }
        }
    </style>
</head>
  </header>

  <?php require 'menu.php'; ?>

  <section id="main">
    <div class="container">
      <div class="content">

        <div class="container-principal">
          <h2 style="text-align: center;">📊 Reportes Dinámicos</h2>

          <!-- Formulario de Reportes -->
          <form id="formularioReporte" method="POST" action="../controlador/Reporte.php" target="_blank">
            <div class="form-row">

              <div class="form-group">
                <label for="modulo">📁 Módulo:</label>
                <select name="modulo" id="modulo" required>
                  <option value="">-- Seleccione --</option>
                  <option value="marcas">Marcas</option>
                  <option value="modelos">Modelos</option>
                  <option value="mantenimiento">Mantenimiento</option>
                  <option value="equipos">Equipos</option>
                  <option value="consumibles">Consumibles</option>
                  <option value="repuestos">Repuestos</option>
                </select>
              </div>

              <div class="form-group">
                <label for="tipo_reporte">📝 Tipo de Reporte:</label>
                <select name="tipo_reporte" id="tipo_reporte" required>
                  <option value="">-- Seleccione módulo primero --</option>
                </select>
              </div>

              <div id="filtrosExtras" class="form-group" style="margin-top: 10px;"></div>

              <div class="form-buttons" style="margin-top: 20px;">
                <button type="submit" class="btn-registrar" id="btnGenerarReporte">📥 Generar PDF</button>
              </div>
            </div>
          </form>

        </div>
      </div>
    </div>
  </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const moduloSelect = document.getElementById("modulo");
    const tipoReporteSelect = document.getElementById("tipo_reporte");
    const filtrosContainer = document.getElementById("filtrosExtras");
    const btnGenerar = document.getElementById("btnGenerarReporte");
    const formulario = document.getElementById("formularioReporte");

    const tiposPorModulo = {
        mantenimiento: ['Por fecha', 'Estatus', 'Técnico'],
        equipos: ['Inventario', 'Por tipo', 'Por ubicación'],
        consumibles: ['Entradas', 'Salidas', 'Por fecha'],
        repuestos: ['Existencias', 'Movimientos', 'Bajo stock']
    };

    // Variable para guardar el último módulo seleccionado
    let ultimoModuloSeleccionado = "";

    moduloSelect.addEventListener("change", () => {
        const modulo = moduloSelect.value;
        tipoReporteSelect.innerHTML = '<option value="">-- Seleccione --</option>';

        if (!tiposPorModulo[modulo]) return;

        tiposPorModulo[modulo].forEach(tipo => {
            const option = document.createElement("option");
            option.value = tipo.toLowerCase().replace(/\s/g, "_").normalize("NFD").replace(/[\u0300-\u036f]/g, ""); // Quitar acentos
            option.textContent = tipo;
            tipoReporteSelect.appendChild(option);
        });

        filtrosContainer.innerHTML = '';
        filtrosContainer.style.display = 'none';
        ultimoModuloSeleccionado = modulo; // Guardamos el módulo seleccionado
    });

    tipoReporteSelect.addEventListener("change", () => {
        const tipo = tipoReporteSelect.value;
        filtrosContainer.innerHTML = '';
        filtrosContainer.style.display = 'none';

        // Usaremos una fila de filtros para los selects/inputs dinámicos
        let html = '';
        let show = false;

        if (ultimoModuloSeleccionado === "mantenimiento" && tipo === "estatus") {
            show = true;
            html = `
                <div class="filtros-row">
                    <div class="filtro-col">
                        <label style="font-weight: bold;">Estatus:
                            <select name="estatus" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background-color: #fff;">
                                <option value="">-- Seleccione estatus --</option>
                                <option value="todos">Todos</option>
                                <option value="en_espera">En espera</option>
                                <option value="pendiente">Pendiente</option>
                                <option value="procesado">Procesado</option>
                            </select>
                        </label>
                    </div>
                    <div class="filtro-col">
                        <label style="font-weight: bold;">Desde:
                            <input type="date" name="desde" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background-color: #fff;">
                        </label>
                    </div>
                    <div class="filtro-col">
                        <label style="font-weight: bold;">Hasta:
                            <input type="date" name="hasta" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background-color: #fff;">
                        </label>
                    </div>
                </div>
            `;
        } else if (ultimoModuloSeleccionado === "mantenimiento" && tipo === "tecnico") {
            show = true;
            html = `
                <div class="filtros-row">
                    <div class="filtro-col">
                        <label style="font-weight: bold;">Técnico:
                            <select name="tecnico" id="selectTecnico" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background-color: #fff;">
                                <option value="">Cargando técnicos...</option>
                            </select>
                        </label>
                    </div>
                    <div class="filtro-col">
                        <label style="font-weight: bold;">Desde:
                            <input type="date" name="desde" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background-color: #fff;">
                        </label>
                    </div>
                    <div class="filtro-col">
                        <label style="font-weight: bold;">Hasta:
                            <input type="date" name="hasta" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background-color: #fff;">
                        </label>
                    </div>
                </div>
            `;
        } else if (tipo.includes("fecha")) {
            show = true;
            html = `
                <div class="filtros-row">
                    <div class="filtro-col">
                        <label style="font-weight: bold;">Desde:
                            <input type="date" name="desde" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background-color: #fff;">
                        </label>
                    </div>
                    <div class="filtro-col">
                        <label style="font-weight: bold;">Hasta:
                            <input type="date" name="hasta" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background-color: #fff;">
                        </label>
                    </div>
                </div>
            `;
        } else if (tipo === "por_nombre") {
            show = true;
            html = `
                <div class="filtros-row">
                    <div class="filtro-col">
                        <label style="font-weight: bold;">Nombre:
                            <input type="text" name="nombre_busqueda" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background-color: #fff;">
                        </label>
                    </div>
                </div>
            `;
        } else if (tipo === "por_tipo") {
            show = true;
            html = `
                <div class="filtros-row">
                    <div class="filtro-col">
                        <label style="font-weight: bold;">Tipo:
                            <select name="tipo_equipo" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background-color: #fff;">
                                <option value="">-- Seleccione --</option>
                                <option value="Computadora">Computadora</option>
                                <option value="Impresora">Impresora</option>
                                <option value="Servidor">Servidor</option>
                            </select>
                        </label>
                    </div>
                </div>
            `;
        }

        if (show) {
            filtrosContainer.className = 'form-group';
            filtrosContainer.style.display = 'block';
            filtrosContainer.innerHTML = html;
        } else {
            filtrosContainer.className = '';
            filtrosContainer.style.display = 'none';
            filtrosContainer.innerHTML = '';
        }

        // Si es técnico, cargar los técnicos
        if (ultimoModuloSeleccionado === "mantenimiento" && tipo === "tecnico") {
            cargarTecnicos().then(tecnicos => {
                const select = document.getElementById("selectTecnico");
                select.innerHTML = '<option value="">-- Seleccione técnico --</option>';
                select.innerHTML += '<option value="todos">-- Todos --</option>';
                tecnicos.forEach(t => {
                    const option = document.createElement("option");
                    option.value = t.id;
                    option.textContent = t.nombre_usuario;
                    select.appendChild(option);
                });
            });
        }
    });

    formulario.addEventListener("submit", async function (e) {
        e.preventDefault();

        const modulo = moduloSelect.value;
        const tipo = tipoReporteSelect.value;

        if (!modulo || !tipo) {
            alert("Seleccione módulo y tipo de reporte");
            return;
        }

        const formData = new FormData(formulario);
        const datosFetch = {};
        for (let [key, value] of formData.entries()) {
            datosFetch[key] = value;
        }

        const rutaControlador = '../controlador/Reporte.php';

        try {
            const res = await fetch(rutaControlador, {
                method: 'POST',
                body: new URLSearchParams(datosFetch)
            });

            // Validar que la respuesta sea JSON
            let resultado;
            try {
                resultado = await res.json();
            } catch (err) {
                alert("Error: la respuesta del servidor no es válida. Verifica que el archivo Reporte.php retorne JSON.");
                return;
            }

            if (!resultado.success || !Array.isArray(resultado.data) || resultado.data.length === 0) {
                alert("No hay datos para generar el reporte.");
                return;
            }

            const titulo = `Reporte de ${capitalizeFirstLetter(modulo)} - ${tipo.replace(/_/g, ' ')}`;
            await generarPDF({ titulo, data: resultado.data, modulo, tipo });

        } catch (error) {
            console.error("Error al generar reporte:", error);
            alert("Hubo un error al obtener los datos para el PDF.");
        }
    });

    async function generarPDF({ titulo, data, modulo, tipo }) {
        try {
            const res = await fetch('../controlador/GenerarPDF.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ titulo, data, modulo, tipo })
            });

            if (!res.ok) {
                alert("Error al generar PDF.");
                return;
            }

            const blob = await res.blob();
            const url = URL.createObjectURL(blob);
            window.open(url, '_blank');
        } catch (error) {
            alert("Error al generar el PDF. Verifica que GenerarPDF.php esté funcionando correctamente.");
        }
    }
    async function cargarTecnicos() {
        try {
            const res = await fetch('../controlador/Usuario.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ accion: 'listar_tecnicos' })
            });

            const resultado = await res.json();

            if (!resultado.success) {
                alert("No se pudieron obtener los técnicos.");
                return [];
            }

            return resultado.data;
        } catch (error) {
            console.error("Error al cargar técnicos:", error);
            return [];
        }
    }

    function capitalizeFirstLetter(str) {
        return str.charAt(0).toUpperCase() + str.slice(1);
    }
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