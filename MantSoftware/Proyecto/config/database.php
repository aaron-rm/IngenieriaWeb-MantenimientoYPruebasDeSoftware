<?php
declare(strict_types=1);

/**
 * Configuración de la base de datos.
 *
 * Los valores se pueden sobrescribir con variables de entorno o con
 * config/database.local.php (recomendado en el servidor).
 */
$env = static function (string $key, string $default): string {
    $value = getenv($key);

    return $value === false || $value === '' ? $default : $value;
};

$config = [
    'host' => $env('DB_HOST', '127.0.0.1'),
    'port' => $env('DB_PORT', '3306'),
    'name' => $env('DB_NAME', 'mipedido_db'),
    'user' => $env('DB_USER', 'root'),
    'pass' => $env('DB_PASS', ''),
    'charset' => 'utf8mb4',
];

$local = __DIR__ . '/database.local.php';
if (is_file($local)) {
    // Los valores vacíos no pisan los de por defecto ni los del entorno.
    $valores = array_filter(require $local, static fn ($valor) => $valor !== '' && $valor !== null);
    $config = array_merge($config, $valores);
}

return $config;
