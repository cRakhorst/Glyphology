<?php
define('ROOT_PATH', dirname(__DIR__));

$appConfig = require ROOT_PATH . '/config/app.php';
error_reporting(E_ALL);

if ($appConfig['env'] === 'dev') {
    ini_set('display_errors' , '1');
    ini_set('display_startup_errors', '1');
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', ROOT_PATH . '/logs/php-error.log');
}

require_once __DIR__ . '/classes/autoloader.php';
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

require_once ROOT_PATH . '/src/classes/functions.php';
// $db = new Database();
session_start();