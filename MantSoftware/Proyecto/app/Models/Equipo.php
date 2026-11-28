<?php
declare(strict_types=1);

namespace MiPedido\Models;

use MiPedido\Core\Model;

final class Equipo extends Model
{
    public static function todos(): array
    {
        return self::db()->query('SELECT * FROM equipo ORDER BY id_integrante')->fetchAll();
    }
}
