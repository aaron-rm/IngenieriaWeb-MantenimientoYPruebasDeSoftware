<?php
/**
 * db.php — Conexion singleton a MySQL mediante PDO.
 *
 * Roles: No aplica (modulo de infraestructura incluido por includes/datos.php).
 * Acciones POST/GET: Ninguna.
 * Dependencias de datos.php: Ninguna (datos.php depende de este archivo).
 *
 * Orden de prioridad de credenciales:
 *   1. config/database.local.php (retorna ['host', 'port', 'name', 'user', 'pass'])
 *   2. Variables de entorno DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS
 *   3. Respaldo en localhost / CLI: 127.0.0.1:3306, base mipedido_db, usuario root sin clave
 */

/**
 * Devuelve la instancia unica (singleton) de conexion PDO hacia MySQL.
 *
 * Resuelve las credenciales en orden de prioridad (archivo local, variables
 * de entorno y respaldo automatico solo en localhost/CLI). Si faltan datos
 * o falla la conexion, registra el error, responde HTTP 503 y termina la
 * ejecucion.
 *
 * @return PDO Conexion activa con modo de excepciones y sentencias preparadas nativas.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
    $esLocal    = (PHP_SAPI === 'cli') || in_array($remoteAddr, ['127.0.0.1', '::1'], true);

    $config = [
        'host' => '',
        'port' => '',
        'name' => '',
        'user' => '',
        'pass' => '',
    ];

    // 1. Archivo local de credenciales
    $localFile  = __DIR__ . '/../../config/database.local.php';
    $tieneLocal = false;
    $passLocal  = false;
    if (is_file($localFile)) {
        $local = require $localFile;
        if (is_array($local)) {
            foreach (['host', 'port', 'name', 'user'] as $k) {
                if (isset($local[$k]) && (is_int($local[$k]) || (is_string($local[$k]) && trim($local[$k]) !== ''))) {
                    $config[$k] = trim((string) $local[$k]);
                    $tieneLocal = true;
                }
            }
            // Se usa array_key_exists para aceptar clave vacia ("") en entornos locales como XAMPP
            if ($tieneLocal && array_key_exists('pass', $local) && is_string($local['pass'])) {
                $config['pass'] = $local['pass'];
                $passLocal      = true;
            }
        }
    }

    // 2. Variables de entorno DB_*
    $tieneEnv = false;
    foreach (['host' => 'DB_HOST', 'port' => 'DB_PORT', 'name' => 'DB_NAME', 'user' => 'DB_USER'] as $k => $envKey) {
        $val = getenv($envKey);
        if ($config[$k] === '' && $val !== false && trim($val) !== '') {
            $config[$k] = trim($val);
            $tieneEnv   = true;
        }
    }
    if (!$passLocal && ($tieneEnv || !$tieneLocal)) {
        $valPass = getenv('DB_PASS');
        if ($valPass !== false) {
            $config['pass'] = $valPass;
        }
    }

    // 3. Respaldo en localhost / CLI si faltan credenciales (nunca se aplica en hosting remoto)
    if ($esLocal && ($config['host'] === '' || $config['name'] === '' || $config['user'] === '')) {
        if ($config['host'] === '') $config['host'] = '127.0.0.1';
        if ($config['port'] === '') $config['port'] = '3306';
        if ($config['name'] === '') $config['name'] = 'mipedido_db';
        if ($config['user'] === '') $config['user'] = 'root';
    }

    if ($config['port'] === '') {
        $config['port'] = '3306';
    }

    if ($config['host'] === '' || $config['name'] === '' || $config['user'] === '') {
        http_response_code(503);
        exit('Base de datos no disponible');
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $config['host'],
        $config['port'],
        $config['name']
    );

    try {
        $pdo = new PDO($dsn, $config['user'], $config['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Desactiva emulacion para usar sentencias preparadas nativas de MySQL
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(503);
        exit('Base de datos no disponible');
    }

    return $pdo;
}
