<?php
declare(strict_types=1);

final class Quiz extends Model
{
    protected static string $table = 'quizzes';

    public static function listByCourse(int $courseId): array
    {
        return self::fetchAll(
            'SELECT * FROM quizzes WHERE course_id = :course_id ORDER BY created_at DESC',
            ['course_id' => $courseId]
        );
    }

    public static function findDetailed(int $quizId): ?array
    {
        return self::fetchOne(
            'SELECT q.*, c.title AS course_title, l.title AS lesson_title
             FROM quizzes q
             INNER JOIN courses c ON c.id = q.course_id
             LEFT JOIN lessons l ON l.id = q.lesson_id
             WHERE q.id = :id
             LIMIT 1',
            ['id' => $quizId]
        );
    }

    public static function questions(int $quizId): array
    {
        $questions = self::fetchAll('SELECT * FROM quiz_questions WHERE quiz_id = :quiz_id ORDER BY sort_order ASC, id ASC', ['quiz_id' => $quizId]);
        foreach ($questions as &$question) {
            $question['options'] = QuizOption::listByQuestion((int) $question['id']);
        }

        return $questions;
    }

    public static function createQuiz(array $data): int
    {
        $quizId = self::create([
            'course_id' => (int) $data['course_id'],
            'lesson_id' => isset($data['lesson_id']) ? (int) $data['lesson_id'] : null,
            'created_by_user_id' => isset($data['created_by_user_id']) ? (int) $data['created_by_user_id'] : null,
            'title' => trim((string) $data['title']),
            'description' => $data['description'] ?? null,
            'time_limit_minutes' => isset($data['time_limit_minutes']) ? (int) $data['time_limit_minutes'] : null,
            'pass_score' => (float) ($data['pass_score'] ?? 0),
            'attempts_allowed' => (int) ($data['attempts_allowed'] ?? 1),
            'is_published' => (int) ($data['is_published'] ?? 0),
            'published_at' => !empty($data['is_published']) ? date('Y-m-d H:i:s') : null,
        ]);

        foreach ($data['questions'] ?? [] as $questionIndex => $questionData) {
            $questionId = QuizQuestion::createQuestion([
                'quiz_id' => $quizId,
                'question_text' => (string) ($questionData['question_text'] ?? ''),
                'question_type' => $questionData['question_type'] ?? 'mcq',
                'points' => (float) ($questionData['points'] ?? 1),
                'sort_order' => $questionIndex + 1,
            ]);

            foreach ($questionData['options'] ?? [] as $optionIndex => $optionData) {
                QuizOption::createOption([
                    'question_id' => $questionId,
                    'option_text' => (string) ($optionData['option_text'] ?? ''),
                    'is_correct' => !empty($optionData['is_correct']) ? 1 : 0,
                    'sort_order' => $optionIndex + 1,
                ]);
            }
        }

        return $quizId;
    }

    public static function attemptCount(int $quizId, int $studentId): int
    {
        $row = self::fetchOne('SELECT COUNT(*) AS total FROM quiz_attempts WHERE quiz_id = :quiz_id AND student_id = :student_id', [
            'quiz_id' => $quizId,
            'student_id' => $studentId,
        ]);

        return (int) ($row['total'] ?? 0);
    }

    public static function startAttempt(int $quizId, int $studentId): int
    {
        $attemptNo = self::attemptCount($quizId, $studentId) + 1;
        return QuizAttempt::createAttempt([
            'quiz_id' => $quizId,
            'student_id' => $studentId,
            'attempt_no' => $attemptNo,
            'status' => 'in_progress',
            'started_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function studentResults(int $studentId): array
    {
        return self::fetchAll(
            'SELECT qa.*, q.title AS quiz_title, c.title AS course_title
             FROM quiz_attempts qa
             INNER JOIN quizzes q ON q.id = qa.quiz_id
             INNER JOIN courses c ON c.id = q.course_id
             WHERE qa.student_id = :student_id
             ORDER BY qa.started_at DESC',
            ['student_id' => $studentId]
        );
    }
}

final class QuizQuestion extends Model
{
    protected static string $table = 'quiz_questions';

    public static function createQuestion(array $data): int
    {
        return self::create([
            'quiz_id' => (int) $data['quiz_id'],
            'question_text' => trim((string) $data['question_text']),
            'question_type' => $data['question_type'] ?? 'mcq',
            'points' => (float) ($data['points'] ?? 1),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    public static function listByQuiz(int $quizId): array
    {
        return self::fetchAll('SELECT * FROM quiz_questions WHERE quiz_id = :quiz_id ORDER BY sort_order ASC, id ASC', ['quiz_id' => $quizId]);
    }
}

final class QuizOption extends Model
{
    protected static string $table = 'quiz_options';

    public static function createOption(array $data): int
    {
        return self::create([
            'question_id' => (int) $data['question_id'],
            'option_text' => trim((string) $data['option_text']),
            'is_correct' => (int) ($data['is_correct'] ?? 0),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    public static function listByQuestion(int $questionId): array
    {
        return self::fetchAll('SELECT * FROM quiz_options WHERE question_id = :question_id ORDER BY sort_order ASC, id ASC', ['question_id' => $questionId]);
    }

    public static function correctOptionIds(int $questionId): array
    {
        $rows = self::fetchAll('SELECT id FROM quiz_options WHERE question_id = :question_id AND is_correct = 1', ['question_id' => $questionId]);
        return array_map(static fn(array $row): int => (int) $row['id'], $rows);
    }
}

final class QuizAttempt extends Model
{
    protected static string $table = 'quiz_attempts';

    public static function createAttempt(array $data): int
    {
        return self::create([
            'quiz_id' => (int) $data['quiz_id'],
            'student_id' => (int) $data['student_id'],
            'attempt_no' => (int) ($data['attempt_no'] ?? 1),
            'started_at' => $data['started_at'] ?? date('Y-m-d H:i:s'),
            'submitted_at' => $data['submitted_at'] ?? null,
            'score' => (float) ($data['score'] ?? 0),
            'max_score' => (float) ($data['max_score'] ?? 0),
            'percentage' => (float) ($data['percentage'] ?? 0),
            'status' => $data['status'] ?? 'in_progress',
            'time_spent_seconds' => (int) ($data['time_spent_seconds'] ?? 0),
            'answers_json' => isset($data['answers_json']) ? json_encode($data['answers_json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        ]);
    }

    public static function submitAttempt(int $attemptId, array $answers): array
    {
        $attempt = self::find($attemptId);
        if (!$attempt) {
            throw new RuntimeException('Attempt not found.');
        }

        $questions = QuizQuestion::listByQuiz((int) $attempt['quiz_id']);
        $score = 0.0;
        $maxScore = 0.0;

        foreach ($questions as $question) {
            $questionPoints = (float) $question['points'];
            $maxScore += $questionPoints;
            $questionId = (int) $question['id'];
            $selectedOptionId = isset($answers[$questionId]) ? (int) $answers[$questionId] : 0;
            $correctIds = QuizOption::correctOptionIds($questionId);

            if (in_array($selectedOptionId, $correctIds, true)) {
                $score += $questionPoints;
            }
        }

        $percentage = $maxScore > 0 ? round(($score / $maxScore) * 100, 2) : 0;
        self::run(
            'UPDATE quiz_attempts
             SET submitted_at = NOW(), score = :score, max_score = :max_score, percentage = :percentage, status = "graded", answers_json = :answers_json
             WHERE id = :id',
            [
                'score' => $score,
                'max_score' => $maxScore,
                'percentage' => $percentage,
                'answers_json' => json_encode($answers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'id' => $attemptId,
            ]
        );

        return [
            'attempt_id' => $attemptId,
            'score' => $score,
            'max_score' => $maxScore,
            'percentage' => $percentage,
            'passed' => $percentage >= 50,
        ];
    }
}
