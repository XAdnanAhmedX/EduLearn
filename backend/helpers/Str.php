<?php
declare(strict_types=1);

final class StrHelper
{
    public static function slugify(string $value): string
    {
        $value = trim(mb_strtolower($value));
        $value = preg_replace('/[^a-z0-9]+/u', '-', $value) ?? '';
        $value = trim($value, '-');

        return $value !== '' ? $value : bin2hex(random_bytes(4));
    }
}
