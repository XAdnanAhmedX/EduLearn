<?php
declare(strict_types=1);

final class Grade extends Model
{
    protected static string $table = 'grades';

    public static function publishGrade(array $data): int
    {
        return self::create([
            'student_id' => (int) $data['student_id'],
            'course_id' => (int) $data['course_id'],
            'assignment_id' => $data['assignment_id'] ?? null,
            'quiz_attempt_id' => $data['quiz_attempt_id'] ?? null,
            'graded_by_user_id' => $data['graded_by_user_id'] ?? null,
            'grade_type' => $data['grade_type'] ?? 'assignment',
            'score' => (float) ($data['score'] ?? 0),
            'max_score' => (float) ($data['max_score'] ?? 0),
            'feedback' => $data['feedback'] ?? null,
            'is_published' => (int) ($data['is_published'] ?? 1),
            'published_at' => !empty($data['is_published']) ? date('Y-m-d H:i:s') : null,
        ]);
    }

    public static function studentGrades(int $studentId): array
    {
        return self::fetchAll(
            'SELECT g.*, c.title AS course_title, a.title AS assignment_title, q.title AS quiz_title
             FROM grades g
             INNER JOIN courses c ON c.id = g.course_id
             LEFT JOIN assignments a ON a.id = g.assignment_id
             LEFT JOIN quiz_attempts qa ON qa.id = g.quiz_attempt_id
             LEFT JOIN quizzes q ON q.id = qa.quiz_id
             WHERE g.student_id = :student_id
             ORDER BY g.created_at DESC',
            ['student_id' => $studentId]
        );
    }

    public static function courseGrades(int $courseId): array
    {
        return self::fetchAll(
            'SELECT g.*, u.full_name AS student_name
             FROM grades g
             INNER JOIN users u ON u.id = g.student_id
             WHERE g.course_id = :course_id
             ORDER BY g.created_at DESC',
            ['course_id' => $courseId]
        );
    }
}
