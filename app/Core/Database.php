<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

/**
 * Database - one shared PDO connection.
 *
 * Every query in the application must go through prepared statements
 * (PDO::prepare + execute). Emulated prepares are OFF so the driver
 * cannot be tricked into treating data as SQL.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $cfg = Config::get('database');

        try {
            self::$pdo = new PDO(
                sprintf('mysql:host=%s;dbname=%s;charset=%s', $cfg['host'], $cfg['name'], $cfg['charset']),
                $cfg['user'],
                $cfg['pass'],
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            // Log the real reason, show the original friendly message.
            Logger::error('Database connection failed', ['reason' => $e->getMessage()]);
            ErrorHandler::render(
                503,
                'Database unavailable',
                'Database connection failed. Please check config/database.php and make sure MySQL is running.'
            );
            exit;
        }

        return self::$pdo;
    }

    /** Run a SELECT and return all rows. */
    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    /** Run a SELECT and return the first row, or null. */
    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** Run a SELECT and return the first column of the first row. */
    public static function value(string $sql, array $params = []): mixed
    {
        $v = self::run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Run INSERT/UPDATE/DELETE and return the number of affected rows. */
    public static function execute(string $sql, array $params = []): int
    {
        return self::run($sql, $params)->rowCount();
    }

    private static function run(string $sql, array $params): \PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);

        foreach (array_values($params) as $i => $value) {
            // Integers must be bound as ints so LIMIT ? works with native prepares.
            $stmt->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }

        $stmt->execute();
        return $stmt;
    }
}
