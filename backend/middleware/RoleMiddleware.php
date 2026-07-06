<?php
declare(strict_types=1);

final class RoleMiddleware
{
    public static function handle(array|string $roles): array
    {
        return Security::requireRole($roles);
    }
}
