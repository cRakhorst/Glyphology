<?php
require_once __DIR__ . '/../../src/bootstrap.php';
require_once ROOT_PATH . '/src/Core/Database.php';

use App\Controllers\AuthController;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Validators\LoginValidator;
use App\Validators\registerValidator;

header('Content-Type: appplication/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$pdo = (new Database())->connect();
$controller = new AuthController(
  new AuthService(new UserRepository($pdo)),
  new LoginValidator(),
  new registerValidator()  
);
$controller->register();