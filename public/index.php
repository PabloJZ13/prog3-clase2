<?php
// Método HTTP
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// URI pedida
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($requestUri, PHP_URL_PATH);

// Limpiar la ruta (sacar el nombre del proyecto, /public y /index.php)
$basePath = '/prog3-clase2'; // CAMBIÁ ESTO si tu carpeta se llama diferente
$path = str_replace($basePath, '', $path);
$path = str_replace('/public', '', $path);
$path = str_replace('/index.php', '', $path);
$path = strtok($path, '?'); // Sacar query parameters si existen
$path = '/' . trim($path, '/');

// Caso especial: ruta vacía → /
if ($path === '//' || $path === '') {
    $path = '/';
}

// --- RUTAS ---

// 1. GET /health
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

// 2. GET /items/new - Muestra el formulario
if ($method === 'GET' && $path === '/items/new') {
    include __DIR__ . '/../views/items_form.php';
    exit;
}

// 3. POST /items - Recibe y valida los datos
if ($method === 'POST' && $path === '/items') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $qty = isset($_POST['qty']) ? trim($_POST['qty']) : '';

    $errors = [];

    // Validar name
    if ($name === '') {
        $errors[] = 'El campo name es obligatorio';
    } elseif (strlen($name) < 3) {
        $errors[] = 'El campo name debe tener al menos 3 caracteres';
    } elseif (strlen($name) > 100) {
        $errors[] = 'El campo name no puede superar 100 caracteres';
    }

    // Validar qty
    if ($qty === '') {
        $errors[] = 'El campo qty es obligatorio';
    } elseif (!ctype_digit($qty)) {
        $errors[] = 'El campo qty debe ser un número entero positivo';
    } elseif ((int)$qty <= 0) {
        $errors[] = 'El campo qty debe ser mayor que 0';
    }

    header('Content-Type: application/json; charset=utf-8');

    if (count($errors) > 0) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'errors' => $errors
        ], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(201);
        echo json_encode([
            'ok' => true,
            'item' => [
                'name' => $name,
                'qty' => (int)$qty
            ]
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// 4. 404
header('Content-Type: application/json');
http_response_code(404);
echo json_encode(['error' => 'Ruta no encontrada', 'path' => $path]);
