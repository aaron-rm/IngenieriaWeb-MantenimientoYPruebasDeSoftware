<?php
declare(strict_types=1);

namespace MiPedido\Core;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

/*
 * Conexión única a MySQL. Todos los modelos piden la conexión aquí y usan
 * consultas preparadas para evitar inyección SQL.
 */
final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = trim(DB_HOST);
        $name = trim(DB_NAME);
        $user = trim(DB_USER);
        $port = (int) DB_PORT;

        if ($host === '' || $name === '' || $user === '') {
            throw new RuntimeException(
                'La base de datos no está configurada. Define DB_HOST, DB_NAME y DB_USER '
                . 'en config/database.local.php o en las variables de entorno.'
            );
        }

        if ($port <= 0) {
            throw new RuntimeException('El puerto de MySQL (DB_PORT) no es válido.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $host,
            $port,
            $name,
            DB_CHARSET
        );

        try {
            self::$connection = new PDO($dsn, $user, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
                PDO::ATTR_TIMEOUT            => 5,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException(
                'No se pudo conectar a MySQL. Revisa config/database.local.php '
                . 'o las variables DB_* del servidor.',
                0,
                $e
            );
        }

        return self::$connection;
    }

    public static function isConfigured(): bool
    {
        return trim(DB_HOST) !== '' && trim(DB_NAME) !== '' && trim(DB_USER) !== '';
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $statement = self::connection()->prepare($sql);
        $statement->execute($params);

        return $statement;
    }

    public static function fetch(string $sql, array $params = []): ?array
    {
        $statement = self::query($sql, $params);
        $row = $statement->fetch();
        $statement->closeCursor();

        return $row === false ? null : $row;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function execute(string $sql, array $params = []): int
    {
        return self::query($sql, $params)->rowCount();
    }

    public static function lastInsertId(): int
    {
        return (int) self::connection()->lastInsertId();
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();

        try {
            $result = $callback($pdo);
            $pdo->commit();

            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function reset(): void
    {
        self::$connection = null;
    }
}
