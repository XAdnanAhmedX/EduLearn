<?php
declare(strict_types=1);

final class Enrollment extends Model
{
    protected static string $table = 'enrollments';

    public static function findEnrollment(int $studentId, int $courseId): ?array
    {
        return self::firstWhere('student_id = :student_id AND course_id = :course_id', [
            'student_id' => $studentId,
            'course_id' => $courseId,
        ]);
    }

    public static function enroll(int $studentId, int $courseId): int
    {
        $existing = self::findEnrollment($studentId, $courseId);
        if ($existing) {
            return (int) $existing['id'];
        }

        return self::create([
            'student_id' => $studentId,
            'course_id' => $courseId,
            'enrolled_at' => date('Y-m-d H:i:s'),
            'last_accessed_at' => date('Y-m-d H:i:s'),
            'progress_percent' => 0,
            'completion_status' => 'active',
            'completed_at' => null,
        ]);
    }

    public static function studentCourses(int $studentId): array
    {
        return self::fetchAll(
            'SELECT e.*, c.title AS course_title, c.slug AS course_slug, c.thumbnail_path, c.status AS course_status,
                    cat.name AS category_name, u.full_name AS instructor_name
             FROM enrollments e
             INNER JOIN courses c ON c.id = e.course_id
             INNER JOIN categories cat ON cat.id = c.category_id
             LEFT JOIN users u ON u.id = c.instructor_id
             WHERE e.student_id = :student_id
             ORDER BY e.last_accessed_at DESC, e.enrolled_at DESC',
            ['student_id' => $studentId]
        );
    }

    public static function courseStudents(int $courseId): array
    {
        return self::fetchAll(
            'SELECT e.*, u.full_name, u.email, u.approval_status
             FROM enrollments e
             INNER JOIN users u ON u.id = e.student_id
             WHERE e.course_id = :course_id
             ORDER BY e.enrolled_at DESC',
            ['course_id' => $courseId]
        );
    }

    public static function updateProgress(int $studentId, int $courseId, float $progressPercent): bool
    {
        $progressPercent = max(0, min(100, $progressPercent));
        $status = $progressPercent >= 100 ? 'completed' : 'active';
        $completedAt = $progressPercent >= 100 ? date('Y-m-d H:i:s') : null;

        return self::run(
            'UPDATE enrollments
             SET progress_percent = :progress_percent,
                 completion_status = :completion_status,
                 completed_at = :completed_at,
                 last_accessed_at = NOW()
             WHERE student_id = :student_id AND course_id = :course_id',
            [
                'progress_percent' => $progressPercent,
                'completion_status' => $status,
                'completed_at' => $completedAt,
                'student_id' => $studentId,
                'course_id' => $courseId,
            ]
        );
    }

    public static function summaryByStudent(int $studentId): array
    {
        $row = self::fetchOne(
            'SELECT COUNT(*) AS total_courses,
                    SUM(CASE WHEN completion_status = "completed" THEN 1 ELSE 0 END) AS completed_courses,
                    AVG(progress_percent) AS average_progress
             FROM enrollments
             WHERE student_id = :student_id',
            ['student_id' => $studentId]
        );

        return $row ?: [
            'total_courses' => 0,
            'completed_courses' => 0,
            'average_progress' => 0,
        ];
    }

    public static function countByCourse(int $courseId): int
    {
        $row = self::fetchOne('SELECT COUNT(*) AS total FROM enrollments WHERE course_id = :course_id', ['course_id' => $courseId]);
        return (int) ($row['total'] ?? 0);
    }
}
