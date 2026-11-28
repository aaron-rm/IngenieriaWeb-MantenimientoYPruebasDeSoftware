<?php
declare(strict_types=1);

use MiPedido\Core\Auth;
use MiPedido\Core\Csrf;
use MiPedido\Core\Response;
use MiPedido\Core\View;

/** Escapa texto para mostrarlo en HTML. */
function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL absoluta dentro de la aplicación. */
function url(string $ruta = ''): string
{
    return APP_URL . '/' . ltrim($ruta, '/');
}

/** URL de una imagen. */
function img(string $ruta): string
{
    return IMG_URL . '/' . ltrim($ruta, '/');
}

/** Redirige y termina la petición. */
function redirect_to(string $ruta): never
{
    Response::redirect($ruta);
}

/** Devuelve una respuesta JSON y termina. */
function json_response(array $datos, int $estado = 200): never
{
    Response::json($datos, $estado);
}

/** Renderiza una vista con el layout común. */
function render_view(string $vista, array $datos = []): void
{
    View::render($vista, $datos);
}

/** Valor enviado por POST. */
function input(string $clave, mixed $defecto = ''): mixed
{
    return $_POST[$clave] ?? $defecto;
}

/** Valor enviado por GET. */
function query(string $clave, mixed $defecto = ''): mixed
{
    return $_GET[$clave] ?? $defecto;
}

/** Indica si la petición actual es POST. */
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Lee o guarda un mensaje flash.
 * Sin segundo argumento lee y borra; con segundo argumento guarda.
 */
function flash(string $clave, ?string $mensaje = null): ?string
{
    if ($mensaje !== null) {
        $_SESSION['flash'][$clave] = $mensaje;
        return null;
    }

    $valor = $_SESSION['flash'][$clave] ?? null;
    unset($_SESSION['flash'][$clave]);

    return $valor;
}

/** Errores de validación guardados para la siguiente vista. */
function errors(): array
{
    return $_SESSION['errors'] ?? [];
}

/** Borra los errores después de mostrarlos. */
function take_errors(): void
{
    unset($_SESSION['errors']);
}

/** Valor anterior de un formulario. */
function old(string $clave, mixed $defecto = ''): mixed
{
    return $_SESSION['old'][$clave] ?? $defecto;
}

/** Borra los valores anteriores después de mostrarlos. */
function take_old(): void
{
    unset($_SESSION['old']);
}

/** Token CSRF actual. */
function csrf_token(): string
{
    return Csrf::token();
}

/** Campo oculto con el token CSRF. */
function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

/** Valida el token CSRF del formulario. */
function verify_csrf(): void
{
    Csrf::verify();
}

/** Etiqueta legible de un rol. */
function role_label(?string $rol = null): string
{
    return Auth::roleLabel($rol);
}

/** Página de inicio según el rol. */
function role_home(?string $rol = null): string
{
    return Auth::roleHome($rol);
}

/** Monto con el símbolo de la moneda. */
function format_money(float|int|string $monto): string
{
    return CURRENCY . number_format((float) $monto, 2);
}

/** Fecha legible. */
function format_date(?string $fecha, string $formato = 'd/m/Y H:i'): string
{
    return $fecha ? date($formato, strtotime($fecha)) : '';
}

/** Etiqueta legible de un método de pago. */
function payment_label(string $metodo): string
{
    return RESTAURANT['payment_methods'][$metodo] ?? $metodo;
}

/** Vuelca valores y detiene la ejecución (solo para depuración local). */
function dd(mixed ...$valores): never
{
    echo '<pre>';
    foreach ($valores as $valor) {
        var_dump($valor);
    }
    echo '</pre>';
    exit;
}
