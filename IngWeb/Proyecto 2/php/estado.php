<?php
/**
 * Controlador de estado.php — Pagina publica de diagnostico del sistema y base de datos.
 * Prepara $estado, $h y $esGerente para la vista views/estado.php.
 *
 * Muestra la version de PHP, datos no sensibles de conexion (host, puerto,
 * base de datos, usuario) y tablas clave encontradas, sin exponer nunca la
 * contrasena ni trazas internas.
 *
 * Roles: Publica (no requiere sesion).
 * Acciones POST/GET: Ninguna. Los datos de conexion solo se muestran al gerente.
 * Dependencias: includes/config.php, includes/reportes.php.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/reportes.php';

$estado = estadoBaseDatos();

// Escapa y muestra un texto de reserva si viene vacio
$h = fn($valor, string $vacio = '(vacío)'): string =>
    htmlspecialchars((string) $valor !== '' ? (string) $valor : $vacio, ENT_QUOTES, 'UTF-8');

// Los datos de conexion solo se muestran al gerente
$esGerente = ($_SESSION['rol'] ?? '') === 'gerente';

require __DIR__ . '/views/estado.php';
