<?php
declare(strict_types=1);

final class Category extends Model
{
    protected static string $table = 'categories';

    public static function allActive(): array
    {
        return self::fetchAll('SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC');
    }

    public static function allWithCourseCounts(): array
    {
        return self::fetchAll(
            'SELECT c.*, COUNT(co.id) AS course_count
             FROM categories c
             LEFT JOIN courses co ON co.category_id = c.id
             GROUP BY c.id
             ORDER BY c.sort_order ASC, c.name ASC'
        );
    }

    public static function findBySlug(string $slug): ?array
    {
        return self::firstWhere('slug = :slug', ['slug' => $slug]);
    }

    public static function createCategory(array $data): int
    {
        return self::create([
            'name' => trim((string) $data['name']),
            'slug' => trim((string) $data['slug']),
            'description' => $data['description'] ?? null,
            'is_active' => (int) ($data['is_active'] ?? 1),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    public static function updateCategory(int $id, array $data): bool
    {
        return self::updateById($id, [
            'name' => trim((string) $data['name']),
            'slug' => trim((string) $data['slug']),
            'description' => $data['description'] ?? null,
            'is_active' => (int) ($data['is_active'] ?? 1),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }
}
