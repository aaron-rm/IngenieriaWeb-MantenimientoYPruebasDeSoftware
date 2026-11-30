<?php
/**
 * csrf.php — Generacion y verificacion de tokens CSRF por sesion.
 *
 * Roles: No aplica (utilidad de seguridad incluida por auth-check.php y login.php).
 * Acciones POST/GET: Valida el campo oculto '_csrf' en peticiones POST.
 * Dependencias: includes/config.php y errores/419.php.
 */

require_once __DIR__ . '/config.php';

/**
 * Obtiene el token CSRF de la sesion actual o genera uno nuevo con random_bytes.
 *
 * @return string Token CSRF en formato hexadecimal.
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

/**
 * Genera el campo HTML oculto con el token CSRF para formularios POST.
 *
 * @return string Etiqueta <input type="hidden" name="_csrf" ...>.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8')
        . '">';
}

/**
 * Verifica el token CSRF recibido por POST en tiempos constantes con hash_equals.
 * Si el token falta o no coincide, responde con HTTP 419, muestra errores/419.php y termina.
 *
 * @return void
 */
function csrf_verificar(): void
{
    $token = $_POST['_csrf'] ?? ($_POST['_token'] ?? '');

    if (!is_string($token) || $token === '' || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        require __DIR__ . '/../errores/419.php';
        exit;
    }
}
