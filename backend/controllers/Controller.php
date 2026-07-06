<?php
declare(strict_types=1);

abstract class Controller
{
    protected static function input(): array
    {
        return Response::input();
    }

    protected static function currentUser(): ?array
    {
        return Security::currentUser();
    }

    protected static function requireLogin(): array
    {
        return Security::requireLogin();
    }

    protected static function requireRole(array|string $roles): array
    {
        return Security::requireRole($roles);
    }

    protected static function requireCsrf(): void
    {
        Security::requireCsrf();
    }
}
