<?php
// 1. Capturar método y ruta
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// 2. Limpiar la ruta (sacar /prog3-clase2/public)
$path = str_replace('/prog3-clase2', '', $path);
$path = str_replace('/public', '', $path);
$path = '/' . trim($path, '/');

// 3. Endpoint /health
if ($method === 'GET' && $path === '/health') {
    header('Content-Type: application/json');
    http_response_code(200);

    echo json_encode([
        'status' => 'ok',
        'timestamp' => date('Y-m-d H:i:s'),
        'php_version' => phpversion()
    ], JSON_PRETTY_PRINT);
    exit;
}

// 4. Si no existe la ruta → 404
http_response_code(404);
echo json_encode(['error' => 'Ruta no encontrada']);
