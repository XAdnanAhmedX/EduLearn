<?php
declare(strict_types=1);

final class Lesson extends Model
{
    protected static string $table = 'lessons';

    public static function listByCourse(int $courseId): array
    {
        return self::fetchAll(
            'SELECT * FROM lessons WHERE course_id = :course_id ORDER BY position ASC, id ASC',
            ['course_id' => $courseId]
        );
    }

    public static function createLesson(array $data): int
    {
        return self::create([
            'course_id' => (int) $data['course_id'],
            'created_by_user_id' => isset($data['created_by_user_id']) ? (int) $data['created_by_user_id'] : null,
            'title' => trim((string) $data['title']),
            'lesson_type' => $data['lesson_type'] ?? 'video',
            'position' => (int) ($data['position'] ?? 0),
            'description' => $data['description'] ?? null,
            'video_url' => $data['video_url'] ?? null,
            'video_path' => $data['video_path'] ?? null,
            'pdf_path' => $data['pdf_path'] ?? null,
            'duration_minutes' => isset($data['duration_minutes']) ? (int) $data['duration_minutes'] : null,
            'is_published' => (int) ($data['is_published'] ?? 0),
            'published_at' => !empty($data['is_published']) ? date('Y-m-d H:i:s') : null,
        ]);
    }

    public static function updateLesson(int $id, array $data): bool
    {
        return self::updateById($id, [
            'course_id' => (int) $data['course_id'],
            'created_by_user_id' => isset($data['created_by_user_id']) ? (int) $data['created_by_user_id'] : null,
            'title' => trim((string) $data['title']),
            'lesson_type' => $data['lesson_type'] ?? 'video',
            'position' => (int) ($data['position'] ?? 0),
            'description' => $data['description'] ?? null,
            'video_url' => $data['video_url'] ?? null,
            'video_path' => $data['video_path'] ?? null,
            'pdf_path' => $data['pdf_path'] ?? null,
            'duration_minutes' => isset($data['duration_minutes']) ? (int) $data['duration_minutes'] : null,
            'is_published' => (int) ($data['is_published'] ?? 0),
            'published_at' => $data['published_at'] ?? null,
        ]);
    }

    public static function deleteLesson(int $id): bool
    {
        return self::deleteById($id);
    }

    public static function addResource(array $data): int
    {
        return LessonResource::createResource($data);
    }
}

final class LessonResource extends Model
{
    protected static string $table = 'lesson_resources';

    public static function createResource(array $data): int
    {
        return self::create([
            'lesson_id' => (int) $data['lesson_id'],
            'resource_type' => $data['resource_type'] ?? 'file',
            'title' => trim((string) $data['title']),
            'file_path' => $data['file_path'] ?? null,
            'external_url' => $data['external_url'] ?? null,
            'mime_type' => $data['mime_type'] ?? null,
            'file_size' => isset($data['file_size']) ? (int) $data['file_size'] : null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    public static function listByLesson(int $lessonId): array
    {
        return self::fetchAll('SELECT * FROM lesson_resources WHERE lesson_id = :lesson_id ORDER BY sort_order ASC, id ASC', ['lesson_id' => $lessonId]);
    }
}
