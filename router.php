<?php
declare(strict_types=1);

/**
 * Router for PHP built-in development server:
 *   php -S 127.0.0.1:8000 router.php
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$fullPath = __DIR__ . $path;

// Serve existing static files (CSS, images, etc.) directly
if ($path !== '/' && is_file($fullPath)) {
    return false;
}

// Route clean /api/... requests to api/index.php
if (str_starts_with($path, '/api/')) {
    require __DIR__ . '/api/index.php';
    return true;
}

// Default to index.php
require __DIR__ . '/index.php';
return true;
