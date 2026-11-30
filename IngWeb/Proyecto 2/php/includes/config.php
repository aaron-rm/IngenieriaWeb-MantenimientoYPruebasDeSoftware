<?php
/**
 * config.php - Configuracion global de sesion, cabeceras de seguridad, zona horaria y rutas base.
 *
 * - Envia cabeceras HTTP de seguridad (X-Content-Type-Options, X-Frame-Options,
 *   Referrer-Policy, Permissions-Policy, Content-Security-Policy y HSTS en HTTPS).
 * - Inicia la sesion con cookies endurecidas (HttpOnly, SameSite=Lax,
 *   Secure cuando hay HTTPS) y controla su expiracion a las 2 horas desde el
 *   inicio o tras 2 horas sin actividad.
 * - Fija la zona horaria en America/Panama.
 * - Calcula BASE_URL, CSS_URL, IMG_URL y APP_URL segun la ubicacion del
 *   script actual para generar enlaces validos desde php/ o php/pages/.
 *
 * Roles: No aplica (archivo de configuracion incluido en paginas publicas y privadas).
 * Acciones POST/GET: Ninguna.
 * Dependencias de datos.php: Ninguna.
 *
 * Se debe incluir con: require_once __DIR__ . '/includes/config.php';
 * (o '../includes/config.php' dentro de php/pages/)
 */

date_default_timezone_set('America/Panama');

$esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

// Detectamos la carpeta raiz del proyecto (la que contiene php/, css/, html/, img/)
// a partir de la URL del script actual, sin importar la profundidad.
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$pos = strpos($scriptName, '/php/');
$BASE = ($pos !== false) ? substr($scriptName, 0, $pos) . '/' : '/';

define('BASE_URL', $BASE);          // ej: "/MiPedidoPHP/"
define('CSS_URL', $BASE . 'css/');  // ej: "/MiPedidoPHP/css/"
define('IMG_URL', $BASE . 'img/');  // ej: "/MiPedidoPHP/img/"
define('APP_URL', $BASE . 'php/');  // ej: "/MiPedidoPHP/php/"

// Constantes de sesion y cookie "Recordarme"
define('SESSION_LIFETIME', 7200);               // 2 horas en segundos
define('COOKIE_REMEMBER', 'mipedido_recordar'); // nombre de la cookie persistente
define('COOKIE_REMEMBER_DAYS', 30);             // duracion de 30 dias
define('COOKIE_PATH', '/');
define('COOKIE_SECURE', $esHttps);
define('COOKIE_SAMESITE', 'Lax');

// Cabeceras HTTP de seguridad (mismas que Response::securityHeaders en MantSoftware)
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
    // Endurecemos la cookie de sesion antes de iniciar la sesion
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

// Expiracion de sesion: cerrar si pasan 2 h desde el inicio o 2 h sin actividad
$ahora = time();
$expiradaPorInicio    = isset($_SESSION['iniciada']) && ($ahora - (int) $_SESSION['iniciada'] > SESSION_LIFETIME);
$expiradaPorActividad = isset($_SESSION['ultima_actividad']) && ($ahora - (int) $_SESSION['ultima_actividad'] > SESSION_LIFETIME);

if ($expiradaPorInicio || $expiradaPorActividad) {
    $_SESSION = [];
    if (ini_get('session.use_cookies') && !headers_sent()) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            $ahora - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
    session_start();
    session_regenerate_id(true);
    $_SESSION['iniciada']         = $ahora;
    $_SESSION['ultima_actividad'] = $ahora;
    // Sin redirigir: las paginas publicas siguen cargando y auth-check.php
    // manda a login (o restaura "Recordarme") en las paginas protegidas.
}

$_SESSION['iniciada']         ??= $ahora;
$_SESSION['ultima_actividad'] = $ahora;
