<?php
declare(strict_types=1);

namespace MiPedido\Models;

use MiPedido\Core\Model;

final class Usuario extends Model
{
    public static function porEmail(string $email): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT u.*, s.nombre AS seccion
               FROM usuarios u
               LEFT JOIN secciones s ON s.id_seccion = u.id_seccion
              WHERE u.email = :email AND u.activo = 1
              LIMIT 1'
        );
        $stmt->execute(['email' => $email]);

        return $stmt->fetch() ?: null;
    }

    public static function porRecuerdo(string $cookie): ?array
    {
        $partes = explode(':', $cookie, 2);
        if (count($partes) !== 2) {
            return null;
        }

        [$selector, $validador] = $partes;

        $stmt = self::db()->prepare(
            'SELECT u.*, s.nombre AS seccion, r.validador_hash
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

        if (!$fila || !hash_equals($fila['validador_hash'], hash('sha256', $validador))) {
            return null;
        }

        return $fila;
    }

    public static function guardarRecuerdo(int $idUsuario, string $selector, string $hash, string $expira): void
    {
        self::db()->prepare('DELETE FROM recordar_sesiones WHERE expira <= NOW()')->execute();

        $stmt = self::db()->prepare(
            'INSERT INTO recordar_sesiones (id_usuario, selector, validador_hash, expira)
             VALUES (:id_usuario, :selector, :hash, :expira)'
        );
        $stmt->execute([
            'id_usuario' => $idUsuario,
            'selector' => $selector,
            'hash' => $hash,
            'expira' => $expira,
        ]);
    }

    public static function borrarRecuerdo(string $cookie): void
    {
        $selector = explode(':', $cookie, 2)[0];

        $stmt = self::db()->prepare('DELETE FROM recordar_sesiones WHERE selector = :selector');
        $stmt->execute(['selector' => $selector]);
    }
}
