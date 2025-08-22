<?php
session_start();
if (!isset($_SESSION['nombre_usuario'])) {
    header('Location: ../index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard de Gráficos Interactivos</title>
    <link rel="icon" href="images/favicon.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <style>
        body {
            background: #f4f6fa;
        }
        .dashboard-title {
            text-align: center;
            font-size: 2.2rem;
            margin: 30px 0 40px 0;
            color: #222;
            letter-spacing: 1px;
        }
        .dashboard-section {
            margin-bottom: 48px;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.08);
            padding: 32px 24px 24px 24px;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
        }
        .dashboard-section h2 {
            font-size: 1.5rem;
            color: #1e293b;
            margin-bottom: 18px;
            text-align: left;
            letter-spacing: 0.5px;
        }
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
            margin-bottom: 0;
        }
        @media (max-width: 1100px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
        .grafico-card {
            background: #f9fafb;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            padding: 24px 20px 16px 20px;
            display: flex;
            flex-direction: column;
            align-items: stretch;
            min-height: 420px;
            position: relative;
            transition: box-shadow 0.2s;
        }
        .grafico-card:hover {
            box-shadow: 0 8px 32px rgba(0,0,0,0.13);
        }
        .grafico-card h3 {
            font-size: 1.15rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: #2a3b4c;
            text-align: left;
            letter-spacing: 0.5px;
        }
        .grafico-filtros {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 18px;
        }
        .grafico-filtros .filtro-item {
            min-width: 120px;
            flex: 1 1 140px;
        }
        .grafico-filtros label {
            display: block;
            font-size: 0.97rem;
            font-weight: 500;
            margin-bottom: 4px;
            color: #444;
        }
        .grafico-filtros select,
        .grafico-filtros input[type="date"] {
            width: 100%;
            padding: 7px 8px;
            border: 1px solid #d1d5db;
            border-radius: 5px;
            background: #fff;
            font-size: 1rem;
            color: #222;
            transition: border 0.2s;
        }
        .grafico-filtros select:focus,
        .grafico-filtros input[type="date"]:focus {
            border: 1.5px solid #3b82f6;
            outline: none;
        }
        .grafico-canvas-container {
            flex: 1 1 auto;
            min-height: 260px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .grafico-canvas-container canvas {
            width: 100% !important;
            max-width: 100%;
            height: 260px !important;
        }
        .no-data-msg {
            text-align: center;
            color: #b91c1c;
            font-size: 1.1rem;
            margin-top: 30px;
        }
        .dashboard-sections-wrapper {
            display: flex;
            flex-direction: column;
            gap: 32px;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<?php require 'menu.php'; ?>
    <div class="container">
        <h2 class="dashboard-title">📊 Dashboard</h2>
        <div class="dashboard-sections-wrapper">

            <!-- Sección 1: Operativo -->
            <div class="dashboard-section" id="seccion-operativo">
                <h2>Operativo</h2>
                <div class="dashboard-grid">
                    <!-- Gráfico: Por estatus -->
                    <div class="grafico-card" id="card-estatus">
                        <h3>Por Estatus</h3>
                        <form class="grafico-filtros" id="filtros-estatus" autocomplete="off">
                            <div class="filtro-item">
                                <label for="estatus">Estatus:</label>
                                <select name="estatus" id="estatus" required>
                                    <option value="todos">Todos</option>
                                    <option value="en_espera">En espera</option>
                                    <option value="pendiente">Pendiente</option>
                                    <option value="procesado">Procesado</option>
                                </select>
                            </div>
                            <div class="filtro-item">
                                <label for="desde-estatus">Desde:</label>
                                <input type="date" name="desde" id="desde-estatus" required>
                            </div>
                            <div class="filtro-item">
                                <label for="hasta-estatus">Hasta:</label>
                                <input type="date" name="hasta" id="hasta-estatus" required>
                            </div>
                        </form>
                        <div class="grafico-canvas-container">
                            <canvas id="canvas-estatus"></canvas>
                        </div>
                        <div class="no-data-msg" id="nodata-estatus" style="display:none;">No hay datos para mostrar.</div>
                    </div>
                </div>
            </div>

            <!-- Sección 2: Coordinador -->
            <div class="dashboard-section" id="seccion-coordinador">
                <h2>Coordinador</h2>
                <div class="dashboard-grid">
                    <!-- Gráfico: Por técnico (mensual) -->
                    <div class="grafico-card" id="card-tecnico-mensual">
                        <h3>Por Técnico (Mensual)</h3>
                        <form class="grafico-filtros" id="filtros-tecnico-mensual" autocomplete="off">
                            <div class="filtro-item">
                                <label for="mes-tecnico">Mes:</label>
                                <select name="mes" id="mes-tecnico" required>
                                    <option value="">-- Mes --</option>
                                    <option value="01">Enero</option>
                                    <option value="02">Febrero</option>
                                    <option value="03">Marzo</option>
                                    <option value="04">Abril</option>
                                    <option value="05">Mayo</option>
                                    <option value="06">Junio</option>
                                    <option value="07">Julio</option>
                                    <option value="08">Agosto</option>
                                    <option value="09">Septiembre</option>
                                    <option value="10">Octubre</option>
                                    <option value="11">Noviembre</option>
                                    <option value="12">Diciembre</option>
                                </select>
                            </div>
                            <div class="filtro-item">
                                <label for="anio-tecnico">Año:</label>
                                <select name="anio" id="anio-tecnico" required>
                                    <!-- Opciones generadas por JS -->
                                </select>
                            </div>
                        </form>
                        <div class="grafico-canvas-container">
                            <canvas id="canvas-tecnico-mensual"></canvas>
                        </div>
                        <div class="no-data-msg" id="nodata-tecnico-mensual" style="display:none;">No hay datos para mostrar.</div>
                    </div>
                    <!-- Gráfico: Por tipo de mantenimiento (mensual) -->
                    <div class="grafico-card" id="card-tipo-mant-mensual">
                        <h3>Por Tipo de Mantenimiento (Mensual)</h3>
                        <form class="grafico-filtros" id="filtros-tipo-mant-mensual" autocomplete="off">
                            <div class="filtro-item">
                                <label for="tipo-mant">Tipo:</label>
                                <select name="tipo_mantenimiento" id="tipo-mant" required>
                                    <option value="todos">Todos</option>
                                    <option value="preventivo">Preventivo</option>
                                    <option value="correctivo">Correctivo</option>
                                </select>
                            </div>
                            <div class="filtro-item">
                                <label for="mes-tipo-mant">Mes:</label>
                                <select name="mes" id="mes-tipo-mant" required>
                                    <option value="">-- Mes --</option>
                                    <option value="01">Enero</option>
                                    <option value="02">Febrero</option>
                                    <option value="03">Marzo</option>
                                    <option value="04">Abril</option>
                                    <option value="05">Mayo</option>
                                    <option value="06">Junio</option>
                                    <option value="07">Julio</option>
                                    <option value="08">Agosto</option>
                                    <option value="09">Septiembre</option>
                                    <option value="10">Octubre</option>
                                    <option value="11">Noviembre</option>
                                    <option value="12">Diciembre</option>
                                </select>
                            </div>
                            <div class="filtro-item">
                                <label for="anio-tipo-mant">Año:</label>
                                <select name="anio" id="anio-tipo-mant" required>
                                    <!-- Opciones generadas por JS -->
                                </select>
                            </div>
                        </form>
                        <div class="grafico-canvas-container">
                            <canvas id="canvas-tipo-mant-mensual"></canvas>
                        </div>
                        <div class="no-data-msg" id="nodata-tipo-mant-mensual" style="display:none;">No hay datos para mostrar.</div>
                    </div>
                    <!-- Gráfico: Por fecha -->
                    <div class="grafico-card" id="card-fecha">
                        <h3>Por Fecha</h3>
                        <form class="grafico-filtros" id="filtros-fecha" autocomplete="off">
                            <div class="filtro-item">
                                <label for="desde-fecha">Desde:</label>
                                <input type="date" name="desde" id="desde-fecha" required>
                            </div>
                            <div class="filtro-item">
                                <label for="hasta-fecha">Hasta:</label>
                                <input type="date" name="hasta" id="hasta-fecha" required>
                            </div>
                        </form>
                        <div class="grafico-canvas-container">
                            <canvas id="canvas-fecha"></canvas>
                        </div>
                        <div class="no-data-msg" id="nodata-fecha" style="display:none;">No hay datos para mostrar.</div>
                    </div>
                </div>
            </div>

            <!-- Sección 3: Gerencia -->
            <div class="dashboard-section" id="seccion-gerencia">
                <h2>Gerencia</h2>
                <div class="dashboard-grid">
                    <!-- Gráfico: Índice de Disponibilidad de Equipo -->
                    <div class="grafico-card" id="card-indice-disponibilidad">
                        <h3>Índice de Disponibilidad de Equipo</h3>
                        <form class="grafico-filtros" id="filtros-indice-disponibilidad" autocomplete="off">
                            <div class="filtro-item">
                                <label for="rango-indice">Rango:</label>
                                <select name="rango" id="rango-indice" required>
                                    <option value="mensual">Mensual</option>
                                    <option value="trimestral">Trimestral</option>
                                </select>
                            </div>
                            <div class="filtro-item" id="filtro-mes-indice">
                                <label for="mes-indice">Mes:</label>
                                <select name="mes" id="mes-indice">
                                    <option value="">-- Mes --</option>
                                    <option value="01">Enero</option>
                                    <option value="02">Febrero</option>
                                    <option value="03">Marzo</option>
                                    <option value="04">Abril</option>
                                    <option value="05">Mayo</option>
                                    <option value="06">Junio</option>
                                    <option value="07">Julio</option>
                                    <option value="08">Agosto</option>
                                    <option value="09">Septiembre</option>
                                    <option value="10">Octubre</option>
                                    <option value="11">Noviembre</option>
                                    <option value="12">Diciembre</option>
                                </select>
                            </div>
                            <div class="filtro-item" id="filtro-trimestre-indice" style="display:none;">
                                <label for="trimestre-indice">Trimestre:</label>
                                <select name="trimestre" id="trimestre-indice">
                                    <option value="">-- Trimestre --</option>
                                    <option value="1">Ene-Mar</option>
                                    <option value="2">Abr-Jun</option>
                                    <option value="3">Jul-Sep</option>
                                    <option value="4">Oct-Dic</option>
                                </select>
                            </div>
                            <div class="filtro-item">
                                <label for="anio-indice">Año:</label>
                                <select name="anio" id="anio-indice" required>
                                    <!-- Opciones generadas por JS -->
                                </select>
                            </div>
                        </form>
                        <div class="grafico-canvas-container">
                            <canvas id="canvas-indice-disponibilidad"></canvas>
                        </div>
                        <div class="no-data-msg" id="nodata-indice-disponibilidad" style="display:none;">No hay datos para mostrar.</div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<script>
function generarOpcionesAnios(desde) {
    const actual = new Date().getFullYear();
    let html = '';
    for (let y = actual; y >= desde; y--) {
        html += `<option value="${y}">${y}</option>`;
    }
    return html;
}

// Inicializa selects de año en los filtros
function initAniosSelects() {
    const aniosHtml = generarOpcionesAnios(2020);
    document.getElementById('anio-tecnico').innerHTML = aniosHtml;
    document.getElementById('anio-tipo-mant').innerHTML = aniosHtml;
    document.getElementById('anio-indice').innerHTML = aniosHtml;
}
initAniosSelects();

// Setea valores por defecto en los filtros de fecha (últimos 30 días)
function setDefaultDateInputs() {
    const hoy = new Date();
    const hace30 = new Date();
    hace30.setDate(hoy.getDate() - 30);
    function format(d) {
        return d.toISOString().slice(0,10);
    }
    document.getElementById('desde-estatus').value = format(hace30);
    document.getElementById('hasta-estatus').value = format(hoy);
    document.getElementById('desde-fecha').value = format(hace30);
    document.getElementById('hasta-fecha').value = format(hoy);
}
setDefaultDateInputs();

// Mostrar/ocultar filtros de mes/trimestre según rango seleccionado
document.addEventListener('DOMContentLoaded', function() {
    const rango = document.getElementById('rango-indice');
    const filtroMes = document.getElementById('filtro-mes-indice');
    const filtroTrimestre = document.getElementById('filtro-trimestre-indice');
    rango.addEventListener('change', function() {
        if (rango.value === 'mensual') {
            filtroMes.style.display = '';
            filtroTrimestre.style.display = 'none';
        } else {
            filtroMes.style.display = 'none';
            filtroTrimestre.style.display = '';
        }
    });
});

// --- Configuración de los gráficos ---
const graficosConfig = [
    // Operativo
    {
        id: 'estatus',
        canvas: 'canvas-estatus',
        filtros: 'filtros-estatus',
        tipo_grafico: 'por_estatus',
        modulo: 'mantenimiento',
        render: function(data) {
            return {
                labels: data.map(item => item.categoria || "Sin estatus"),
                valores: data.map(item => parseInt(item.cantidad || 0))
            }
        },
        chartType: 'bar'
    },
    // Coordinador
    {
        id: 'tecnico-mensual',
        canvas: 'canvas-tecnico-mensual',
        filtros: 'filtros-tecnico-mensual',
        tipo_grafico: 'por_tecnico_mensual',
        modulo: 'mantenimiento',
        render: function(data) {
            // Agrupar por técnico y sumar cantidades
            const agrupado = {};
            data.forEach(item => {
                const key = (item.tecnico || "Desconocido").trim();
                if (!agrupado[key]) {
                    agrupado[key] = 0;
                }
                agrupado[key] += parseInt(item.cantidad || 0);
            });
            return {
                labels: Object.keys(agrupado),
                valores: Object.values(agrupado)
            }
        },
        chartType: 'pie'
    },
    {
        id: 'tipo-mant-mensual',
        canvas: 'canvas-tipo-mant-mensual',
        filtros: 'filtros-tipo-mant-mensual',
        tipo_grafico: 'por_tipo_de_mantenimiento_mensual',
        modulo: 'mantenimiento',
        render: function(data) {
            // Agrupar por tipo de mantenimiento y sumar cantidades
            const agrupado = {};
            data.forEach(item => {
                const key = (item.tipo_mantenimiento || "Sin tipo").trim();
                if (!agrupado[key]) {
                    agrupado[key] = 0;
                }
                agrupado[key] += parseInt(item.cantidad || 0);
            });
            return {
                labels: Object.keys(agrupado),
                valores: Object.values(agrupado)
            }
        },
        chartType: 'pie'
    },
    {
        id: 'fecha',
        canvas: 'canvas-fecha',
        filtros: 'filtros-fecha',
        tipo_grafico: 'por_fecha',
        modulo: 'mantenimiento',
        render: function(data) {
            return {
                labels: data.map(item => item.categoria || "Sin fecha"),
                valores: data.map(item => parseInt(item.cantidad || 0))
            }
        },
        chartType: 'bar'
    },
    // Gerencia
    {
        id: 'indice-disponibilidad',
        canvas: 'canvas-indice-disponibilidad',
        filtros: 'filtros-indice-disponibilidad',
        tipo_grafico: 'indice_disponibilidad_equipo',
        modulo: 'mantenimiento',
        render: function(data) {
            // Se espera que el backend retorne un array con {periodo, indice}
            return {
                labels: data.map(item => item.periodo || "Sin periodo"),
                valores: data.map(item => parseFloat(item.indice || 0))
            }
        },
        chartType: 'line'
    }
];

const chartInstances = {};

function getFiltrosValues(formId) {
    const form = document.getElementById(formId);
    const data = {};
    Array.from(form.elements).forEach(el => {
        if (el.name && el.value !== undefined) {
            data[el.name] = el.value;
        }
    });
    return data;
}

async function fetchGraficoData(modulo, tipo_grafico, filtros) {
    const datosFetch = {
        modulo,
        tipo_grafico,
        ...filtros
    };
    try {
        const res = await fetch('../controlador/Graficos.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(datosFetch)
        });
        const text = await res.text();
        let resultado;
        try {
            resultado = JSON.parse(text);
        } catch (e) {
            console.error("Respuesta no es JSON:", text);
            return {success: false, data: [], message: "Respuesta no válida"};
        }
        return resultado;
    } catch (error) {
        console.error("Error en fetch:", error);
        return {success: false, data: [], message: "Error de red"};
    }
}

function renderChart(config, data) {
    const ctx = document.getElementById(config.canvas).getContext('2d');
    if (chartInstances[config.id]) {
        chartInstances[config.id].destroy();
    }
    const {labels, valores} = config.render(data);
    const tipoGrafico = config.chartType;
    let backgroundColor;
    if (tipoGrafico === 'bar') {
        backgroundColor = 'rgba(54, 162, 235, 0.5)';
    } else if (tipoGrafico === 'pie') {
        // Generar colores dinámicos si hay más de 6 categorías
        const coloresBase = [
            'rgba(255, 99, 132, 0.5)',
            'rgba(54, 162, 235, 0.5)',
            'rgba(255, 206, 86, 0.5)',
            'rgba(75, 192, 192, 0.5)',
            'rgba(153, 102, 255, 0.5)',
            'rgba(255, 159, 64, 0.5)'
        ];
        backgroundColor = [];
        for (let i = 0; i < labels.length; i++) {
            backgroundColor.push(coloresBase[i % coloresBase.length]);
        }
    } else if (tipoGrafico === 'line') {
        backgroundColor = 'rgba(54, 162, 235, 0.5)';
    }
    chartInstances[config.id] = new Chart(ctx, {
        type: tipoGrafico,
        data: {
            labels: labels,
            datasets: [{
                label: tipoGrafico === 'line' ? 'Índice de Disponibilidad (%)' : 'Cantidad',
                data: valores,
                backgroundColor: backgroundColor,
                borderColor: tipoGrafico === 'line' ? 'rgba(54, 162, 235, 1)' : undefined,
                fill: tipoGrafico === 'line' ? false : undefined,
                tension: tipoGrafico === 'line' ? 0.3 : undefined
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: tipoGrafico === 'pie' || tipoGrafico === 'line',
                    position: 'bottom'
                },
                tooltip: {
                    enabled: true
                }
            },
            scales: tipoGrafico === 'line' ? {
                y: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Índice (%)'
                    }
                }
            } : undefined
        }
    });
}

function showNoDataMsg(config, show) {
    document.getElementById('nodata-' + config.id).style.display = show ? 'block' : 'none';
}

async function actualizarGrafico(config) {
    const filtros = getFiltrosValues(config.filtros);
    const resultado = await fetchGraficoData(config.modulo, config.tipo_grafico, filtros);
    if (!resultado.success || !Array.isArray(resultado.data) || resultado.data.length === 0) {
        showNoDataMsg(config, true);
        // Limpia el gráfico si existe
        if (chartInstances[config.id]) {
            chartInstances[config.id].destroy();
            chartInstances[config.id] = null;
        }
        return;
    }
    showNoDataMsg(config, false);
    renderChart(config, resultado.data);
}

// Inicializa todos los gráficos y listeners
function initDashboardGraficos() {
    graficosConfig.forEach(config => {
        // Render inicial
        actualizarGrafico(config);

        // Listeners de filtros
        const form = document.getElementById(config.filtros);
        form.addEventListener('change', () => {
            actualizarGrafico(config);
        });
        // Para inputs de tipo date, también escucha input (por si el usuario escribe)
        Array.from(form.elements).forEach(el => {
            if (el.type === 'date') {
                el.addEventListener('input', () => actualizarGrafico(config));
            }
        });
    });
}

// Refresca todos los gráficos (por ejemplo, si se hace un nuevo registro)
function refrescarTodosGraficos() {
    graficosConfig.forEach(config => actualizarGrafico(config));
}

// Si quieres refrescar automáticamente cada X tiempo (ej: cada 60s), descomenta:
// setInterval(refrescarTodosGraficos, 60000);

document.addEventListener("DOMContentLoaded", () => {
    initDashboardGraficos();
});
</script>

</body>
</html>
