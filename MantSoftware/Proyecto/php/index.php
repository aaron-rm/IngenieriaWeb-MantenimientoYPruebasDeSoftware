<?php
declare(strict_types=1);

use MiPedido\Controllers\AuthController;
use MiPedido\Controllers\ComandaController;
use MiPedido\Controllers\HomeController;
use MiPedido\Controllers\InventarioController;
use MiPedido\Controllers\PedidoController;
use MiPedido\Controllers\SeccionController;
use MiPedido\Controllers\VentaController;
use MiPedido\Core\Response;

require dirname(__DIR__) . '/app/bootstrap.php';

Response::securityHeaders();
header('Cache-Control: no-store, no-cache, must-revalidate');

$routes = [
    '/'                    => [HomeController::class, 'index'],
    '/home.php'            => [HomeController::class, 'index'],
    '/sobre-nosotros.php'  => [HomeController::class, 'about'],
    '/login.php'           => [AuthController::class, 'login'],
    '/logout.php'          => [AuthController::class, 'logout'],
    '/pedidos.php'         => [PedidoController::class, 'index'],
    '/comandas.php'        => [ComandaController::class, 'index'],
    '/ventas.php'          => [VentaController::class, 'index'],
    '/secciones.php'       => [SeccionController::class, 'index'],
    '/inventario.php'      => [InventarioController::class, 'index'],
];

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = parse_url(APP_URL, PHP_URL_PATH) ?: '';

if ($base !== '' && str_starts_with($uri, $base)) {
    $uri = substr($uri, strlen($base));
}

$uri = '/' . ltrim($uri, '/');
$uri = rtrim($uri, '/') ?: '/';

$route = $routes[$uri] ?? null;

if ($route === null) {
    Response::notFound();
}

try {
    [$controller, $method] = $route;
    $controller::$method();
} catch (Throwable $e) {
    if (APP_DEBUG) {
        throw $e;
    }

    Response::serverError();
}
