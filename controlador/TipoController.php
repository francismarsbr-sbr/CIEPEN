<?php
require_once('../modelo/TipoModel.php');
// --- Controlador principal ---
$controller = new TipoController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!isset($input['accion'])) respuesta(false, 'Acción no especificada');

    switch ($input['accion']) {
        case 'registrar':
            if (empty($input['ntipo'])) {
                respuesta(false, 'Faltan datos requeridos');
            }
            $ok = $controller->registrarTipo($input['ntipo']);
            respuesta($ok, $ok ? 'Tipo registrado correctamente' : 'Error al registrar');
            break;

        case 'modificar':
            $ok = $controller->modificarTipo($input['modid_tipo'], $input['modntipo']);
            respuesta($ok, $ok ? 'Tipo modificado correctamente' : 'Error al modificar');
            break;

        case 'listar':
            $tipos = $controller->obtenerTipos();
            respuesta(true, 'Lista de tipos', $tipos);
            break;

        case 'verPorId':
            $tipo = $controller->obtenerTipoPorId($input['id']);
            respuesta(!!$tipo, $tipo ? 'Tipo encontrado' : 'No encontrado', $tipo);
            break;

        default:
            respuesta(false, 'Acción no válida');
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id_tipo'])) {
    $tipo = $controller->obtenerTipoPorId($_GET['id_tipo']);
    respuesta(!!$tipo, $tipo ? 'Tipo encontrado' : 'Tipo no encontrado', $tipo);
}
