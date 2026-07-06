<?php
declare(strict_types=1);

final class TeacherController extends Controller
{
    public static function courses(): void
    {
        $user = self::requireRole('teacher');
        Response::success([
            'courses' => Course::teacherCourses((int) $user['id']),
        ]);
    }

    public static function uploadContent(): void
    {
        self::requireRole('teacher');
        self::requireCsrf();
        $user = self::currentUser();
        $input = self::input();

        $errors = Validator::validate($input, [
            'course_id' => 'required|integer',
            'content_category' => 'required|in:video,pdf,assignment_brief,resource_link',
            'lesson_title' => 'required|string|min:3|max:180',
            'description' => 'nullable|string|max:5000',
        ]);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $course = Course::findDetailed((int) $input['course_id']);
        if (!$course || (int) $course['instructor_id'] !== (int) $user['id']) {
            Response::error('You do not own this course', 403);
        }

        $lessonType = match ($input['content_category']) {
            'video' => 'video',
            'pdf' => 'pdf',
            'assignment_brief' => 'assignment',
            default => 'link',
        };

        $videoPath = null;
        $pdfPath = null;
        $resourcePath = null;
        $mimeType = null;
        $resourceType = 'file';

        if (!empty($_FILES['file']['name'])) {
            if ($lessonType === 'video') {
                $stored = FileUpload::store($_FILES['file'], UPLOAD_VIDEOS_PATH, ['video/mp4', 'video/webm', 'video/quicktime']);
            } elseif ($lessonType === 'pdf') {
                $stored = FileUpload::store($_FILES['file'], UPLOAD_PDFS_PATH, ['application/pdf']);
            } else {
                $stored = FileUpload::store($_FILES['file'], UPLOAD_PATH, [
                    'application/pdf',
                    'video/mp4',
                    'video/webm',
                    'image/jpeg',
                    'image/png',
                    'application/zip',
                    'text/plain',
                ]);
            }

            if (!$stored['ok']) {
                Response::error($stored['error'], 422);
            }

            $resourcePath = $stored['path'];
            $mimeType = $stored['mime_type'];
            $resourceType = str_contains((string) $mimeType, 'video/') ? 'video' : (str_contains((string) $mimeType, 'pdf') ? 'pdf' : 'file');
            $videoPath = $resourceType === 'video' ? $resourcePath : null;
            $pdfPath = $resourceType === 'pdf' ? $resourcePath : null;
        }

        $lessonId = Lesson::createLesson([
            'course_id' => (int) $input['course_id'],
            'created_by_user_id' => (int) $user['id'],
            'title' => $input['lesson_title'],
            'lesson_type' => $lessonType,
            'position' => Lesson::listByCourse((int) $input['course_id']) ? count(Lesson::listByCourse((int) $input['course_id'])) + 1 : 1,
            'description' => $input['description'] ?? null,
            'video_path' => $videoPath,
            'pdf_path' => $pdfPath,
            'is_published' => 1,
            'published_at' => date('Y-m-d H:i:s'),
        ]);

        if ($resourcePath !== null) {
            LessonResource::createResource([
                'lesson_id' => $lessonId,
                'resource_type' => $resourceType,
                'title' => $input['lesson_title'],
                'file_path' => $resourcePath,
                'mime_type' => $mimeType,
                'file_size' => isset($_FILES['file']['size']) ? (int) $_FILES['file']['size'] : null,
                'sort_order' => 1,
            ]);
        }

        Response::success([
            'lesson_id' => $lessonId,
            'resource_path' => $resourcePath,
        ], 'Content uploaded successfully', 201);
    }

    public static function createQuiz(): void
    {
        self::requireRole('teacher');
        self::requireCsrf();
        $user = self::currentUser();
        $input = self::input();

        $errors = Validator::validate($input, [
            'course_id' => 'required|integer',
            'title' => 'required|string|min:3|max:180',
            'questions' => 'required',
        ]);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $course = Course::findDetailed((int) $input['course_id']);
        if (!$course || (int) $course['instructor_id'] !== (int) $user['id']) {
            Response::error('You do not own this course', 403);
        }

        $questions = is_array($input['questions']) ? $input['questions'] : json_decode((string) $input['questions'], true);
        if (!is_array($questions)) {
            Response::error('Quiz questions must be an array', 422);
        }

        $quizId = Quiz::createQuiz([
            'course_id' => (int) $input['course_id'],
            'lesson_id' => $input['lesson_id'] ?? null,
            'created_by_user_id' => (int) $user['id'],
            'title' => $input['title'],
            'description' => $input['description'] ?? null,
            'time_limit_minutes' => $input['time_limit_minutes'] ?? null,
            'pass_score' => $input['pass_score'] ?? 0,
            'attempts_allowed' => $input['attempts_allowed'] ?? 1,
            'is_published' => 1,
            'questions' => $questions,
        ]);

        Response::success([
            'quiz_id' => $quizId,
        ], 'Quiz saved successfully', 201);
    }

    public static function createAssignment(): void
    {
        self::requireRole('teacher');
        self::requireCsrf();
        $user = self::currentUser();
        $input = self::input();

        $errors = Validator::validate($input, [
            'course_id' => 'required|integer',
            'title' => 'required|string|min:3|max:180',
            'instructions' => 'nullable|string|max:10000',
            'due_at' => 'nullable|string|max:30',
            'max_marks' => 'nullable|numeric',
        ]);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $course = Course::findDetailed((int) $input['course_id']);
        if (!$course || (int) $course['instructor_id'] !== (int) $user['id']) {
            Response::error('You do not own this course', 403);
        }

        $assignmentId = Assignment::createAssignment([
            'course_id' => (int) $input['course_id'],
            'lesson_id' => $input['lesson_id'] ?? null,
            'created_by_user_id' => (int) $user['id'],
            'title' => $input['title'],
            'instructions' => $input['instructions'] ?? null,
            'due_at' => $input['due_at'] ?? null,
            'max_marks' => $input['max_marks'] ?? 100,
            'file_required' => $input['file_required'] ?? 1,
            'is_published' => 1,
        ]);

        Response::success(['assignment_id' => $assignmentId], 'Assignment created successfully', 201);
    }

    public static function submissions(): void
    {
        $user = self::requireRole('teacher');
        Response::success([
            'submissions' => Assignment::submissionsForTeacher((int) $user['id']),
        ]);
    }

    public static function gradeSubmission(): void
    {
        self::requireRole('teacher');
        self::requireCsrf();
        $user = self::currentUser();
        $input = self::input();

        $errors = Validator::validate($input, [
            'submission_id' => 'required|integer',
            'score' => 'required|numeric',
            'feedback' => 'required|string|min:1|max:10000',
        ]);
        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $submission = AssignmentSubmission::findDetailed((int) $input['submission_id']);
        if (!$submission) {
            Response::error('Submission not found', 404);
        }

        $course = Course::findDetailed((int) $submission['course_id']);
        if (!$course || (int) $course['instructor_id'] !== (int) $user['id']) {
            Response::error('You do not own this submission', 403);
        }

        AssignmentSubmission::gradeSubmission((int) $input['submission_id'], (int) $user['id'], (float) $input['score'], (string) $input['feedback']);
        Grade::publishGrade([
            'student_id' => (int) $submission['student_id'],
            'course_id' => (int) $submission['course_id'],
            'assignment_id' => (int) $submission['assignment_id'],
            'graded_by_user_id' => (int) $user['id'],
            'grade_type' => 'assignment',
            'score' => (float) $input['score'],
            'max_score' => (float) ($submission['max_marks'] ?? 100),
            'feedback' => (string) $input['feedback'],
            'is_published' => 1,
        ]);

        Notification::createNotification([
            'user_id' => (int) $submission['student_id'],
            'title' => 'Assignment graded',
            'message' => 'Your assignment "' . $submission['assignment_title'] . '" has been graded.',
            'notification_type' => 'grade',
            'related_type' => 'assignment',
            'related_id' => (int) $submission['assignment_id'],
        ]);

        Response::success(['submission_id' => (int) $input['submission_id']], 'Submission graded successfully');
    }
}
