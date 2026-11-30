<?php
/**
 * recordar.php — Gestion de sesiones persistentes ("Recordarme") con PDO.
 *
 * Guarda en la tabla recordar_sesiones un selector aleatorio y el hash SHA-256
 * del validador, enviando al navegador una cookie de 30 dias (HttpOnly,
 * SameSite=Lax, Secure bajo HTTPS).
 *
 * Roles: No aplica (modulo auxiliar incluido por login.php, auth-check.php y logout.php).
 * Acciones POST/GET: Ninguna directa.
 * Dependencias: includes/config.php e includes/db.php.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/**
 * Guarda en la tabla recordar_sesiones un nuevo registro de sesion persistente
 * y limpia los tokens que ya hayan expirado.
 *
 * @param int    $idUsuario ID del usuario autenticado.
 * @param string $selector  Identificador publico del token (24 caracteres hex).
 * @param string $hash      Hash SHA-256 del validador secreto (64 caracteres hex).
 * @param string $expira    Fecha de expiracion en formato 'Y-m-d H:i:s'.
 * @return void
 */
function guardarRecuerdo(int $idUsuario, string $selector, string $hash, string $expira): void
{
    db()->prepare('DELETE FROM recordar_sesiones WHERE expira <= NOW()')->execute();

    $stmt = db()->prepare(
        'INSERT INTO recordar_sesiones (id_usuario, selector, validador_hash, expira)
         VALUES (:id_usuario, :selector, :hash, :expira)'
    );
    $stmt->execute([
        'id_usuario' => $idUsuario,
        'selector'   => $selector,
        'hash'       => $hash,
        'expira'     => $expira,
    ]);
}

/**
 * Busca y valida un usuario activo a partir del valor de la cookie "recordarme".
 *
 * @param string $cookie Valor de la cookie con formato "selector:validador".
 * @return array<string, mixed>|null Datos del usuario o null si el token no es valido.
 */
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
          WHERE r.selector = :selector
            AND r.expira > NOW()
            AND u.activo = 1
          LIMIT 1'
    );
    $stmt->execute(['selector' => $selector]);
    $fila = $stmt->fetch();

    if (!$fila || !hash_equals((string) $fila['validador_hash'], hash('sha256', $validador))) {
        return null;
    }

    return $fila;
}

/**
 * Elimina de la base de datos la fila correspondiente al selector de la cookie.
 *
 * @param string $cookie Valor de la cookie con formato "selector:validador".
 * @return void
 */
function borrarRecuerdo(string $cookie): void
{
    $selector = explode(':', $cookie, 2)[0] ?? '';
    if ($selector === '') {
        return;
    }

    $stmt = db()->prepare('DELETE FROM recordar_sesiones WHERE selector = :selector');
    $stmt->execute(['selector' => $selector]);
}

/**
 * Borra la cookie "recordarme" en el navegador.
 *
 * @return void
 */
function limpiarCookieRecuerdo(): void
{
    if (!headers_sent()) {
        setcookie(COOKIE_REMEMBER, '', [
            'expires'  => time() - 3600,
            'path'     => COOKIE_PATH,
            'secure'   => COOKIE_SECURE,
            'httponly' => true,
            'samesite' => COOKIE_SAMESITE,
        ]);
    }
    unset($_COOKIE[COOKIE_REMEMBER]);
}

/**
 * Genera un nuevo par selector/validador, lo almacena en recordar_sesiones
 * y emite la cookie de 30 dias HttpOnly, SameSite=Lax y Secure si hay HTTPS.
 *
 * @param int $idUsuario ID del usuario que marco "Recordarme".
 * @return void
 */
function crearRecuerdo(int $idUsuario): void
{
    $selector  = bin2hex(random_bytes(12));
    $validador = bin2hex(random_bytes(32));
    $expiraTs  = time() + (COOKIE_REMEMBER_DAYS * 86400);
    $expira    = date('Y-m-d H:i:s', $expiraTs);

    try {
        guardarRecuerdo($idUsuario, $selector, hash('sha256', $validador), $expira);

        if (!headers_sent()) {
            setcookie(COOKIE_REMEMBER, $selector . ':' . $validador, [
                'expires'  => $expiraTs,
                'path'     => COOKIE_PATH,
                'secure'   => COOKIE_SECURE,
                'httponly' => true,
                'samesite' => COOKIE_SAMESITE,
            ]);
        }
    } catch (Throwable $e) {
        error_log('[MiPedido] No se pudo guardar el recuerdo: ' . $e->getMessage());
    }
}

/**
 * Si no hay sesion activa pero existe una cookie "recordarme", intenta
 * restaurar la sesion del usuario con el mismo formato de $_SESSION que login.php,
 * regenerando el ID de sesion y rotando el token. Si la cookie es invalida, la borra.
 *
 * @return bool true si la sesion fue restaurada, false en caso contrario.
 */
function restaurarSesionDesdeCookie(): bool
{
    if (isset($_SESSION['rol']) || empty($_COOKIE[COOKIE_REMEMBER]) || !is_string($_COOKIE[COOKIE_REMEMBER])) {
        return false;
    }

    $cookieActual = $_COOKIE[COOKIE_REMEMBER];

    try {
        $fila = usuarioPorRecuerdo($cookieActual);
        if ($fila === null) {
            limpiarCookieRecuerdo();
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['idUsuario']        = (int) $fila['id_usuario'];
        $_SESSION['nombre']           = $fila['nombre'];
        $_SESSION['rol']              = $fila['rol'];
        $_SESSION['idSeccion']        = $fila['id_seccion'] !== null ? (int) $fila['id_seccion'] : null;
        $_SESSION['seccionNombre']    = $fila['seccion_nombre'] ?? '';
        $_SESSION['iniciada']         = time();
        $_SESSION['ultima_actividad'] = time();

        // Rotamos el token de recuerdo tras restaurar la sesion
        borrarRecuerdo($cookieActual);
        crearRecuerdo((int) $fila['id_usuario']);

        return true;
    } catch (Throwable $e) {
        error_log('[MiPedido] No se pudo restaurar la sesion desde cookie: ' . $e->getMessage());
        limpiarCookieRecuerdo();
        return false;
    }
}

/**
 * Elimina el registro de recuerdo en la base de datos y borra la cookie del navegador.
 *
 * @return void
 */
function eliminarRecuerdoActual(): void
{
    if (!empty($_COOKIE[COOKIE_REMEMBER]) && is_string($_COOKIE[COOKIE_REMEMBER])) {
        try {
            borrarRecuerdo($_COOKIE[COOKIE_REMEMBER]);
        } catch (Throwable $e) {
            error_log('[MiPedido] No se pudo borrar el recuerdo al cerrar sesion: ' . $e->getMessage());
        }
    }

    limpiarCookieRecuerdo();
}
