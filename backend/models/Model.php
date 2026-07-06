<?php
declare(strict_types=1);

abstract class Model
{
    protected static string $table = '';
    protected static string $primaryKey = 'id';

    protected static function db(): PDO
    {
        return Database::connection();
    }

    public static function find(int $id): ?array
    {
        $sql = 'SELECT * FROM ' . static::$table . ' WHERE ' . static::$primaryKey . ' = :id LIMIT 1';
        $stmt = self::db()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function all(string $orderBy = 'id DESC'): array
    {
        $sql = 'SELECT * FROM ' . static::$table . ' ORDER BY ' . $orderBy;
        return self::db()->query($sql)->fetchAll();
    }

    public static function where(string $condition, array $params = [], string $orderBy = 'id DESC', ?int $limit = null): array
    {
        $sql = 'SELECT * FROM ' . static::$table . ' WHERE ' . $condition . ' ORDER BY ' . $orderBy;
        if ($limit !== null) {
            $sql .= ' LIMIT ' . (int) $limit;
        }
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function firstWhere(string $condition, array $params = []): ?array
    {
        $sql = 'SELECT * FROM ' . static::$table . ' WHERE ' . $condition . ' LIMIT 1';
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_map(static fn(string $column): string => ':' . $column, $columns);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            static::$table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $stmt = self::db()->prepare($sql);
        $stmt->execute($data);

        return (int) self::db()->lastInsertId();
    }

    public static function updateById(int $id, array $data): bool
    {
        $assignments = [];
        foreach ($data as $column => $value) {
            $assignments[] = $column . ' = :' . $column;
        }

        $data['id'] = $id;
        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s = :id',
            static::$table,
            implode(', ', $assignments),
            static::$primaryKey
        );

        $stmt = self::db()->prepare($sql);
        return $stmt->execute($data);
    }

    public static function deleteById(int $id): bool
    {
        $sql = sprintf('DELETE FROM %s WHERE %s = :id', static::$table, static::$primaryKey);
        $stmt = self::db()->prepare($sql);

        return $stmt->execute(['id' => $id]);
    }

    protected static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    protected static function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    protected static function run(string $sql, array $params = []): bool
    {
        $stmt = self::db()->prepare($sql);
        return $stmt->execute($params);
    }
}
