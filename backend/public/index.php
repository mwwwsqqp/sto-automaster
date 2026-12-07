<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/Database.php';
require dirname(__DIR__) . '/src/ProductRepository.php';
require dirname(__DIR__) . '/src/OrderService.php';

foreach (['pdo_sqlite', 'mbstring'] as $ext) {
    if (!extension_loaded($ext)) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => "Не ввімкнено розширення PHP: $ext (див. README)"], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// Вбудований сервер: віддаємо існуючі файли як є (php -S ... -t public public/index.php)
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && basename($file) !== 'index.php') {
        return false;
    }
}

function send(int $status, mixed $payload): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

// CORS: за замовчуванням дозволено будь-яке джерело (API публічний, лише читання + створення запису).
// Для продакшену задайте STO_CORS_ORIGIN=https://your-front.example
header('Access-Control-Allow-Origin: ' . (getenv('STO_CORS_ORIGIN') ?: '*'));
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('X-Content-Type-Options: nosniff');

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$path = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$path = preg_replace('#^/api(?=/|$)#', '', $path) ?: '/';

try {
    $pdo = Database::connect();
    $products = new ProductRepository($pdo);

    if ($path === '/health' && $method === 'GET') {
        send(200, ['status' => 'ok']);
    }

    if ($path === '/products' && $method === 'GET') {
        $sort = in_array($_GET['sort'] ?? '', ['asc', 'desc'], true) ? $_GET['sort'] : 'default';
        $list = $products->all(
            isset($_GET['category']) ? (string) $_GET['category'] : null,
            isset($_GET['search']) ? (string) $_GET['search'] : null,
            $sort,
        );
        send(200, ['data' => $list, 'meta' => ['total' => count($list)]]);
    }

    if (preg_match('#^/products/(\d+)$#', $path, $m) && $method === 'GET') {
        $item = $products->find((int) $m[1]);
        $item ? send(200, ['data' => $item]) : send(404, ['error' => 'Послугу не знайдено']);
    }

    if ($path === '/categories' && $method === 'GET') {
        send(200, ['data' => $products->categories()]);
    }

    if ($path === '/orders' && $method === 'POST') {
        $input = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($input)) {
            send(400, ['error' => 'Очікується JSON-тіло запиту']);
        }
        $result = (new OrderService($pdo))->create($input);
        isset($result['errors'])
            ? send(422, ['error' => 'Помилка валідації', 'errors' => $result['errors']])
            : send(201, ['data' => $result['order']]);
    }

    $known = ['/health', '/products', '/categories', '/orders'];
    send(in_array($path, $known, true) || preg_match('#^/products/\d+$#', $path) ? 405 : 404,
        ['error' => 'Маршрут не знайдено']);
} catch (Throwable $e) {
    error_log((string) $e);
    send(500, ['error' => 'Внутрішня помилка сервера']);
}
