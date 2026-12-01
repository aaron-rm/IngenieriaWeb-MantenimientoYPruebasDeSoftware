<?php
/**
 * Usuario.php — Modelo (capa de datos, PDO). Tabla usuarios: login y asignacion de usuarios (cashiers) a secciones.
 * Funciones planas; cargado por includes/datos.php.
 */

/**
 * Autentica un usuario activo por correo y contrasena.
 *
 * @param string $email Correo electronico del usuario.
 * @param string $password Contrasena en texto plano.
 * @return array<string, mixed>|null Datos del usuario (sin hash) o null si falla.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function autenticarUsuario(string $email, string $password): ?array
{
    $email = trim($email);
    if ($email === '') {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT u.id_usuario, u.nombre, u.cedula, u.carrera, u.email,
                u.password_hash, u.rol, u.id_seccion, u.activo,
                s.nombre AS seccion_nombre
           FROM usuarios u
           LEFT JOIN secciones s ON s.id_seccion = u.id_seccion
          WHERE u.email = ? AND u.activo = 1
          LIMIT 1'
    );
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($password, $row['password_hash'])) {
        return null;
    }

    // Evitamos exponer el hash fuera de la capa de autenticacion
    unset($row['password_hash']);
    return $row;
}

/**
 * Lista los usuarios activos asignados a una seccion.
 *
 * @param int $idSeccion ID de la seccion.
 * @return array<int, array<string, mixed>> Usuarios activos de la seccion.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function usuariosDeSeccion(int $idSeccion): array
{
    $stmt = db()->prepare(
        'SELECT id_usuario, nombre, cedula, carrera, email, rol, id_seccion, activo
           FROM usuarios
          WHERE activo = 1 AND id_seccion = ?
          ORDER BY id_usuario ASC'
    );
    $stmt->execute([$idSeccion]);
    return $stmt->fetchAll();
}

/**
 * Lista los cajeros (cashier) activos que no pertenecen a la seccion dada.
 *
 * @param int $idSeccion ID de la seccion a excluir.
 * @return array<int, array<string, mixed>> Cashiers disponibles para asignar.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function cashiersFueraDeSeccion(int $idSeccion): array
{
    $stmt = db()->prepare(
        "SELECT id_usuario, nombre, cedula, carrera, email, rol, id_seccion, activo
           FROM usuarios
          WHERE activo = 1
            AND rol = 'cashier'
            AND (id_seccion IS NULL OR id_seccion <> ?)
          ORDER BY id_usuario ASC"
    );
    $stmt->execute([$idSeccion]);
    return $stmt->fetchAll();
}

/**
 * Asigna o desvincula (si $idSeccion es null) la seccion de un usuario cashier.
 *
 * @param int $idUsuario ID del usuario a actualizar.
 * @param int|null $idSeccion ID de la seccion destino, o null para desvincular.
 * @return void
 * @throws RuntimeException Si $idSeccion no corresponde a una seccion existente.
 * @throws PDOException Si falla la actualizacion en MySQL.
 */
function asignarSeccion(int $idUsuario, ?int $idSeccion): void
{
    if ($idSeccion !== null && !_existeRegistro('secciones', 'id_seccion', $idSeccion)) {
        throw new RuntimeException('Seccion no valida.');
    }

    // Restringido a rol cashier para no reasignar administradores ni cocineros
    $stmt = db()->prepare("UPDATE usuarios SET id_seccion = ? WHERE id_usuario = ? AND rol = 'cashier'");
    $stmt->execute([$idSeccion, $idUsuario]);
}
