<?php
/**
 * db.php — Resolución de credenciales y conexión singleton a MySQL mediante PDO.
 * Roles: infraestructura interna (incluido por datos.php, recordar.php y reportes.php).
 * Acciones: expone credencialesDb() y db(); responde HTTP 503 si no hay conexión disponible.
 */

// Prioridad de credenciales: 1) config/database.local.php, 2) variables DB_*, 3) respaldo en localhost/CLI
function credencialesDb(): array
{
    $cfg        = ['host' => '', 'port' => '', 'name' => '', 'user' => '', 'pass' => ''];
    $tieneLocal = false;
    $passLocal  = false;

    $localFile = __DIR__ . '/../../config/database.local.php';
    if (is_file($localFile) && is_array($local = require $localFile)) {
        foreach (['host', 'port', 'name', 'user'] as $k) {
            if (isset($local[$k]) && (is_int($local[$k]) || (is_string($local[$k]) && trim($local[$k]) !== ''))) {
                $cfg[$k]    = trim((string) $local[$k]);
                $tieneLocal = true;
            }
        }
        // array_key_exists acepta clave vacía ("") usada en entornos locales como XAMPP
        if ($tieneLocal && array_key_exists('pass', $local) && is_string($local['pass'])) {
            $cfg['pass'] = $local['pass'];
            $passLocal   = true;
        }
    }

    $tieneEnv = false;
    foreach (['host' => 'DB_HOST', 'port' => 'DB_PORT', 'name' => 'DB_NAME', 'user' => 'DB_USER'] as $k => $envKey) {
        $val = getenv($envKey);
        if ($cfg[$k] === '' && $val !== false && trim($val) !== '') {
            $cfg[$k]  = trim($val);
            $tieneEnv = true;
        }
    }
    if (!$passLocal && ($tieneEnv || !$tieneLocal) && ($valPass = getenv('DB_PASS')) !== false) {
        $cfg['pass'] = $valPass;
    }

    // El respaldo por defecto solo aplica en localhost/CLI para no usar credenciales locales en hosting
    $esLocal = (PHP_SAPI === 'cli') || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    if ($esLocal && ($cfg['host'] === '' || $cfg['name'] === '' || $cfg['user'] === '')) {
        $cfg['host'] = $cfg['host'] !== '' ? $cfg['host'] : '127.0.0.1';
        $cfg['name'] = $cfg['name'] !== '' ? $cfg['name'] : 'mipedido_db';
        $cfg['user'] = $cfg['user'] !== '' ? $cfg['user'] : 'root';
    }
    if ($cfg['port'] === '') {
        $cfg['port'] = '3306';
    }

    return $cfg;
}

// Reutiliza una única conexión PDO por petición para no agotar el límite de conexiones del servidor
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = credencialesDb();
    if ($cfg['host'] === '' || $cfg['name'] === '' || $cfg['user'] === '') {
        http_response_code(503);
        exit('Base de datos no disponible');
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $cfg['host'], $cfg['port'], $cfg['name']);
    try {
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // Fuerza sentencias preparadas nativas en MySQL
        ]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(503);
        exit('Base de datos no disponible');
    }

    return $pdo;
}
