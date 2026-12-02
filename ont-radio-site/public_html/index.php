<?php
declare(strict_types=1);

if (!defined('ONT_DOCROOT')) define('ONT_DOCROOT', __DIR__);
// src docroot içinde (InfinityFree) veya kardeş klasörde olabilir
$__src = __DIR__ . '/src/bootstrap.php';
if (!is_file($__src)) $__src = dirname(__DIR__) . '/src/bootstrap.php';
require $__src;

$router = new Router();
require dirname($__src) . '/routes.php';

// istek yolu
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rawurldecode($path);
// base'i temizle (subdir kurulum için)
$script = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($script !== '' && $script !== '/' && str_starts_with($path, $script)) {
    $path = substr($path, strlen($script));
}
if ($path === '') $path = '/';

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
