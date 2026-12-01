<?php
/**
 * logout.php — Cierra la sesion activa y regresa siempre a login.php
 * (requisito explicito de la guia del profesor).
 *
 * Roles: Publica / cualquier usuario autenticado (no define $rolesPermitidos).
 * Acciones POST/GET: Ninguna (cierra la sesion directamente).
 * Dependencias: includes/config.php, includes/recordar.php.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/recordar.php';

// Borramos la fila de "recordarme" en la base de datos y la cookie del navegador
eliminarRecuerdoActual();

// Los datos viven en MySQL, asi que la sesion se puede borrar entera
$_SESSION = [];
session_destroy();

// Sesion nueva y vacia con otro ID, por si login.php necesita CSRF
session_start();
session_regenerate_id(true);

header('Location: login.php');
exit;
