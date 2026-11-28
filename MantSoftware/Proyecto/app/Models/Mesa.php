<?php
declare(strict_types=1);

namespace MiPedido\Models;

use MiPedido\Core\Model;

final class Mesa extends Model
{
    public static function todas(): array
    {
        return self::db()->query('SELECT * FROM mesas ORDER BY numero')->fetchAll();
    }

    public static function ocupar(int $id): void
    {
        $stmt = self::db()->prepare("UPDATE mesas SET estado = 'ocupada' WHERE id_mesa = :id");
        $stmt->execute(['id' => $id]);
    }

    public static function liberarSiVacia(int $id): void
    {
        $stmt = self::db()->prepare(
            "UPDATE mesas
                SET estado = 'libre'
              WHERE id_mesa = :id_mesa
                AND NOT EXISTS (
                    SELECT 1 FROM pedidos
                     WHERE pedidos.id_mesa = :id_pedido AND pedidos.cobrado = 0
                )"
        );
        $stmt->execute(['id_mesa' => $id, 'id_pedido' => $id]);
    }
}
