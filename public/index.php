
<?php
// Obtener la ruta de la URL
$request_uri = $_SERVER['REQUEST_URI'];

// Versión simplificada: buscar "health" en la URL
if (strpos($request_uri, 'health') !== false) {
    header('Content-Type: application/json');
    http_response_code(200);

    echo json_encode([
        'status' => 'ok',
        'timestamp' => date('Y-m-d H:i:s'),
        'php_version' => phpversion(),
        'ruta_recibida' => $request_uri  // Esto ayuda a debuggear
    ], JSON_PRETTY_PRINT);
    exit;
}

// Si no encontró "health"
http_response_code(404);
echo json_encode(['error' => 'Ruta no encontrada', 'ruta' => $request_uri]);
