<?php
/**
 * config.php - Configuracion global de sesion, zona horaria y rutas base.
 *
 * - Inicia la sesion con cookies endurecidas (HttpOnly, SameSite=Lax,
 *   Secure cuando hay HTTPS).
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

if (session_status() !== PHP_SESSION_ACTIVE) {
    // Endurecemos la cookie de sesion antes de iniciar la sesion
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'path'     => '/',
    ]);
    session_start();
}

date_default_timezone_set('America/Panama');

// Detectamos la carpeta raiz del proyecto (la que contiene php/, css/, html/, img/)
// a partir de la URL del script actual, sin importar la profundidad.
$scriptName = $_SERVER['SCRIPT_NAME'];
$pos = strpos($scriptName, '/php/');
$BASE = ($pos !== false) ? substr($scriptName, 0, $pos) . '/' : '/';

define('BASE_URL', $BASE);          // ej: "/MiPedidoPHP/"
define('CSS_URL', $BASE . 'css/');  // ej: "/MiPedidoPHP/css/"
define('IMG_URL', $BASE . 'img/');  // ej: "/MiPedidoPHP/img/"
define('APP_URL', $BASE . 'php/');  // ej: "/MiPedidoPHP/php/"
