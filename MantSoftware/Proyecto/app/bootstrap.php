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

// En producción nunca se muestra la traza: se registra en el log y se
// responde la página 500. En local se deja que PHP muestre el error completo.
if (PHP_SAPI !== 'cli' && !APP_DEBUG) {
    set_exception_handler(static function (Throwable $e): void {
        error_log(sprintf(
            '[MiPedido] %s (%s:%d)',
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ));

        if (!headers_sent()) {
            http_response_code(500);
        }

        try {
            MiPedido\Core\Response::serverError();
        } catch (Throwable) {
            echo 'Ocurrió un error inesperado. Intenta de nuevo en unos minutos.';
        }
    });

    register_shutdown_function(static function (): void {
        $error = error_get_last();

        if ($error === null || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            return;
        }

        error_log(sprintf('[MiPedido] %s (%s:%d)', $error['message'], $error['file'], $error['line']));

        if (!headers_sent()) {
            http_response_code(500);
            echo '<!doctype html><meta charset="utf-8"><title>Error</title>'
                . '<p>Ocurrió un error inesperado. Intenta de nuevo en unos minutos.</p>';
        }
    });
}
