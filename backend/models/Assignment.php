<?php
declare(strict_types=1);

final class Assignment extends Model
{
    protected static string $table = 'assignments';

    public static function listByCourse(int $courseId): array
    {
        return self::fetchAll('SELECT * FROM assignments WHERE course_id = :course_id ORDER BY due_at ASC, id DESC', ['course_id' => $courseId]);
    }

    public static function listForStudent(int $studentId): array
    {
        return self::fetchAll(
            'SELECT a.*, c.title AS course_title,
                    s.id AS submission_id, s.status AS submission_status, s.score AS submission_score, s.feedback, s.submitted_at
             FROM assignments a
             INNER JOIN enrollments e ON e.course_id = a.course_id AND e.student_id = :student_id
             INNER JOIN courses c ON c.id = a.course_id
             LEFT JOIN assignment_submissions s ON s.assignment_id = a.id AND s.student_id = :student_id
             ORDER BY a.due_at ASC, a.id DESC',
            ['student_id' => $studentId]
        );
    }

    public static function createAssignment(array $data): int
    {
        return self::create([
            'course_id' => (int) $data['course_id'],
            'lesson_id' => isset($data['lesson_id']) ? (int) $data['lesson_id'] : null,
            'created_by_user_id' => isset($data['created_by_user_id']) ? (int) $data['created_by_user_id'] : null,
            'title' => trim((string) $data['title']),
            'instructions' => $data['instructions'] ?? null,
            'due_at' => $data['due_at'] ?? null,
            'max_marks' => (float) ($data['max_marks'] ?? 100),
            'file_required' => (int) ($data['file_required'] ?? 1),
            'is_published' => (int) ($data['is_published'] ?? 0),
            'published_at' => !empty($data['is_published']) ? date('Y-m-d H:i:s') : null,
        ]);
    }

    public static function submissionsForTeacher(int $teacherId): array
    {
        return self::fetchAll(
            'SELECT s.*, a.title AS assignment_title, c.title AS course_title, u.full_name AS student_name, g.score AS grade_score, g.feedback AS grade_feedback
             FROM assignment_submissions s
             INNER JOIN assignments a ON a.id = s.assignment_id
             INNER JOIN courses c ON c.id = a.course_id
             INNER JOIN users u ON u.id = s.student_id
             LEFT JOIN grades g ON g.assignment_id = s.assignment_id AND g.student_id = s.student_id
             WHERE a.created_by_user_id = :teacher_id OR c.instructor_id = :teacher_id
             ORDER BY s.submitted_at DESC',
            ['teacher_id' => $teacherId]
        );
    }

    public static function submitAssignment(int $assignmentId, int $studentId, array $fileData, ?string $notes = null): int
    {
        $stored = FileUpload::store($fileData, UPLOAD_ASSIGNMENTS_PATH, [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'image/jpeg',
            'image/png',
            'text/plain',
        ]);

        if (!$stored['ok']) {
            throw new RuntimeException($stored['error']);
        }

        $existing = self::fetchOne(
            'SELECT id FROM assignment_submissions WHERE assignment_id = :assignment_id AND student_id = :student_id LIMIT 1',
            ['assignment_id' => $assignmentId, 'student_id' => $studentId]
        );

        $payload = [
            'assignment_id' => $assignmentId,
            'student_id' => $studentId,
            'submitted_at' => date('Y-m-d H:i:s'),
            'file_path' => $stored['path'],
            'original_filename' => $stored['original_name'],
            'mime_type' => $stored['mime_type'],
            'notes' => $notes,
            'status' => $existing ? 'resubmitted' : 'submitted',
            'graded_by_user_id' => null,
            'graded_at' => null,
            'score' => null,
            'feedback' => null,
        ];

        if ($existing) {
            self::run(
                'UPDATE assignment_submissions
                 SET submitted_at = :submitted_at,
                     file_path = :file_path,
                     original_filename = :original_filename,
                     mime_type = :mime_type,
                     notes = :notes,
                     status = :status
                 WHERE id = :id',
                $payload + ['id' => (int) $existing['id']]
            );

            return (int) $existing['id'];
        }

        return AssignmentSubmission::createSubmission($payload);
    }
}

final class AssignmentSubmission extends Model
{
    protected static string $table = 'assignment_submissions';

    public static function createSubmission(array $data): int
    {
        return self::create([
            'assignment_id' => (int) $data['assignment_id'],
            'student_id' => (int) $data['student_id'],
            'submitted_at' => $data['submitted_at'] ?? date('Y-m-d H:i:s'),
            'file_path' => $data['file_path'] ?? null,
            'original_filename' => $data['original_filename'] ?? null,
            'mime_type' => $data['mime_type'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => $data['status'] ?? 'submitted',
            'graded_by_user_id' => $data['graded_by_user_id'] ?? null,
            'graded_at' => $data['graded_at'] ?? null,
            'score' => $data['score'] ?? null,
            'feedback' => $data['feedback'] ?? null,
        ]);
    }

    public static function gradeSubmission(int $submissionId, int $teacherId, float $score, string $feedback): bool
    {
        return self::run(
            'UPDATE assignment_submissions
             SET graded_by_user_id = :graded_by_user_id,
                 graded_at = NOW(),
                 score = :score,
                 feedback = :feedback,
                 status = "submitted"
             WHERE id = :id',
            [
                'graded_by_user_id' => $teacherId,
                'score' => $score,
                'feedback' => $feedback,
                'id' => $submissionId,
            ]
        );
    }

    public static function findDetailed(int $submissionId): ?array
    {
        return self::fetchOne(
            'SELECT s.*, a.title AS assignment_title, a.max_marks, a.course_id, c.title AS course_title, u.full_name AS student_name
             FROM assignment_submissions s
             INNER JOIN assignments a ON a.id = s.assignment_id
             INNER JOIN courses c ON c.id = a.course_id
             INNER JOIN users u ON u.id = s.student_id
             WHERE s.id = :id
             LIMIT 1',
            ['id' => $submissionId]
        );
    }
}
