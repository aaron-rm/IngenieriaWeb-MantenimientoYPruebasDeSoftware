<?php
/**
 * csrf.php — Generación y verificación de tokens CSRF por sesión.
 * Roles: todos (incluido en auth-check.php y login.php).
 * Acciones POST: valida el campo oculto _csrf (o _token) y aborta con HTTP 419 si no coincide.
 */
require_once __DIR__ . '/config.php';

// Reutiliza el token de la sesión activa o crea uno criptográficamente aleatorio
function csrf_token(): string
{
    if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8')
        . '">';
}

// Compara con hash_equals en tiempo constante para evitar ataques de temporización
function csrf_verificar(): void
{
    $token = $_POST['_csrf'] ?? ($_POST['_token'] ?? '');
    if (!is_string($token) || $token === '' || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        require __DIR__ . '/../errores/419.php';
        exit;
    }
}
