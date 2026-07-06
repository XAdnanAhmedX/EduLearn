<?php
declare(strict_types=1);

final class Role extends Model
{
    protected static string $table = 'roles';

    public static function findByCode(string $code): ?array
    {
        return self::firstWhere('code = :code', ['code' => $code]);
    }

    public static function allRoles(): array
    {
        return self::fetchAll('SELECT * FROM roles ORDER BY id ASC');
    }
}
