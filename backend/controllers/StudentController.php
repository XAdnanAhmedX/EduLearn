<?php
declare(strict_types=1);

final class StudentController extends Controller
{
    public static function enroll(): void
    {
        self::requireRole('student');
        self::requireCsrf();
        $user = self::currentUser();
        $input = self::input();

        $errors = Validator::validate($input, ['course_id' => 'required|integer']);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $course = Course::findDetailed((int) $input['course_id']);
        if (!$course || (int) $course['is_published'] !== 1 || $course['status'] !== 'published') {
            Response::error('Course is not available for enrollment', 404);
        }

        $enrollmentId = Enrollment::enroll((int) $user['id'], (int) $input['course_id']);
        Notification::createNotification([
            'user_id' => (int) $user['id'],
            'title' => 'Enrollment successful',
            'message' => 'You enrolled in ' . $course['title'] . '.',
            'notification_type' => 'enrollment',
            'related_type' => 'course',
            'related_id' => (int) $input['course_id'],
        ]);

        Response::success([
            'enrollment_id' => $enrollmentId,
            'course_id' => (int) $input['course_id'],
        ], 'Enrolled successfully', 201);
    }

    public static function myCourses(): void
    {
        $user = self::requireRole('student');
        Response::success([
            'courses' => Enrollment::studentCourses((int) $user['id']),
        ]);
    }

    public static function progress(): void
    {
        self::requireRole('student');
        self::requireCsrf();
        $user = self::currentUser();
        $input = self::input();

        $errors = Validator::validate($input, [
            'course_id' => 'required|integer',
            'progress_percent' => 'required|numeric',
        ]);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        Enrollment::updateProgress((int) $user['id'], (int) $input['course_id'], (float) $input['progress_percent']);

        if ((float) $input['progress_percent'] >= 100) {
            CertificateController::autoIssueForCompletion((int) $user['id'], (int) $input['course_id']);
        }

        Response::success([
            'course_id' => (int) $input['course_id'],
            'progress_percent' => (float) $input['progress_percent'],
        ]);
    }

    public static function lesson(): void
    {
        self::requireRole('student');
        $user = self::currentUser();
        $input = self::input();
        $errors = Validator::validate($input, ['lesson_id' => 'required|integer']);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $lesson = Lesson::find((int) $input['lesson_id']);
        if (!$lesson) {
            Response::error('Lesson not found', 404);
        }

        if (!Enrollment::findEnrollment((int) $user['id'], (int) $lesson['course_id'])) {
            Response::error('You are not enrolled in this course', 403);
        }

        Response::success([
            'lesson' => $lesson,
            'resources' => LessonResource::listByLesson((int) $input['lesson_id']),
        ]);
    }

    public static function quizStart(): void
    {
        self::requireRole('student');
        self::requireCsrf();
        $user = self::currentUser();
        $input = self::input();
        $errors = Validator::validate($input, ['quiz_id' => 'required|integer']);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $quiz = Quiz::findDetailed((int) $input['quiz_id']);
        if (!$quiz) {
            Response::error('Quiz not found', 404);
        }

        if (!Enrollment::findEnrollment((int) $user['id'], (int) $quiz['course_id'])) {
            Response::error('You are not enrolled in this course', 403);
        }

        $attemptId = Quiz::startAttempt((int) $input['quiz_id'], (int) $user['id']);
        Response::success([
            'attempt_id' => $attemptId,
            'quiz' => $quiz,
            'questions' => array_map(static function (array $question): array {
                $question['options'] = array_map(static function (array $option): array {
                    return [
                        'id' => (int) $option['id'],
                        'option_text' => $option['option_text'],
                        'sort_order' => (int) $option['sort_order'],
                    ];
                }, $question['options']);

                return $question;
            }, Quiz::questions((int) $input['quiz_id'])),
        ]);
    }

    public static function quizSubmit(): void
    {
        self::requireRole('student');
        self::requireCsrf();
        $input = self::input();
        $errors = Validator::validate($input, [
            'attempt_id' => 'required|integer',
            'answers' => 'required',
        ]);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $answers = is_array($input['answers']) ? $input['answers'] : json_decode((string) $input['answers'], true);
        if (!is_array($answers)) {
            Response::error('Answers must be an array or JSON object', 422);
        }

        $attempt = QuizAttempt::find((int) $input['attempt_id']);
        $user = self::currentUser();
        if (!$attempt) {
            Response::error('Attempt not found', 404);
        }

        if ((int) $attempt['student_id'] !== (int) $user['id']) {
            Response::error('You cannot submit another student\'s attempt', 403);
        }

        $result = QuizAttempt::submitAttempt((int) $input['attempt_id'], $answers);
        $quiz = Quiz::findDetailed((int) $attempt['quiz_id']);
        if (!$quiz) {
            Response::error('Quiz not found', 404);
        }

        Grade::publishGrade([
            'student_id' => (int) $attempt['student_id'],
            'course_id' => (int) $quiz['course_id'],
            'quiz_attempt_id' => (int) $attempt['id'],
            'grade_type' => 'quiz',
            'score' => $result['score'],
            'max_score' => $result['max_score'],
            'feedback' => $result['passed'] ? 'Passed' : 'Needs improvement',
            'is_published' => 1,
        ]);

        Response::success($result, 'Quiz submitted successfully');
    }

    public static function assignments(): void
    {
        $user = self::requireRole('student');
        Response::success([
            'assignments' => Assignment::listForStudent((int) $user['id']),
        ]);
    }

    public static function submitAssignment(): void
    {
        self::requireRole('student');
        self::requireCsrf();
        $user = self::currentUser();
        $input = self::input();

        $errors = Validator::validate($input, ['assignment_id' => 'required|integer']);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $assignment = Assignment::find((int) $input['assignment_id']);
        if (!$assignment) {
            Response::error('Assignment not found', 404);
        }

        if (!Enrollment::findEnrollment((int) $user['id'], (int) $assignment['course_id'])) {
            Response::error('You are not enrolled in this course', 403);
        }

        if (empty($_FILES['file'])) {
            Response::error('Assignment file is required', 422);
        }

        $submissionId = Assignment::submitAssignment((int) $input['assignment_id'], (int) $user['id'], $_FILES['file'], $input['notes'] ?? null);
        Response::success([
            'submission_id' => $submissionId,
        ], 'Assignment submitted successfully', 201);
    }

    public static function grades(): void
    {
        $user = self::requireRole('student');
        Response::success([
            'grades' => Grade::studentGrades((int) $user['id']),
        ]);
    }

    public static function certificates(): void
    {
        $user = self::requireRole('student');
        Response::success([
            'certificates' => Certificate::listForStudent((int) $user['id']),
        ]);
    }

    public static function notifications(): void
    {
        $user = self::requireRole('student');
        Response::success([
            'notifications' => Notification::listForUser((int) $user['id']),
            'unread_count' => Notification::unreadCount((int) $user['id']),
        ]);
    }
}
