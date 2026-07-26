<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../src/classes/autoloader.php';

$logDir = realpath(__DIR__ . '../../logs/');
if ($logDir && is_dir($logDir) && is_writable($logDir)) {
    ini_set('error_log', $logDir . 'save_glyph.log');
}

// Add CORS headers if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Zet content type
header('Content-Type: application/json');

// Alleen POST requests toestaan
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed',
        'debug' => [
            'method' => $_SERVER['REQUEST_METHOD'],
            'session_id' => session_id(),
        ]
    ]);
    exit;
}

// Check of gebruiker ingelogd is
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Gebruiker niet ingelogd',
        'debug' => [
            'session_vars' => array_keys($_SESSION),
            'session_id' => session_id()
        ]
    ]);
    exit;
}

// Enforce per-user cooldown: require at least 120 seconds between glyph creations
$userId = $_SESSION['user_id'];
$cooldownSeconds = 120; // 2 minutes
$lastTimestamps = $_SESSION['last_glyph_created_at'] ?? [];
$lastForUser = 0;
if (is_array($lastTimestamps)) {
    $lastForUser = isset($lastTimestamps[$userId]) ? (int)$lastTimestamps[$userId] : 0;
} else {
    // Backwards-compat: if stored as single value, treat as global timestamp
    $lastForUser = (int)$_SESSION['last_glyph_created_at'];
}

if ($lastForUser > 0) {
    $elapsed = time() - $lastForUser;
    if ($elapsed < $cooldownSeconds) {
        $wait = $cooldownSeconds - $elapsed;
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => 'Please wait ' . $wait . ' seconds before creating another glyph.'
        ]);
        exit;
    }
}

// Lees JSON input
$input = file_get_contents('php://input');
// error_log("Raw input: " . $input);

$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Ongeldige JSON: ' . json_last_error_msg()
    ]);
    exit;
}

// Valideer input
if (!isset($data['title']) || !isset($data['description']) || !isset($data['components'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Ontbrekende velden',
        'received' => array_keys($data ?? [])
    ]);
    exit;
}

// get user ID from session
$userId = $_SESSION['user_id'];
$title = trim($data['title']);
$description = trim($data['description']);
$components = $data['components'];

// Extra validation
if (empty($title) || empty($description)) {
    echo json_encode(['success' => false, 'message' => 'Title and description are necessary']);
    // error_log("Title or description is empty: title='$title', description='$description'");
    exit;
}

if (strlen($title) > 30) {
    echo json_encode(['success' => false, 'message' => 'Title cannot exceed 30 characters']);
    // error_log("Title exceeds 30 characters: '$title'");
    exit;
}

if (strlen($description) > 150) {
    echo json_encode(['success' => false, 'message' => 'Description cannot exceed 150 characters']);
    // error_log("Description exceeds 150 characters: '$description'");
    exit;
}

if (!is_array($components) || count($components) === 0) {
    echo json_encode(['success' => false, 'message' => 'No components provided']);
    error_log("No components provided or components is not an array");
    exit;
}

// validate every component
foreach ($components as $component) {
    if (!isset($component['type']) || !isset($component['size']) || !isset($component['coordinates'])) {
        echo json_encode(['success' => false, 'message' => 'invalid component structure']);
        error_log("Invalid component structure: " . json_encode($component));
        exit;
    }

    // validate component type
    $allowedTypes = ['circle', 'line', 'curved_line'];
    if (!in_array($component['type'], $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Invalid component type: ' . $component['type']]);
        error_log("Invalid component type: " . $component['type']);
        exit;
    }
}

// try to save the glyph using the Database class
try {
    $result = Database::saveCustomGlyph($title, $description, $components, $userId);

    if ($result['success']) {
        // Record the time of successful glyph creation for cooldown enforcement
        if (!isset($_SESSION['last_glyph_created_at']) || !is_array($_SESSION['last_glyph_created_at'])) {
            $_SESSION['last_glyph_created_at'] = [];
        }
        $_SESSION['last_glyph_created_at'][$userId] = time();

        echo json_encode([
            'success' => true,
            'message' => 'Glyph successfully saved',
            'glyph_id' => $result['glyph_id']
        ]);
    } else {
        echo json_encode($result);
    }
} catch (Exception $e) {
    error_log("Save glyph error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Unexpected error occurred while saving glyph', 'debug' => $e->getMessage()]);
}
