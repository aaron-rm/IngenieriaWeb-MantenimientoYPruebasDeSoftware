<?php
declare(strict_types=1);

/*
 * Punto de arranque de la aplicación. Cualquier entrada (web, scripts o
 * pruebas) debe cargar este archivo antes de usar modelos o controladores.
 */

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require_once BASE_PATH . '/config/config.php';
require_once APP_ROOT . '/autoload.php';
require_once APP_ROOT . '/helpers.php';

date_default_timezone_set(APP_TIMEZONE);

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

if (PHP_SAPI !== 'cli') {
    MiPedido\Core\Auth::startSession();
}
