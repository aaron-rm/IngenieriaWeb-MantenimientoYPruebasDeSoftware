<?php
declare(strict_types=1);

/*
 * Página de diagnóstico. Muestra la versión de PHP, la configuración de la
 * base de datos (sin la contraseña) y si las tablas principales existen.
 * Es útil para comprobar un despliegue sin activar los errores de PHP.
 */

require __DIR__ . '/_bootstrap.php';

MiPedido\Controllers\EstadoController::index();
