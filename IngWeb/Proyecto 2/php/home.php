<?php
/**
 * Controlador de home.php — Pagina de inicio: bienvenida, 3 noticias (2 articulos + 1 video) y enlace a login.
 * Prepara $msgError para la vista views/home.php.
 *
 * Roles: Publica (no requiere sesion).
 * Acciones POST/GET: Ninguna (solo muestra $_SESSION['mensajeError'] si existe).
 * Dependencias: includes/config.php.
 */
require_once __DIR__ . '/includes/config.php';

// Mensaje de error que dejo auth-check.php (rol sin permiso); se muestra una sola vez
$msgError = $_SESSION['mensajeError'] ?? null;
unset($_SESSION['mensajeError']);

require __DIR__ . '/views/home.php';
