<?php
declare(strict_types=1);

namespace MiPedido\Models;

use MiPedido\Core\Model;
use PDOException;

final class Factura extends Model
{
    public static function delDia(?int $idSeccion): array
    {
        $sql = 'SELECT f.*, p.origen, p.id_mesa, p.comensal, s.nombre AS seccion, u.nombre AS cajero
                  FROM facturas f
                  INNER JOIN pedidos p ON p.id_pedido = f.id_pedido
                  INNER JOIN secciones s ON s.id_seccion = p.id_seccion
                  INNER JOIN usuarios u ON u.id_usuario = p.id_usuario
                 WHERE DATE(f.fecha_hora) = CURDATE()';
        $parametros = [];

        if ($idSeccion !== null) {
            $sql .= ' AND p.id_seccion = :id_seccion';
            $parametros['id_seccion'] = $idSeccion;
        }

        $sql .= ' ORDER BY f.fecha_hora DESC';

        $stmt = self::db()->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetchAll();
    }

    public static function porId(int $id): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT f.*, p.origen, p.id_mesa, p.comensal, p.id_seccion,
                    s.nombre AS seccion, u.nombre AS cajero
               FROM facturas f
               INNER JOIN pedidos p ON p.id_pedido = f.id_pedido
               INNER JOIN secciones s ON s.id_seccion = p.id_seccion
               INNER JOIN usuarios u ON u.id_usuario = p.id_usuario
              WHERE f.id_factura = :id'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    public static function resumenDelDia(?int $idSeccion): array
    {
        $sql = "SELECT COUNT(*) AS facturas,
                       COALESCE(SUM(f.total), 0) AS total,
                       COALESCE(SUM(CASE WHEN f.metodo_pago = 'efectivo' THEN f.total END), 0) AS efectivo,
                       COALESCE(SUM(CASE WHEN f.metodo_pago = 'yappy' THEN f.total END), 0) AS yappy,
                       COALESCE(SUM(CASE WHEN f.metodo_pago = 'tarjeta' THEN f.total END), 0) AS tarjeta
                  FROM facturas f
                  INNER JOIN pedidos p ON p.id_pedido = f.id_pedido
                 WHERE DATE(f.fecha_hora) = CURDATE()";
        $parametros = [];

        if ($idSeccion !== null) {
            $sql .= ' AND p.id_seccion = :id_seccion';
            $parametros['id_seccion'] = $idSeccion;
        }

        $stmt = self::db()->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetch() ?: [];
    }

    public static function reportePorSeccion(string $desde, string $hasta): array
    {
        try {
            $stmt = self::db()->prepare('CALL sp_reporte_ventas(:desde, :hasta)');
            $stmt->execute(['desde' => $desde, 'hasta' => $hasta]);
            $filas = $stmt->fetchAll();
            $stmt->closeCursor();

            return $filas;
        } catch (PDOException $e) {
            // 1305: el procedimiento no existe en esta instalación.
            if ((int) ($e->errorInfo[1] ?? 0) !== 1305) {
                throw $e;
            }
        }

        $stmt = self::db()->prepare(
            "SELECT s.nombre AS seccion,
                    COUNT(f.id_factura) AS facturas,
                    COALESCE(SUM(f.total), 0) AS total
               FROM facturas f
               INNER JOIN pedidos p ON p.id_pedido = f.id_pedido
               INNER JOIN secciones s ON s.id_seccion = p.id_seccion
              WHERE DATE(f.fecha_hora) BETWEEN :desde AND :hasta
              GROUP BY s.id_seccion, s.nombre
              ORDER BY total DESC"
        );
        $stmt->execute(['desde' => $desde, 'hasta' => $hasta]);

        return $stmt->fetchAll();
    }
}
