<?php
/**
 * auth-check.php — Control de acceso por sesion y por rol.
 *
 * Roles: Exige sesion iniciada; si la pagina declara $rolesPermitidos (array),
 * verifica que $_SESSION['rol'] este incluido. Si no hay sesion redirige a
 * login.php; si el rol no esta permitido redirige a pages/orders.php con error.
 * Acciones POST/GET: Ninguna.
 * Dependencias de datos.php: Ninguna (incluye includes/config.php).
 *
 * Ejemplo de uso en paginas protegidas:
 *      $rolesPermitidos = ['cashier', 'supervisor', 'gerente'];
 *      require_once __DIR__ . '/../includes/auth-check.php';
 */

require_once __DIR__ . '/config.php';

// Verificamos que exista una sesion activa con usuario logueado
$rolSesion = $_SESSION['rol'] ?? null;

if ($rolSesion === null) {
    // No hay sesion -> lo mandamos al login
    header('Location: ' . APP_URL . 'login.php');
    exit;
}

// Si la pagina definio una lista de roles permitidos, validamos
if (isset($rolesPermitidos) && is_array($rolesPermitidos)) {
    if (!in_array($rolSesion, $rolesPermitidos, true)) {
        $_SESSION['mensajeError'] = 'No tienes permiso para acceder a esa seccion.';
        header('Location: ' . APP_URL . 'pages/orders.php');
        exit;
    }
}
