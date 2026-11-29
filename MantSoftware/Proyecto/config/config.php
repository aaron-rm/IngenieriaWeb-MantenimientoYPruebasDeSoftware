<?php
declare(strict_types=1);

/*
 * Configuración central de MiPedido.
 * Los valores se leen de variables de entorno (.env) y, si no existen, se usan
 * los valores por defecto de desarrollo.
 */

$envFile = BASE_PATH . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $key = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
    }
}

function env(string $key, mixed $default = null): mixed
{
    $value = getenv($key);

    return $value === false || $value === '' ? $default : $value;
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

$defaultUrl = 'http://localhost/MiPedido/php';
if (PHP_SAPI !== 'cli' && isset($_SERVER['HTTP_HOST'])) {
    $scheme = $isHttps ? 'https' : 'http';
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $pos = strpos($script, '/php/');

    if ($pos !== false) {
        // La petición ya entra por la carpeta php/.
        $basePath = substr($script, 0, $pos + 4);
    } else {
        // La petición entra por index.php en la raíz del proyecto.
        $directorio = rtrim(str_replace('\\', '/', dirname($script)), '/');
        $basePath = ($directorio === '' || $directorio === '.') ? '/php' : $directorio . '/php';
    }

    $defaultUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] . $basePath;
}

define('APP_NAME', (string) env('APP_NAME', 'MiPedido'));
// Sin .env el proyecto se considera producción: así un despliegue nunca
// muestra trazas de error ni credenciales. En local, .env define APP_ENV=local.
define('APP_ENV', (string) env('APP_ENV', 'production'));
define('APP_DEBUG', filter_var(env('APP_DEBUG', APP_ENV === 'local' ? '1' : '0'), FILTER_VALIDATE_BOOLEAN));
define('APP_TIMEZONE', (string) env('APP_TIMEZONE', 'America/Panama'));
define('APP_URL', rtrim((string) env('APP_URL', $defaultUrl), '/'));
define('BASE_URL', (string) preg_replace('#/php$#', '', APP_URL));
define('ASSET_URL', BASE_URL);
define('IMG_URL', BASE_URL . '/img');
define('CSS_URL', BASE_URL . '/css');
define('JS_URL', BASE_URL . '/js');

define('APP_ROOT', BASE_PATH . '/app');

$dbConfig = require BASE_PATH . '/config/database.php';

define('DB_HOST', (string) $dbConfig['host']);
define('DB_PORT', (int) $dbConfig['port']);
define('DB_NAME', (string) $dbConfig['name']);
define('DB_USER', (string) $dbConfig['user']);
define('DB_PASS', (string) $dbConfig['pass']);
define('DB_CHARSET', (string) ($dbConfig['charset'] ?? 'utf8mb4'));

define('SESSION_NAME', (string) env('SESSION_NAME', 'MIPEDIDO_SESION'));
define('SESSION_LIFETIME', (int) env('SESSION_LIFETIME', 7200));
define('COOKIE_REMEMBER', (string) env('COOKIE_REMEMBER', 'mipedido_recordar'));
define('COOKIE_REMEMBER_DAYS', (int) env('COOKIE_REMEMBER_DAYS', 30));
define('COOKIE_PATH', parse_url(BASE_URL, PHP_URL_PATH) ?: '/');
define('COOKIE_SECURE', $isHttps);
define('COOKIE_SAMESITE', 'Lax');

define('CURRENCY', (string) env('CURRENCY', '$'));

define('RESTAURANT', require BASE_PATH . '/config/restaurant.php');

