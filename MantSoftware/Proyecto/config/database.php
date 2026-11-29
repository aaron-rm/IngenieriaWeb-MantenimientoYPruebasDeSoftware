<?php
declare(strict_types=1);

/*
 * Configuración de MySQL.
 *
 * Orden de prioridad:
 *   1. config/database.local.php (credenciales del servidor, no se sube a Git).
 *   2. Variables de entorno DB_*.
 *   3. Valores por defecto: localhost en desarrollo y vacío en producción.
 *
 * Los valores vacíos se ignoran para que un archivo de ejemplo no sobrescriba
 * una configuración válida. En producción, si no hay credenciales, la app
 * muestra un aviso de configuración en lugar de intentar entrar como root.
 */

$esLocal = defined('APP_ENV') && APP_ENV === 'local';

$porDefecto = $esLocal
    ? ['host' => '127.0.0.1', 'port' => '3306', 'name' => 'mipedido_db', 'user' => 'root', 'pass' => '']
    : ['host' => '', 'port' => '3306', 'name' => '', 'user' => '', 'pass' => ''];

$config = [
    'host' => getenv('DB_HOST') ?: $porDefecto['host'],
    'port' => getenv('DB_PORT') ?: $porDefecto['port'],
    'name' => getenv('DB_NAME') ?: $porDefecto['name'],
    'user' => getenv('DB_USER') ?: $porDefecto['user'],
    'pass' => getenv('DB_PASS') ?: $porDefecto['pass'],
    'charset' => 'utf8mb4',
];

$local = __DIR__ . '/database.local.php';

if (is_file($local)) {
    $valores = require $local;

    if (is_array($valores)) {
        foreach ($valores as $clave => $valor) {
            if (!array_key_exists($clave, $config)) {
                continue;
            }

            if (is_int($valor) || (is_string($valor) && trim($valor) !== '')) {
                $config[$clave] = is_string($valor) ? trim($valor) : $valor;
            }
        }
    }
}

return $config;
