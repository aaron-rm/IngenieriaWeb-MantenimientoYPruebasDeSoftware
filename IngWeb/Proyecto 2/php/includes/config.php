<?php
/**
 * config.php — Configuración global de zona horaria, rutas base, cabeceras HTTP de seguridad y sesión.
 * Roles: todos (incluido en páginas públicas y protegidas).
 * Acciones: ninguna (expira la sesión tras 2 h sin redirigir para no bloquear páginas públicas).
 */

date_default_timezone_set('America/Panama');

$esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

// Calcula la raíz del proyecto a partir de /php/ para que los enlaces funcionen desde cualquier subcarpeta
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$pos  = strpos($scriptName, '/php/');
$BASE = ($pos !== false) ? substr($scriptName, 0, $pos) . '/' : '/';

define('BASE_URL', $BASE);
define('CSS_URL',  $BASE . 'css/');
define('IMG_URL',  $BASE . 'img/');
define('APP_URL',  $BASE . 'php/');

define('SESSION_LIFETIME',     7200);
define('COOKIE_REMEMBER',      'mipedido_recordar');
define('COOKIE_REMEMBER_DAYS', 30);
define('COOKIE_PATH',          '/');
define('COOKIE_SECURE',        $esHttps);
define('COOKIE_SAMESITE',      'Lax');

if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self'; base-uri 'self'; form-action 'self'");
    if (COOKIE_SECURE) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    // Endurece la cookie de sesión antes de abrirla para impedir acceso desde JS y fugas cross-site
    ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME);
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => COOKIE_PATH,
        'secure'   => COOKIE_SECURE,
        'httponly' => true,
        'samesite' => COOKIE_SAMESITE,
    ]);
    session_start();
}

// Reinicia la sesión si supera 2 h desde el inicio o 2 h de inactividad, sin redirigir
$ahora = time();
$expiradaPorInicio    = isset($_SESSION['iniciada']) && ($ahora - (int) $_SESSION['iniciada'] > SESSION_LIFETIME);
$expiradaPorActividad = isset($_SESSION['ultima_actividad']) && ($ahora - (int) $_SESSION['ultima_actividad'] > SESSION_LIFETIME);

if ($expiradaPorInicio || $expiradaPorActividad) {
    $_SESSION = [];
    if (ini_get('session.use_cookies') && !headers_sent()) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', $ahora - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
    session_regenerate_id(true);
}

$_SESSION['iniciada']         ??= $ahora;
$_SESSION['ultima_actividad'] = $ahora;
