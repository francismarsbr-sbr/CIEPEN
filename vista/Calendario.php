<?php
require_once('../modelo/conexion.php');

// --- Clase para manejar los mantenimientos ---
class MantenimientoController {
    private $conexion;

    public function __construct() {
        $this->conexion = Conexion::conectar();
    }

    public function obtenerMantenimientosCalendario() {
        $sql = "SELECT m.fecha, m.hora, tm.ntmantenimiento as ntipo_mantenimiento, e.nequipo, m.observaciones
                FROM mantenimiento m
                LEFT JOIN equipo e ON m.id_equipo = e.id 
                LEFT JOIN tipo_mantenimiento tm ON m.id_tipo_mantenimiento = tm.id
                ORDER BY m.fecha ASC";

        $res = pg_query($this->conexion, $sql);
        $mantenimientos = [];

        while ($row = pg_fetch_assoc($res)) {
            // Aquí formateamos el dato de fecha y hora en el formato que FullCalendar necesita
            $start = $row['fecha'] . 'T' . $row['hora']; // Combinamos fecha y hora para formar el timestamp completo

            // Añadimos el evento en el formato correcto para FullCalendar
            $mantenimientos[] = [
                'title' => $row['ntipo_mantenimiento'] . ' - ' . $row['nequipo'], // Título del evento
                'start' => $start, // Fecha y hora combinada
                'description' => $row['observaciones'] // Descripción del evento
            ];
        }

        return $mantenimientos;
    }
}

// --- Lógica para devolver los mantenimientos en formato JSON ---
$controller = new MantenimientoController();
$mantenimientos = $controller->obtenerMantenimientosCalendario();

// Devolver los mantenimientos en formato JSON
echo json_encode($mantenimientos);
exit;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendario de Mantenimientos</title>

    <!-- FullCalendar CSS -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@3.2.0/dist/fullcalendar.min.css" rel="stylesheet">

    <!-- jQuery (necesario para FullCalendar) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- FullCalendar JS -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@3.2.0/dist/fullcalendar.min.js"></script>
</head>
<body>

    <h1>Calendario de Mantenimientos</h1>

    <!-- Aquí se mostrará el calendario -->
    <div id="calendar"></div>

    <script>
        $(document).ready(function() {
            $('#calendar').fullCalendar({
                header: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'month,agendaWeek,agendaDay'
                },
                events: function(start, end, timezone, callback) {
                    $.ajax({
                        url: 'calendario.php', // Llamamos al archivo actual para obtener los datos de mantenimiento
                        dataType: 'json',
                        success: function(data) {
                            var events = data.map(function(item) {
                                return {
                                    title: item.title,       // Título del evento
                                    start: item.start,       // Fecha y hora combinada
                                    description: item.description  // Descripción del evento
                                };
                            });
                            callback(events);
                        }
                    });
                },
                eventClick: function(event, jsEvent, view) {
                    alert('Mantenimiento: ' + event.title + '\nDescripción: ' + event.description);
                }
            });
        });
    </script>

</body>
</html>
