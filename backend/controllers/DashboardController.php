<?php
declare(strict_types=1);

final class DashboardController extends Controller
{
    public static function admin(): void
    {
        self::requireRole('admin');

        $pdo = Database::connection();
        $stats = [
            'total_users' => (int) $pdo->query('SELECT COUNT(*) AS total FROM users')->fetch()['total'],
            'total_students' => (int) $pdo->query("SELECT COUNT(*) AS total FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.code = 'student'")->fetch()['total'],
            'total_teachers' => (int) $pdo->query("SELECT COUNT(*) AS total FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.code = 'teacher'")->fetch()['total'],
            'pending_teachers' => (int) $pdo->query("SELECT COUNT(*) AS total FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.code = 'teacher' AND u.approval_status = 'pending'")->fetch()['total'],
            'published_courses' => (int) $pdo->query("SELECT COUNT(*) AS total FROM courses WHERE status = 'published'")->fetch()['total'],
            'pending_certificates' => (int) $pdo->query("SELECT COUNT(*) AS total FROM certificates WHERE status = 'pending'")->fetch()['total'],
            'total_enrollments' => (int) $pdo->query('SELECT COUNT(*) AS total FROM enrollments')->fetch()['total'],
        ];

        Response::success([
            'stats' => $stats,
            'pending_teachers' => User::listByRole('teacher', 'pending'),
            'courses' => Course::adminCourses(),
            'pending_certificates' => Certificate::pendingIssuance(),
        ]);
    }

    public static function teacher(): void
    {
        $user = self::requireRole('teacher');
        $teacherId = (int) $user['id'];
        $courses = Course::teacherCourses($teacherId);
        $submissions = Assignment::submissionsForTeacher($teacherId);

        $enrollmentCount = 0;
        $lessonCount = 0;
        foreach ($courses as $course) {
            $enrollmentCount += (int) ($course['enrollment_count'] ?? 0);
            $lessonCount += (int) ($course['lesson_count'] ?? 0);
        }

        Response::success([
            'stats' => [
                'courses' => count($courses),
                'enrollments' => $enrollmentCount,
                'lessons' => $lessonCount,
                'submissions' => count($submissions),
            ],
            'courses' => $courses,
            'submissions' => $submissions,
        ]);
    }

    public static function student(): void
    {
        $user = self::requireRole('student');
        $studentId = (int) $user['id'];

        Response::success([
            'stats' => [
                'enrollment_summary' => Enrollment::summaryByStudent($studentId),
                'active_courses' => Enrollment::studentCourses($studentId),
                'assignments_due' => Assignment::listForStudent($studentId),
                'certificates' => Certificate::listForStudent($studentId),
                'unread_notifications' => Notification::unreadCount($studentId),
            ],
        ]);
    }
}
