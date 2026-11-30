<?php
/**
 * auth-check.php — Control de acceso por sesion, restauracion por cookie "Recordarme",
 * verificacion de rol y proteccion CSRF en peticiones POST.
 *
 * Roles: Exige sesion iniciada (o la restaura si hay una cookie "recordarme" valida);
 * si la pagina declara $rolesPermitidos (array), verifica que $_SESSION['rol']
 * este incluido. Si no hay sesion redirige a login.php; si el rol no esta permitido
 * redirige a pages/orders.php con error.
 * Acciones POST/GET: En toda peticion POST verifica automaticamente el token CSRF.
 * Dependencias: includes/config.php, includes/csrf.php e includes/recordar.php.
 *
 * Ejemplo de uso en paginas protegidas:
 *      $rolesPermitidos = ['cashier', 'supervisor', 'gerente'];
 *      require_once __DIR__ . '/../includes/auth-check.php';
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/recordar.php';

// Si no hay sesion activa pero existe cookie "recordarme", intentamos restaurarla
if (!isset($_SESSION['rol']) && !empty($_COOKIE[COOKIE_REMEMBER])) {
    restaurarSesionDesdeCookie();
}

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

// Verificamos el token CSRF en toda peticion POST hacia paginas protegidas
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verificar();
}
