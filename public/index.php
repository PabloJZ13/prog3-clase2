<?php
// Cargar configuración de base de datos y modelos
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Item.php';

// Método HTTP
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// URI pedida
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($requestUri, PHP_URL_PATH);

// Limpiar la ruta
$basePath = '/prog3-clase2';
$path = str_replace($basePath, '', $path);
$path = str_replace('/public', '', $path);
$path = str_replace('/index.php', '', $path);
$path = strtok($path, '?');
$path = '/' . trim($path, '/');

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

// 3. POST /items - Recibe y valida los datos (formulario tradicional)
if ($method === 'POST' && $path === '/items') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $qty = isset($_POST['qty']) ? trim($_POST['qty']) : '';

    $errors = [];

    if ($name === '') {
        $errors[] = 'El campo name es obligatorio';
    } elseif (strlen($name) < 3) {
        $errors[] = 'El campo name debe tener al menos 3 caracteres';
    } elseif (strlen($name) > 100) {
        $errors[] = 'El campo name no puede superar 100 caracteres';
    }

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
        echo json_encode(['ok' => false, 'errors' => $errors], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(201);
        echo json_encode([
            'ok' => true,
            'item' => ['name' => $name, 'qty' => (int)$qty]
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// 4. GET /api/items - API REST listar
if ($method === 'GET' && $path === '/api/items') {
    header('Content-Type: application/json');
    $items = Item::all();
    http_response_code(200);
    echo json_encode(['ok' => true, 'items' => $items]);
    exit;
}

// 5. POST /api/items - API REST para crear items (CON VALIDACIÓN DE DUPLICADOS)
if ($method === 'POST' && $path === '/api/items') {
    header('Content-Type: application/json');

    $body = file_get_contents('php://input');
    $data = json_decode($body, true);

    $errors = [];

    // Validar name
    $name = trim($data['name'] ?? '');
    if (empty($name)) {
        $errors['name'] = 'El campo name es obligatorio';
    } elseif (strlen($name) < 3) {
        $errors['name'] = 'El name debe tener al menos 3 caracteres';
    }

    // Validar qty (rango 1-1000 para el parcial)
    $qty = $data['qty'] ?? null;
    if ($qty === null || $qty === '') {
        $errors['qty'] = 'El campo qty es obligatorio';
    } elseif (!is_numeric($qty)) {
        $errors['qty'] = 'qty debe ser un número entero';
    } elseif ((int)$qty < 1 || (int)$qty > 1000) {
        $errors['qty'] = 'qty debe estar entre 1 y 1000';
    }

    // --- TAREA 2: VALIDACIÓN DE DUPLICADOS ---
    if (!isset($errors['name'])) {
        // Buscar si ya existe un item con el mismo nombre (ignorando mayúsculas/minúsculas y espacios)
        $existingItem = Item::whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($name))])->first();

        if ($existingItem) {
            $errors['name'] = 'Ya existe un item con ese nombre.';
        }
    }

    // Si hay errores → 400
    if (count($errors) > 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'errors' => $errors]);
        exit;
    }

    // Crear el item en la base de datos
    try {
        $item = Item::create([
            'name' => $name,
            'quantity' => (int)$qty,
            'price' => $data['price'] ?? null
        ]);

        http_response_code(201);
        echo json_encode(['ok' => true, 'item' => $item]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'errors' => ['Error al guardar en la base de datos']]);
    }
    exit;
}
// 6. GET /api/items/stats - Estadísticas de items (TAREA 1)
if ($method === 'GET' && $path === '/api/items/stats') {
    header('Content-Type: application/json');

    // Obtener todos los items
    $items = Item::all();

    // Calcular count (cantidad de items)
    $count = $items->count();

    // Calcular total_qty (suma de todas las cantidades)
    $total_qty = $items->sum('quantity');

    // Responder con JSON
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'stats' => [
            'count' => $count,
            'total_qty' => $total_qty
        ]
    ]);
    exit;
}



// 7. 404
header('Content-Type: application/json');
http_response_code(404);
echo json_encode(['error' => 'Ruta no encontrada', 'path' => $path]);
