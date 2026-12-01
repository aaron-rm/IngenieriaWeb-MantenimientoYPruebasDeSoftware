<?php
/**
 * auth-check.php — Guardián de sesión, restauración por cookie "Recordarme", control de roles y CSRF.
 * Roles: exige sesión activa y valida que $_SESSION['rol'] pertenezca a $rolesPermitidos.
 * Acciones POST: verifica automáticamente el token CSRF antes de ejecutar la página.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/recordar.php';

// Intenta restaurar la sesión desde la cookie persistente antes de redirigir al login
if (!isset($_SESSION['rol']) && !empty($_COOKIE[COOKIE_REMEMBER])) {
    restaurarSesionDesdeCookie();
}

$rolSesion = $_SESSION['rol'] ?? null;
if ($rolSesion === null) {
    header('Location: ' . APP_URL . 'login.php');
    exit;
}

if (isset($rolesPermitidos) && is_array($rolesPermitidos) && !in_array($rolSesion, $rolesPermitidos, true)) {
    $_SESSION['mensajeError'] = 'No tienes permiso para acceder a esa seccion.';
    header('Location: ' . APP_URL . 'pages/orders.php');
    exit;
}

// Protege todas las páginas internas frente a ataques CSRF en envíos POST
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verificar();
}
