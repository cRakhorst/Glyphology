<?php
require_once __DIR__ . '/../src/bootstrap.php';

$routes = require ROOT_PATH . '/config/routes.php';

$baseDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$uri = $_SERVER['REQUEST_URI'];
$path = parse_url($uri, PHP_URL_PATH);

if ($baseDir !== '/' && strpos($path, $baseDir) === 0) {
    $path = substr($path, strlen($baseDir));
}

$path = trim($path, '/');

// Block api calls going through the view router
if ($path === 'api' || str_starts_with($path, 'api/')) {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(["success" => false, "message" => "invalid API access"]);
    exit;
}

$parts = explode('/', $path);
$page = $parts[0] ?? '';

if ($page === '' || $page === 'index.php') {
    $requestedRoute = $_GET['route'] ?? null;
    $page = is_string($requestedRoute) && $requestedRoute !== ''
        ? $requestedRoute
        : 'home';
}

// Check if this is a glyph detail page (glyph/{id})
if ($page === 'glyph') {
    if (isset($parts[1]) && is_numeric($parts[1])) {
        $glyphId = (int)$parts[1];
        // Check if the glyph exists in the database
        $glyph = Database::getGlyphById($glyphId);
        if ($glyph) {
            $viewFile = $routes['glyph'];
        } else {
            // If glyph doesn't exist in database, show 404
            $viewFile = '404.php';
        }
    } else {
        $viewFile = 'top-glyphs.php';
    }
} else {
    $viewFile = $routes[$page] ?? '404.php';
}

require_once __DIR__ . '/../src/views/' . $viewFile;