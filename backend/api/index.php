<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

$route = trim((string) ($_GET['route'] ?? 'health'), '/');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

switch ($route) {
    case 'health':
        Response::success([
            'app' => APP_NAME,
            'environment' => APP_ENV,
            'csrf_token' => Security::csrfToken(),
        ]);
        break;

    case 'auth/csrf':
        AuthController::csrf();
        break;
    case 'auth/register':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        AuthController::register();
        break;
    case 'auth/login':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        AuthController::login();
        break;
    case 'auth/logout':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        AuthController::logout();
        break;
    case 'auth/me':
        AuthController::me();
        break;

    case 'dashboard/admin':
        DashboardController::admin();
        break;
    case 'dashboard/teacher':
        DashboardController::teacher();
        break;
    case 'dashboard/student':
        DashboardController::student();
        break;

    case 'courses/catalog':
        CourseController::catalog();
        break;
    case 'courses/show':
        CourseController::show();
        break;

    case 'student/enroll':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        StudentController::enroll();
        break;
    case 'student/my-courses':
        StudentController::myCourses();
        break;
    case 'student/progress':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        StudentController::progress();
        break;
    case 'student/lesson':
        StudentController::lesson();
        break;
    case 'student/quiz/start':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        StudentController::quizStart();
        break;
    case 'student/quiz/submit':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        StudentController::quizSubmit();
        break;
    case 'student/assignments':
        StudentController::assignments();
        break;
    case 'student/assignment/submit':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        StudentController::submitAssignment();
        break;
    case 'student/grades':
        StudentController::grades();
        break;
    case 'student/certificates':
        StudentController::certificates();
        break;
    case 'student/notifications':
        StudentController::notifications();
        break;

    case 'teacher/courses':
        TeacherController::courses();
        break;
    case 'teacher/upload-content':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        TeacherController::uploadContent();
        break;
    case 'teacher/quizzes/create':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        TeacherController::createQuiz();
        break;
    case 'teacher/assignments/create':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        TeacherController::createAssignment();
        break;
    case 'teacher/submissions':
        TeacherController::submissions();
        break;
    case 'teacher/grade-submission':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        TeacherController::gradeSubmission();
        break;

    case 'admin/users':
        AdminController::users();
        break;
    case 'admin/teachers/pending':
        AdminController::pendingTeachers();
        break;
    case 'admin/teachers/approve':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        AdminController::approveTeacher();
        break;
    case 'admin/teachers/reject':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        AdminController::rejectTeacher();
        break;
    case 'admin/categories':
        AdminController::categories();
        break;
    case 'admin/categories/create':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        AdminController::createCategory();
        break;
    case 'admin/categories/update':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        AdminController::updateCategory();
        break;
    case 'admin/categories/delete':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        AdminController::deleteCategory();
        break;
    case 'admin/courses':
        AdminController::courses();
        break;
    case 'admin/courses/create':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        AdminController::createCourse();
        break;
    case 'admin/courses/update':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        AdminController::updateCourse();
        break;
    case 'admin/courses/delete':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        AdminController::deleteCourse();
        break;
    case 'admin/courses/publish':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        AdminController::publishCourse();
        break;
    case 'admin/certificates/pending':
        AdminController::certificatesPending();
        break;
    case 'admin/certificates/issue':
        if ($method !== 'POST') { Response::error('Method not allowed', 405); }
        CertificateController::issue();
        break;

    case 'certificates/my':
        CertificateController::my();
        break;
    case 'certificates/verify':
        CertificateController::verify();
        break;
    case 'certificates/download':
        CertificateController::download();
        break;
    case 'certificates/pending':
        CertificateController::pending();
        break;

    default:
        Response::routeNotFound($route);
}
