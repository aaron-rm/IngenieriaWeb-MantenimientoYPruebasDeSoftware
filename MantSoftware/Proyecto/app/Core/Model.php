<?php
declare(strict_types=1);

namespace MiPedido\Core;

use PDO;

/*
 * Base común de los modelos. Cada modelo concreto define su tabla y sus
 * consultas; aquí solo se concentra el acceso a la conexión.
 */
abstract class Model
{
    protected static string $table = '';

    protected static function db(): PDO
    {
        return Database::connection();
    }

    protected static function fetchAll(string $sql, array $params = []): array
    {
        return Database::fetchAll($sql, $params);
    }

    protected static function fetchOne(string $sql, array $params = []): ?array
    {
        return Database::fetch($sql, $params);
    }

    protected static function execute(string $sql, array $params = []): int
    {
        return Database::execute($sql, $params);
    }

    protected static function insert(string $sql, array $params = []): int
    {
        Database::execute($sql, $params);

        return Database::lastInsertId();
    }

    protected static function transaction(callable $callback): mixed
    {
        return Database::transaction($callback);
    }
}
