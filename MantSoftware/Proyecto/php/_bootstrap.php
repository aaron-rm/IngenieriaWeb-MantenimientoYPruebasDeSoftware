<?php
declare(strict_types=1);

/*
 * Arranque común de todas las páginas públicas.
 * Carga la aplicación, envía las cabeceras de seguridad e inicia la sesión.
 */

require dirname(__DIR__) . '/app/bootstrap.php';

MiPedido\Core\Response::securityHeaders();
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
