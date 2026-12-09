<?php
declare(strict_types=1);

/**
 * JSON REST API for Anker Store (PHP)
 * Examples:
 *   GET /api/products (?search=..., ?categoryId=...)
 *   GET /api/products/{id}
 *   GET /api/categories
 *   GET /api/reviews/product/{id}
 *   GET /api/index.php?endpoint=products
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/db.php';

$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Support both clean URL (/api/products/1) and query param (/api/index.php?endpoint=products)
$endpoint = trim((string) ($_GET['endpoint'] ?? ''), '/');
if ($endpoint === '') {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    if (preg_match('#^/api/(.+)$#', $uriPath, $m)) {
        $endpoint = trim($m[1], '/');
        if ($endpoint === 'index.php') {
            $endpoint = 'products';
        }
    } else {
        $endpoint = 'products';
    }
}

$parts = explode('/', $endpoint);
$resource = $parts[0] ?? 'products';

function json_response(mixed $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($method === 'GET' && $resource === 'products') {
    if (isset($parts[1]) && is_numeric($parts[1])) {
        $stmt = $pdo->prepare(
            'SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?'
        );
        $stmt->execute([(int) $parts[1]]);
        $prod = $stmt->fetch();
        if (!$prod) {
            json_response(['error' => 'Product not found'], 404);
        }
        json_response(['status' => 'ok', 'product' => $prod]);
    }

    $search = trim((string) ($_GET['search'] ?? ''));
    $categoryId = (int) ($_GET['categoryId'] ?? 0);
    $sql = 'SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE 1=1';
    $params = [];
    if ($categoryId > 0) {
        $sql .= ' AND p.category_id = ?';
        $params[] = $categoryId;
    }
    if ($search !== '') {
        $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like);
    }
    $sql .= ' ORDER BY p.id ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    json_response([
        'status' => 'ok',
        'php_version' => PHP_VERSION,
        'count' => count($rows),
        'products' => $rows,
    ]);
}

if ($method === 'GET' && $resource === 'categories') {
    $cats = $pdo->query('SELECT * FROM categories ORDER BY id ASC')->fetchAll();
    json_response(['status' => 'ok', 'count' => count($cats), 'categories' => $cats]);
}

if ($method === 'GET' && $resource === 'reviews' && ($parts[1] ?? '') === 'product' && isset($parts[2])) {
    $stmt = $pdo->prepare(
        'SELECT r.id, r.rating, r.comment, r.created_at, u.name AS reviewer
         FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? ORDER BY r.id DESC'
    );
    $stmt->execute([(int) $parts[2]]);
    $rows = $stmt->fetchAll();
    json_response(['status' => 'ok', 'count' => count($rows), 'reviews' => $rows]);
}

json_response([
    'status' => 'ok',
    'service' => 'Anker Store PHP REST API',
    'php_version' => PHP_VERSION,
    'endpoints' => [
        'GET /api/products',
        'GET /api/products/{id}',
        'GET /api/categories',
        'GET /api/reviews/product/{productId}',
    ],
], 200);
