<?php
/**
 * Controlador de sobre-nosotros.php — Pagina publica "Sobre Nosotros".
 * Prepara $equipo para la vista views/sobre-nosotros.php.
 *
 * Muestra la foto, nombre, cedula, carrera y resumen de experiencia
 * de cada integrante leyendo los registros de la tabla equipo en MySQL
 * mediante PDO.
 *
 * Roles: Publica (no requiere sesion; no define $rolesPermitidos).
 * Acciones POST/GET: Ninguna.
 * Dependencias de datos.php: listarEquipo().
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/datos.php';

$equipo = listarEquipo();

require __DIR__ . '/views/sobre-nosotros.php';
