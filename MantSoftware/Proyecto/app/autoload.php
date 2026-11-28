<?php
declare(strict_types=1);

/*
 * Autoloader simple: convierte MiPedido\Core\Auth en app/Core/Auth.php.
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'MiPedido\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = APP_ROOT . '/' . $relative . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});
