<?php
declare(strict_types=1);

namespace MiPedido\Models;

use MiPedido\Core\Model;
use RuntimeException;

final class Producto extends Model
{
    public static function buscar(?int $idSeccion, ?int $idCategoria = null, string $texto = ''): array
    {
        $sql = 'SELECT p.*, s.nombre AS subcategoria, c.nombre AS categoria
                  FROM productos p
                  INNER JOIN subcategorias s ON s.id_subcategoria = p.id_subcategoria
                  INNER JOIN categorias c ON c.id_categoria = s.id_categoria
                 WHERE p.activo = 1';
        $parametros = [];

        if ($idSeccion !== null) {
            $sql .= ' AND c.id_seccion = :id_seccion';
            $parametros['id_seccion'] = $idSeccion;
        }

        if ($idCategoria !== null) {
            $sql .= ' AND c.id_categoria = :id_categoria';
            $parametros['id_categoria'] = $idCategoria;
        }

        if ($texto !== '') {
            $sql .= ' AND p.nombre LIKE :texto';
            $parametros['texto'] = '%' . $texto . '%';
        }

        $sql .= ' ORDER BY p.nombre';

        $stmt = self::db()->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetchAll();
    }

    public static function masVendidos(int $idSeccion): array
    {
        $stmt = self::db()->prepare(
            'SELECT p.*
               FROM productos p
               INNER JOIN subcategorias s ON s.id_subcategoria = p.id_subcategoria
               INNER JOIN categorias c ON c.id_categoria = s.id_categoria
              WHERE p.activo = 1 AND p.mas_vendido = 1 AND c.id_seccion = :id_seccion
              ORDER BY p.nombre'
        );
        $stmt->execute(['id_seccion' => $idSeccion]);

        return $stmt->fetchAll();
    }

    public static function porId(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM productos WHERE id_producto = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    public static function subcategorias(): array
    {
        return self::fetchAll(
            'SELECT s.id_subcategoria, s.nombre, c.nombre AS categoria
               FROM subcategorias s
               INNER JOIN categorias c ON c.id_categoria = s.id_categoria
              ORDER BY c.nombre, s.nombre'
        );
    }

    public static function todosConCategoria(): array
    {
        return self::db()->query(
            'SELECT p.*, s.nombre AS subcategoria, c.nombre AS categoria
               FROM productos p
               INNER JOIN subcategorias s ON s.id_subcategoria = p.id_subcategoria
               INNER JOIN categorias c ON c.id_categoria = s.id_categoria
              WHERE p.activo = 1
              ORDER BY c.nombre, s.nombre, p.nombre'
        )->fetchAll();
    }

    public static function crear(array $datos): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO productos (id_subcategoria, nombre, precio, stock, emoji, mas_vendido)
             VALUES (:id_subcategoria, :nombre, :precio, :stock, :emoji, :mas_vendido)'
        );
        $stmt->execute([
            'id_subcategoria' => $datos['id_subcategoria'],
            'nombre' => $datos['nombre'],
            'precio' => $datos['precio'],
            'stock' => $datos['stock'],
            'emoji' => $datos['emoji'],
            'mas_vendido' => $datos['mas_vendido'],
        ]);

        return (int) self::db()->lastInsertId();
    }

    public static function actualizar(int $id, array $datos): void
    {
        $stmt = self::db()->prepare(
            'UPDATE productos
                SET id_subcategoria = :id_subcategoria,
                    nombre = :nombre,
                    precio = :precio,
                    stock = :stock,
                    emoji = :emoji,
                    mas_vendido = :mas_vendido
              WHERE id_producto = :id'
        );
        $stmt->execute([
            'id' => $id,
            'id_subcategoria' => $datos['id_subcategoria'],
            'nombre' => $datos['nombre'],
            'precio' => $datos['precio'],
            'stock' => $datos['stock'],
            'emoji' => $datos['emoji'],
            'mas_vendido' => $datos['mas_vendido'],
        ]);
    }

    /** Desactiva el plato sin borrarlo, para no romper el historial de pedidos. */
    public static function desactivar(int $id): void
    {
        $stmt = self::db()->prepare('UPDATE productos SET activo = 0 WHERE id_producto = :id');
        $stmt->execute(['id' => $id]);
    }

    public static function descontarStock(int $id, int $cantidad): void
    {
        $stmt = self::db()->prepare(
            'UPDATE productos SET stock = stock - :cantidad
              WHERE id_producto = :id AND stock >= :minimo'
        );
        $stmt->execute(['cantidad' => $cantidad, 'id' => $id, 'minimo' => $cantidad]);

        if ($stmt->rowCount() === 0) {
            throw new RuntimeException('No hay existencias suficientes para uno de los productos.');
        }
    }
}
