<?php
declare(strict_types=1);

namespace MiPedido\Models;

use MiPedido\Core\Model;

final class Seccion extends Model
{
    public static function todas(): array
    {
        return self::db()->query('SELECT * FROM secciones ORDER BY nombre')->fetchAll();
    }

    public static function porId(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM secciones WHERE id_seccion = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    public static function crear(string $nombre): int
    {
        $stmt = self::db()->prepare('INSERT INTO secciones (nombre) VALUES (:nombre)');
        $stmt->execute(['nombre' => $nombre]);

        return (int) self::db()->lastInsertId();
    }

    public static function categorias(int $idSeccion): array
    {
        $stmt = self::db()->prepare(
            'SELECT c.id_categoria, c.nombre, COUNT(p.id_producto) AS productos
               FROM categorias c
               LEFT JOIN subcategorias s ON s.id_categoria = c.id_categoria
               LEFT JOIN productos p ON p.id_subcategoria = s.id_subcategoria AND p.activo = 1
              WHERE c.id_seccion = :id_seccion
              GROUP BY c.id_categoria, c.nombre
              ORDER BY c.nombre'
        );
        $stmt->execute(['id_seccion' => $idSeccion]);

        return $stmt->fetchAll();
    }

    public static function crearCategoria(int $idSeccion, string $nombre): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO categorias (id_seccion, nombre) VALUES (:id_seccion, :nombre)'
        );
        $stmt->execute(['id_seccion' => $idSeccion, 'nombre' => $nombre]);

        return (int) self::db()->lastInsertId();
    }

    public static function eliminarCategoria(int $idCategoria): void
    {
        $stmt = self::db()->prepare('DELETE FROM categorias WHERE id_categoria = :id');
        $stmt->execute(['id' => $idCategoria]);
    }

    public static function usuariosDeSeccion(int $idSeccion): array
    {
        $stmt = self::db()->prepare(
            'SELECT id_usuario, nombre, email, rol
               FROM usuarios
              WHERE id_seccion = :id_seccion AND activo = 1
              ORDER BY nombre'
        );
        $stmt->execute(['id_seccion' => $idSeccion]);

        return $stmt->fetchAll();
    }

    public static function cashiersSinSeccion(): array
    {
        return self::db()->query(
            "SELECT id_usuario, nombre, email
               FROM usuarios
              WHERE rol = 'cashier' AND id_seccion IS NULL AND activo = 1
              ORDER BY nombre"
        )->fetchAll();
    }

    public static function asignarUsuario(int $idUsuario, ?int $idSeccion): void
    {
        $stmt = self::db()->prepare(
            'UPDATE usuarios SET id_seccion = :id_seccion WHERE id_usuario = :id_usuario'
        );
        $stmt->execute(['id_seccion' => $idSeccion, 'id_usuario' => $idUsuario]);
    }
}
