<?php
session_start();

// Simular que el usuario está logueado asignando un id (comenta esta línea para probar sin usuario)
if (!isset($_SESSION['id'])) {
    $_SESSION['id'] = 123;  // Pon aquí un ID de usuario válido para probar
}

header('Content-Type: application/json');

if (isset($_SESSION['id'])) {
    echo json_encode([
        'success' => true,
        'message' => 'Usuario autenticado',
        'user_id' => $_SESSION['id'],
        'session_data' => $_SESSION,
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Usuario no autenticado',
        'session_data' => $_SESSION,
    ]);
}
