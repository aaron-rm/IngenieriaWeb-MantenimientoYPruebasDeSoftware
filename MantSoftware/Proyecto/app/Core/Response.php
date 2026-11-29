<?php
declare(strict_types=1);

namespace MiPedido\Core;

/*
 * Respuestas HTTP reutilizables. Los controladores no escriben headers a mano.
 */
final class Response
{
    public static function redirect(string $path): never
    {
        header('Location: ' . \url($path));
        exit;
    }

    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function notFound(string $message = 'La página solicitada no existe.'): never
    {
        http_response_code(404);
        \render_view('errores/404', ['message' => $message]);
        exit;
    }

    public static function serverError(string $message = 'Ocurrió un error inesperado.'): never
    {
        http_response_code(500);
        \render_view('errores/500', ['message' => $message]);
        exit;
    }

    public static function securityHeaders(): void
    {
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; base-uri 'self'; form-action 'self'");
        if (COOKIE_SECURE) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}
