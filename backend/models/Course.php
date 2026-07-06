<?php
declare(strict_types=1);

final class Course extends Model
{
    protected static string $table = 'courses';

    public static function catalog(?string $search = null, ?int $categoryId = null): array
    {
        $sql = 'SELECT c.*, cat.name AS category_name, u.full_name AS instructor_name
                FROM courses c
                INNER JOIN categories cat ON cat.id = c.category_id
                LEFT JOIN users u ON u.id = c.instructor_id
                WHERE c.is_published = 1 AND c.status = "published"';
        $params = [];

        if ($search !== null && $search !== '') {
            $sql .= ' AND (c.title LIKE :search OR c.short_description LIKE :search OR cat.name LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        if ($categoryId !== null) {
            $sql .= ' AND c.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        $sql .= ' ORDER BY c.created_at DESC';

        return self::fetchAll($sql, $params);
    }

    public static function findDetailed(int $courseId): ?array
    {
        return self::fetchOne(
            'SELECT c.*, cat.name AS category_name, cat.slug AS category_slug, u.full_name AS instructor_name, u.email AS instructor_email
             FROM courses c
             INNER JOIN categories cat ON cat.id = c.category_id
             LEFT JOIN users u ON u.id = c.instructor_id
             WHERE c.id = :id
             LIMIT 1',
            ['id' => $courseId]
        );
    }

    public static function teacherCourses(int $teacherId): array
    {
        return self::fetchAll(
            'SELECT c.*, cat.name AS category_name,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS enrollment_count,
                    (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lesson_count
             FROM courses c
             INNER JOIN categories cat ON cat.id = c.category_id
             WHERE c.instructor_id = :teacher_id
             ORDER BY c.updated_at DESC',
            ['teacher_id' => $teacherId]
        );
    }

    public static function adminCourses(): array
    {
        return self::fetchAll(
            'SELECT c.*, cat.name AS category_name, u.full_name AS instructor_name
             FROM courses c
             INNER JOIN categories cat ON cat.id = c.category_id
             LEFT JOIN users u ON u.id = c.instructor_id
             ORDER BY c.updated_at DESC'
        );
    }

    public static function createCourse(array $data): int
    {
        return self::create([
            'category_id' => (int) $data['category_id'],
            'created_by_user_id' => isset($data['created_by_user_id']) ? (int) $data['created_by_user_id'] : null,
            'instructor_id' => isset($data['instructor_id']) ? (int) $data['instructor_id'] : null,
            'title' => trim((string) $data['title']),
            'slug' => trim((string) $data['slug']),
            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,
            'thumbnail_path' => $data['thumbnail_path'] ?? null,
            'level' => $data['level'] ?? 'beginner',
            'price' => (float) ($data['price'] ?? 0),
            'duration_minutes' => (int) ($data['duration_minutes'] ?? 0),
            'is_published' => (int) ($data['is_published'] ?? 0),
            'status' => $data['status'] ?? 'draft',
            'approved_by_admin_id' => $data['approved_by_admin_id'] ?? null,
            'published_at' => $data['is_published'] ?? 0 ? date('Y-m-d H:i:s') : null,
        ]);
    }

    public static function updateCourse(int $id, array $data): bool
    {
        $payload = [
            'category_id' => (int) $data['category_id'],
            'instructor_id' => isset($data['instructor_id']) ? (int) $data['instructor_id'] : null,
            'title' => trim((string) $data['title']),
            'slug' => trim((string) $data['slug']),
            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,
            'thumbnail_path' => $data['thumbnail_path'] ?? null,
            'level' => $data['level'] ?? 'beginner',
            'price' => (float) ($data['price'] ?? 0),
            'duration_minutes' => (int) ($data['duration_minutes'] ?? 0),
            'is_published' => (int) ($data['is_published'] ?? 0),
            'status' => $data['status'] ?? 'draft',
            'approved_by_admin_id' => $data['approved_by_admin_id'] ?? null,
            'published_at' => !empty($data['published_at']) ? $data['published_at'] : null,
        ];

        return self::updateById($id, $payload);
    }

    public static function publish(int $id, bool $published = true, ?int $adminId = null): bool
    {
        return self::run(
            'UPDATE courses SET is_published = :published, status = :status, approved_by_admin_id = :admin_id, published_at = :published_at WHERE id = :id',
            [
                'published' => $published ? 1 : 0,
                'status' => $published ? 'published' : 'draft',
                'admin_id' => $adminId,
                'published_at' => $published ? date('Y-m-d H:i:s') : null,
                'id' => $id,
            ]
        );
    }

    public static function deleteCourse(int $id): bool
    {
        return self::deleteById($id);
    }

    public static function stats(): array
    {
        $counts = self::fetchOne(
            'SELECT
                (SELECT COUNT(*) FROM courses WHERE status = "published") AS published_courses,
                (SELECT COUNT(*) FROM courses WHERE status = "pending") AS pending_courses,
                (SELECT COUNT(*) FROM enrollments) AS total_enrollments,
                (SELECT COUNT(*) FROM lessons) AS total_lessons'
        );

        return $counts ?: [
            'published_courses' => 0,
            'pending_courses' => 0,
            'total_enrollments' => 0,
            'total_lessons' => 0,
        ];
    }
}
