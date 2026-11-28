<?php
declare(strict_types=1);

namespace MiPedido\Core;

/*
 * Token CSRF por sesión. Todos los formularios lo envían en el campo _token.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf'];
    }

    public static function verify(): void
    {
        $token = $_POST['_token'] ?? '';

        if (!is_string($token) || !hash_equals(self::token(), $token)) {
            http_response_code(419);
            \render_view('errores/419', [
                'message' => 'La sesión expiró. Recarga la página e intenta de nuevo.',
            ]);
            exit;
        }
    }
}
