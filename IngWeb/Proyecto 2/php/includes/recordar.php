<?php
/**
 * recordar.php — Sesiones persistentes ("Recordarme") con token selector:validador en MySQL.
 * Roles: todos (incluido por login.php, auth-check.php, api.php y logout.php).
 * Acciones: emite, rota, restaura y elimina la cookie mipedido_recordar (30 días).
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// Centraliza el envío/borrado de la cookie persistente con las mismas opciones de seguridad
function _emitirCookieRecuerdo(string $valor, int $expira): void
{
    if (!headers_sent()) {
        setcookie(COOKIE_REMEMBER, $valor, [
            'expires'  => $expira,
            'path'     => COOKIE_PATH,
            'secure'   => COOKIE_SECURE,
            'httponly' => true,
            'samesite' => COOKIE_SAMESITE,
        ]);
    }
}

// Regenera el ID de sesión y carga los datos del usuario tanto en login directo como por cookie
function iniciarSesionUsuario(array $u): void
{
    session_regenerate_id(true);
    $ahora                        = time();
    $_SESSION['idUsuario']        = (int) $u['id_usuario'];
    $_SESSION['nombre']           = $u['nombre'];
    $_SESSION['rol']              = $u['rol'];
    $_SESSION['idSeccion']        = $u['id_seccion'] !== null ? (int) $u['id_seccion'] : null;
    $_SESSION['seccionNombre']    = $u['seccion_nombre'] ?? '';
    $_SESSION['iniciada']         = $ahora;
    $_SESSION['ultima_actividad'] = $ahora;
}

// Purga tokens caducados y almacena el hash SHA-256 del nuevo validador
function guardarRecuerdo(int $idUsuario, string $selector, string $hash, string $expira): void
{
    db()->prepare('DELETE FROM recordar_sesiones WHERE expira <= NOW()')->execute();
    $stmt = db()->prepare(
        'INSERT INTO recordar_sesiones (id_usuario, selector, validador_hash, expira)
         VALUES (:id_usuario, :selector, :hash, :expira)'
    );
    $stmt->execute(['id_usuario' => $idUsuario, 'selector' => $selector, 'hash' => $hash, 'expira' => $expira]);
}

// Busca por selector público y compara el hash del validador en tiempo constante
function usuarioPorRecuerdo(string $cookie): ?array
{
    $partes = explode(':', $cookie, 2);
    if (count($partes) !== 2 || $partes[0] === '' || $partes[1] === '') {
        return null;
    }
    [$selector, $validador] = $partes;

    $stmt = db()->prepare(
        'SELECT u.id_usuario, u.nombre, u.rol, u.id_seccion,
                s.nombre AS seccion_nombre, r.validador_hash
           FROM recordar_sesiones r
           INNER JOIN usuarios u ON u.id_usuario = r.id_usuario
           LEFT JOIN secciones s ON s.id_seccion = u.id_seccion
          WHERE r.selector = :selector AND r.expira > NOW() AND u.activo = 1
          LIMIT 1'
    );
    $stmt->execute(['selector' => $selector]);
    $fila = $stmt->fetch();

    if (!$fila || !hash_equals((string) $fila['validador_hash'], hash('sha256', $validador))) {
        return null;
    }
    return $fila;
}

function borrarRecuerdo(string $cookie): void
{
    $selector = explode(':', $cookie, 2)[0] ?? '';
    if ($selector !== '') {
        db()->prepare('DELETE FROM recordar_sesiones WHERE selector = :selector')->execute(['selector' => $selector]);
    }
}

function limpiarCookieRecuerdo(): void
{
    _emitirCookieRecuerdo('', time() - 3600);
    unset($_COOKIE[COOKIE_REMEMBER]);
}

// Guarda solo el hash del validador en BD para que una filtración SQL no permita falsificar la cookie
function crearRecuerdo(int $idUsuario): void
{
    $selector  = bin2hex(random_bytes(12));
    $validador = bin2hex(random_bytes(32));
    $expiraTs  = time() + (COOKIE_REMEMBER_DAYS * 86400);

    try {
        guardarRecuerdo($idUsuario, $selector, hash('sha256', $validador), date('Y-m-d H:i:s', $expiraTs));
        _emitirCookieRecuerdo($selector . ':' . $validador, $expiraTs);
    } catch (Throwable $e) {
        error_log('[MiPedido] No se pudo guardar el recuerdo: ' . $e->getMessage());
    }
}

// Restaura la sesión si la cookie es válida y rota el token para invalidar el validador ya usado
function restaurarSesionDesdeCookie(): bool
{
    $cookie = $_COOKIE[COOKIE_REMEMBER] ?? null;
    if (isset($_SESSION['rol']) || !is_string($cookie) || $cookie === '') {
        return false;
    }

    try {
        $fila = usuarioPorRecuerdo($cookie);
        if ($fila === null) {
            limpiarCookieRecuerdo();
            return false;
        }

        iniciarSesionUsuario($fila);
        borrarRecuerdo($cookie);
        crearRecuerdo((int) $fila['id_usuario']);
        return true;
    } catch (Throwable $e) {
        error_log('[MiPedido] No se pudo restaurar la sesion desde cookie: ' . $e->getMessage());
        limpiarCookieRecuerdo();
        return false;
    }
}

function eliminarRecuerdoActual(): void
{
    $cookie = $_COOKIE[COOKIE_REMEMBER] ?? null;
    if (is_string($cookie) && $cookie !== '') {
        try {
            borrarRecuerdo($cookie);
        } catch (Throwable $e) {
            error_log('[MiPedido] No se pudo borrar el recuerdo al cerrar sesion: ' . $e->getMessage());
        }
    }
    limpiarCookieRecuerdo();
}
