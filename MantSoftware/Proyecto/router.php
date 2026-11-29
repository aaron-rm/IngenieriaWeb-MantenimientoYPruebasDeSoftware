<?php
declare(strict_types=1);

/*
 * Router para el servidor embebido de PHP:
 *   php -S 127.0.0.1:8000 router.php
 *
 * Solo sirve recursos estáticos de css/, js/ e img/ y las páginas de php/.
 * Cualquier otra ruta responde con la página 404 de la aplicación.
 */

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

if (preg_match('#^/(css|js|img)/[A-Za-z0-9._/-]+$#', $path)) {
    $file = realpath(__DIR__ . $path);
    $root = realpath(__DIR__);

    if ($file !== false && $root !== false
        && str_starts_with($file, $root . DIRECTORY_SEPARATOR)
        && is_file($file)) {
        return false;
    }

    http_response_code(404);
    exit;
}

if ($path === '/' || $path === '/php' || $path === '/php/') {
    require __DIR__ . '/php/home.php';
    return true;
}

if (preg_match('#^/(?:php/)?([a-z0-9-]+)\.php$#', $path, $coincidencia)) {
    $pagina = __DIR__ . '/php/' . $coincidencia[1] . '.php';

    if (is_file($pagina)) {
        require $pagina;
        return true;
    }
}

http_response_code(404);
require __DIR__ . '/php/404.php';
