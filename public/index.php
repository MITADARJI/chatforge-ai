<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

// Lightweight PSR-4 style autoloader (zero external framework dependencies)
spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'App\\' => BASE_PATH . '/app/',
        'Config\\' => BASE_PATH . '/config/',
    ];

    foreach ($prefixes as $prefix => $dir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }
        $relative = substr($class, $len);
        $file = $dir . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
        return;
    }
});

use App\Helpers\Env;
use App\Helpers\Security;

Env::load(BASE_PATH . '/.env');
$appConfig = require BASE_PATH . '/config/app.php';

date_default_timezone_set((string) ($appConfig['timezone'] ?? 'UTC'));
Security::sendSecurityHeaders();
Security::startSecureSession($appConfig['session'] ?? []);

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$rawPath = (string) (parse_url($requestUri, PHP_URL_PATH) ?? '/');

// Auto-detect subfolder base path (supports root vhosts, /chatforge_ai, and /chatforge_ai/public)
$scriptDir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$parentDir = preg_replace('#/public$#i', '', $scriptDir) ?? $scriptDir;
$basePath = '';
if ($scriptDir !== '' && $scriptDir !== '/' && ($rawPath === $scriptDir || str_starts_with($rawPath, $scriptDir . '/'))) {
    $basePath = $scriptDir;
} elseif ($parentDir !== '' && $parentDir !== '/' && ($rawPath === $parentDir || str_starts_with($rawPath, $parentDir . '/'))) {
    $basePath = $parentDir;
}
define('APP_BASE_PATH', $basePath);

$path = $rawPath;
if ($basePath !== '' && str_starts_with($path, $basePath)) {
    $path = substr($path, strlen($basePath));
}
if ($path === '' || $path === false) {
    $path = '/';
}

// Allow static assets when running via `php -S 127.0.0.1:8080 -t public`
if (PHP_SAPI === 'cli-server') {
    $staticFile = __DIR__ . $path;
    if ($path !== '/' && is_file($staticFile)) {
        return false;
    }
}

$router = require BASE_PATH . '/routes/web.php';
$router($method, $path, $appConfig);
