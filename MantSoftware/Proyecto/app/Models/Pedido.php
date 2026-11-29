<?php
declare(strict_types=1);

namespace MiPedido\Models;

use MiPedido\Core\Model;
use PDOException;
use RuntimeException;
use Throwable;

final class Pedido extends Model
{
    public static function crear(
        int $idUsuario,
        int $idSeccion,
        string $origen,
        ?int $idMesa,
        ?string $comensal,
        string $nota,
        array $items
    ): int {
        $db = self::db();
        $db->beginTransaction();

        try {
            $total = 0;
            $detalle = [];

            foreach ($items as $idProducto => $cantidad) {
                $cantidad = (int) $cantidad;
                if ($cantidad <= 0) {
                    continue;
                }

                $producto = Producto::porId((int) $idProducto);

                if (!$producto || !$producto['activo']) {
                    throw new RuntimeException('Uno de los productos ya no está disponible.');
                }

                if ((int) $producto['stock'] < $cantidad) {
                    throw new RuntimeException('No hay existencias suficientes de ' . $producto['nombre'] . '.');
                }

                $total += (float) $producto['precio'] * $cantidad;
                $detalle[] = [
                    'id_producto' => (int) $producto['id_producto'],
                    'cantidad' => $cantidad,
                    'precio' => (float) $producto['precio'],
                ];
            }

            if (!$detalle) {
                throw new RuntimeException('El pedido no tiene productos.');
            }

            $stmt = $db->prepare(
                'INSERT INTO pedidos (origen, id_mesa, comensal, id_usuario, id_seccion, nota, total)
                 VALUES (:origen, :id_mesa, :comensal, :id_usuario, :id_seccion, :nota, :total)'
            );
            $stmt->execute([
                'origen' => $origen,
                'id_mesa' => $idMesa,
                'comensal' => $comensal,
                'id_usuario' => $idUsuario,
                'id_seccion' => $idSeccion,
                'nota' => $nota !== '' ? $nota : null,
                'total' => $total,
            ]);

            $idPedido = (int) $db->lastInsertId();
            $stmtDetalle = $db->prepare(
                'INSERT INTO pedido_detalle (id_pedido, id_producto, cantidad, precio)
                 VALUES (:id_pedido, :id_producto, :cantidad, :precio)'
            );

            foreach ($detalle as $linea) {
                $stmtDetalle->execute([
                    'id_pedido' => $idPedido,
                    'id_producto' => $linea['id_producto'],
                    'cantidad' => $linea['cantidad'],
                    'precio' => $linea['precio'],
                ]);
                Producto::descontarStock($linea['id_producto'], $linea['cantidad']);
            }

            if ($idMesa !== null) {
                Mesa::ocupar($idMesa);
            }

            $db->commit();

            return $idPedido;
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public static function porId(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM pedidos WHERE id_pedido = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    public static function porCobrar(int $idSeccion): array
    {
        $stmt = self::db()->prepare(
            "SELECT p.*, m.numero AS mesa
               FROM pedidos p
               LEFT JOIN mesas m ON m.id_mesa = p.id_mesa
              WHERE p.id_seccion = :id_seccion
                AND p.cobrado = 0
                AND p.estado IN ('listo', 'entregado')
              ORDER BY p.fecha_hora"
        );
        $stmt->execute(['id_seccion' => $idSeccion]);

        return $stmt->fetchAll();
    }

    public static function pendientes(): array
    {
        return self::db()->query(
            "SELECT p.*, m.numero AS mesa
               FROM pedidos p
               LEFT JOIN mesas m ON m.id_mesa = p.id_mesa
              WHERE p.estado IN ('pendiente', 'en_preparacion')
              ORDER BY p.fecha_hora"
        )->fetchAll();
    }

    public static function detalle(int $idPedido): array
    {
        $stmt = self::db()->prepare(
            'SELECT d.*, p.nombre
               FROM pedido_detalle d
               INNER JOIN productos p ON p.id_producto = d.id_producto
              WHERE d.id_pedido = :id_pedido
              ORDER BY d.id_detalle'
        );
        $stmt->execute(['id_pedido' => $idPedido]);

        return $stmt->fetchAll();
    }

    public static function cambiarEstado(int $idPedido, string $estado): void
    {
        $estados = ['pendiente', 'en_preparacion', 'listo', 'entregado', 'cancelado'];

        if (!in_array($estado, $estados, true)) {
            throw new RuntimeException('Estado de pedido no válido.');
        }

        $stmt = self::db()->prepare('UPDATE pedidos SET estado = :estado WHERE id_pedido = :id');
        $stmt->execute(['estado' => $estado, 'id' => $idPedido]);
    }

    public static function marcarPreparado(int $idDetalle, bool $preparado): void
    {
        $stmt = self::db()->prepare(
            'UPDATE pedido_detalle SET preparado = :preparado WHERE id_detalle = :id'
        );
        $stmt->execute(['preparado' => $preparado ? 1 : 0, 'id' => $idDetalle]);
    }

    /** Cobra con el procedimiento almacenado; si no está instalado, usa una transacción. */
    public static function cobrar(int $idPedido, string $metodo): int
    {
        $db = self::db();

        try {
            $stmt = $db->prepare('CALL sp_cobrar_pedido(:id, :metodo, @factura)');
            $stmt->execute(['id' => $idPedido, 'metodo' => $metodo]);
            $stmt->closeCursor();
            $idFactura = (int) $db->query('SELECT @factura')->fetchColumn();

            if ($idFactura > 0) {
                return $idFactura;
            }
        } catch (PDOException $e) {
            $codigo = (int) ($e->errorInfo[1] ?? 0);

            // 1305: el procedimiento no existe en esta instalación.
            if ($codigo === 1305) {
                return self::cobrarConTransaccion($idPedido, $metodo);
            }

            // 1644: SIGNAL lanzado por el procedimiento (pedido ya cobrado, etc.).
            if ($codigo === 1644) {
                throw new RuntimeException($e->errorInfo[2] ?? 'No se pudo cobrar el pedido.');
            }

            throw $e;
        }

        return self::cobrarConTransaccion($idPedido, $metodo);
    }

    private static function cobrarConTransaccion(int $idPedido, string $metodo): int
    {
        $db = self::db();
        $db->beginTransaction();

        try {
            $stmt = $db->prepare(
                'SELECT total FROM pedidos WHERE id_pedido = :id AND cobrado = 0 FOR UPDATE'
            );
            $stmt->execute(['id' => $idPedido]);
            $total = $stmt->fetchColumn();

            if ($total === false) {
                throw new RuntimeException('El pedido no existe o ya fue cobrado.');
            }

            $stmt = $db->prepare(
                "UPDATE pedidos SET cobrado = 1, metodo_pago = :metodo, estado = 'entregado'
                  WHERE id_pedido = :id"
            );
            $stmt->execute(['metodo' => $metodo, 'id' => $idPedido]);

            $stmt = $db->prepare(
                'INSERT INTO facturas (id_pedido, metodo_pago, total) VALUES (:id, :metodo, :total)'
            );
            $stmt->execute(['id' => $idPedido, 'metodo' => $metodo, 'total' => $total]);

            $idFactura = (int) $db->lastInsertId();
            $db->commit();

            return $idFactura;
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
