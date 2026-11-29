<?php
declare(strict_types=1);

namespace MiPedido\Core;

use MiPedido\Models\Usuario;

/*
 * Autenticación por sesión y cookie "recordarme".
 * La sesión guarda los datos mínimos del usuario; la cookie solo guarda un
 * token aleatorio cuyo hash vive en la tabla recordar_sesiones.
 */
final class Auth
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name(SESSION_NAME);
        ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME);
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => COOKIE_PATH,
            'secure' => COOKIE_SECURE,
            'httponly' => true,
            'samesite' => COOKIE_SAMESITE,
        ]);
        session_start();

        $_SESSION['iniciada'] ??= time();

        self::expireSession();

        if (!self::check()) {
            try {
                self::loginDesdeCookie();
            } catch (\Throwable $e) {
                // Si la base de datos no responde, se ignora el "recordarme"
                // para que las páginas públicas sigan funcionando.
                error_log('[MiPedido] No se pudo restaurar la sesión: ' . $e->getMessage());
                self::clearRememberCookie();
            }
        }
    }

    public static function user(): ?array
    {
        return $_SESSION['usuario'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['usuario']['id_usuario'])
            ? (int) $_SESSION['usuario']['id_usuario']
            : null;
    }

    public static function name(): ?string
    {
        return $_SESSION['usuario']['nombre'] ?? null;
    }

    public static function rol(): ?string
    {
        return $_SESSION['usuario']['rol'] ?? null;
    }

    public static function sectionId(): ?int
    {
        return isset($_SESSION['usuario']['id_seccion'])
            ? (int) $_SESSION['usuario']['id_seccion']
            : null;
    }

    public static function sectionName(): ?string
    {
        return $_SESSION['usuario']['seccion'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function guest(): bool
    {
        return !self::check();
    }

    public static function attempt(string $email, string $password, bool $recordar = false): bool
    {
        $usuario = Usuario::porEmail($email);

        if ($usuario === null || !password_verify($password, $usuario['password_hash'])) {
            return false;
        }

        self::login($usuario);

        if ($recordar) {
            self::remember((int) $usuario['id_usuario']);
        }

        return true;
    }

    public static function login(array $usuario): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            self::startSession();
        }

        session_regenerate_id(true);

        $_SESSION['usuario'] = [
            'id_usuario' => (int) $usuario['id_usuario'],
            'nombre' => $usuario['nombre'],
            'rol' => $usuario['rol'],
            'id_seccion' => $usuario['id_seccion'] !== null ? (int) $usuario['id_seccion'] : null,
            'seccion' => $usuario['seccion'] ?? null,
        ];
        $_SESSION['iniciada'] = time();
    }

    public static function logout(): void
    {
        if (isset($_COOKIE[COOKIE_REMEMBER])) {
            try {
                Usuario::borrarRecuerdo($_COOKIE[COOKIE_REMEMBER]);
            } catch (\Throwable $e) {
                error_log('[MiPedido] No se pudo borrar el recuerdo: ' . $e->getMessage());
            }

            self::clearRememberCookie();
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    public static function loginDesdeCookie(): bool
    {
        if (self::check() || empty($_COOKIE[COOKIE_REMEMBER])) {
            return false;
        }

        $usuario = Usuario::porRecuerdo($_COOKIE[COOKIE_REMEMBER]);

        if ($usuario === null) {
            self::clearRememberCookie();
            return false;
        }

        self::login($usuario);
        Usuario::borrarRecuerdo($_COOKIE[COOKIE_REMEMBER]);
        self::remember((int) $usuario['id_usuario']);

        return true;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('error', 'Inicia sesión para continuar.');
            Response::redirect('login.php');
        }
    }

    public static function requireGuest(): void
    {
        if (self::check()) {
            Response::redirect(self::roleHome());
        }
    }

    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();

        if (!self::can($roles)) {
            flash('error', 'No tienes permisos para entrar a esa sección.');
            Response::redirect(self::roleHome());
        }
    }

    public static function can(array $roles): bool
    {
        return in_array(self::rol(), $roles, true);
    }

    public static function roleHome(?string $rol = null): string
    {
        $rol ??= self::rol();

        return match ($rol) {
            'comandas' => 'comandas.php',
            'gerente', 'supervisor', 'cashier' => 'pedidos.php',
            default => 'home.php',
        };
    }

    public static function roleLabel(?string $rol = null): string
    {
        $rol ??= self::rol();

        return RESTAURANT['roles'][$rol] ?? (string) $rol;
    }

    private static function expireSession(): void
    {
        if (time() - (int) ($_SESSION['iniciada'] ?? time()) <= SESSION_LIFETIME) {
            return;
        }

        self::logout();
    }

    private static function remember(int $idUsuario): void
    {
        $selector  = bin2hex(random_bytes(12));
        $validador = bin2hex(random_bytes(32));
        $expira    = date('Y-m-d H:i:s', time() + COOKIE_REMEMBER_DAYS * 86400);

        Usuario::guardarRecuerdo($idUsuario, $selector, hash('sha256', $validador), $expira);

        setcookie(COOKIE_REMEMBER, $selector . ':' . $validador, [
            'expires' => time() + COOKIE_REMEMBER_DAYS * 86400,
            'path' => COOKIE_PATH,
            'secure' => COOKIE_SECURE,
            'httponly' => true,
            'samesite' => COOKIE_SAMESITE,
        ]);
    }

    private static function clearRememberCookie(): void
    {
        setcookie(COOKIE_REMEMBER, '', [
            'expires' => time() - 3600,
            'path' => COOKIE_PATH,
            'secure' => COOKIE_SECURE,
            'httponly' => true,
            'samesite' => COOKIE_SAMESITE,
        ]);
    }
}
