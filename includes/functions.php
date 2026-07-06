<?php
/**
 * Shared helper functions for EduLearn LMS.
 * Course progress, certificates, file uploads, validation, etc.
 */

require_once __DIR__ . '/db.php';

/**
 * Sanitize text input for display (XSS prevention).
 */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email format.
 */
function is_valid_email($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Redirect helper.
 */
function redirect($path)
{
    header('Location: ' . $path);
    exit;
}

/**
 * Count rows with optional WHERE clause using prepared statement.
 */
function count_where($conn, $table, $where = '1=1', $types = '', $params = [])
{
    $sql = "SELECT COUNT(*) AS cnt FROM {$table} WHERE {$where}";
    $row = db_fetch_one($conn, $sql, $types, $params);
    return (int) ($row['cnt'] ?? 0);
}

/**
 * Get category name by ID.
 */
function get_category_name($conn, $category_id)
{
    $row = db_fetch_one($conn, 'SELECT name FROM categories WHERE id = ?', 'i', [(int) $category_id]);
    return $row['name'] ?? 'Uncategorized';
}

/**
 * Count lessons in a course.
 */
function count_course_lessons($conn, $course_id)
{
    return count_where($conn, 'lessons', 'course_id = ?', 'i', [(int) $course_id]);
}

/**
 * Count completed lessons for a student in a course.
 */
function count_completed_lessons($conn, $student_id, $course_id)
{
    $row = db_fetch_one(
        $conn,
        'SELECT COUNT(*) AS cnt FROM lesson_completions lc
         INNER JOIN lessons l ON l.id = lc.lesson_id
         WHERE lc.student_id = ? AND l.course_id = ?',
        'ii',
        [(int) $student_id, (int) $course_id]
    );
    return (int) ($row['cnt'] ?? 0);
}

/**
 * Calculate enrollment progress percentage.
 */
function calculate_progress($conn, $student_id, $course_id)
{
    $total = count_course_lessons($conn, $course_id);
    if ($total === 0) {
        return 0.0;
    }
    $done = count_completed_lessons($conn, $student_id, $course_id);
    return round(($done / $total) * 100, 2);
}

/**
 * Update enrollment progress in database.
 */
function update_enrollment_progress($conn, $student_id, $course_id)
{
    $progress = calculate_progress($conn, $student_id, $course_id);
    db_execute(
        $conn,
        'UPDATE enrollments SET progress = ? WHERE student_id = ? AND course_id = ?',
        'dii',
        [$progress, (int) $student_id, (int) $course_id]
    );
    return $progress;
}

/**
 * Check if student passed all quizzes in a course (best attempt per quiz).
 */
function all_quizzes_passed($conn, $student_id, $course_id)
{
    $quizzes = db_fetch_all($conn, 'SELECT id, pass_score FROM quizzes WHERE course_id = ?', 'i', [(int) $course_id]);

    if (empty($quizzes)) {
        return true; // No quizzes required
    }

    foreach ($quizzes as $quiz) {
        $attempt = db_fetch_one(
            $conn,
            'SELECT passed FROM quiz_attempts WHERE quiz_id = ? AND student_id = ? AND passed = 1 LIMIT 1',
            'ii',
            [(int) $quiz['id'], (int) $student_id]
        );
        if (!$attempt) {
            return false;
        }
    }
    return true;
}

/**
 * Check if all assignments are submitted and graded for a course.
 */
function all_assignments_completed($conn, $student_id, $course_id)
{
    $assignments = db_fetch_all($conn, 'SELECT id FROM assignments WHERE course_id = ?', 'i', [(int) $course_id]);

    if (empty($assignments)) {
        return true;
    }

    foreach ($assignments as $assignment) {
        $sub = db_fetch_one(
            $conn,
            'SELECT id FROM assignment_submissions WHERE assignment_id = ? AND student_id = ?',
            'ii',
            [(int) $assignment['id'], (int) $student_id]
        );
        if (!$sub) {
            return false;
        }
    }
    return true;
}

/**
 * Check if all lessons are completed.
 */
function all_lessons_completed($conn, $student_id, $course_id)
{
    $total = count_course_lessons($conn, $course_id);
    if ($total === 0) {
        return false;
    }
    return count_completed_lessons($conn, $student_id, $course_id) >= $total;
}

/**
 * Check course completion criteria and create pending certificate if eligible.
 */
function check_and_create_certificate($conn, $student_id, $course_id)
{
    if (!all_lessons_completed($conn, $student_id, $course_id)) {
        return false;
    }
    if (!all_quizzes_passed($conn, $student_id, $course_id)) {
        return false;
    }
    if (!all_assignments_completed($conn, $student_id, $course_id)) {
        return false;
    }

    // Already has certificate?
    $existing = db_fetch_one(
        $conn,
        'SELECT id FROM certificates WHERE student_id = ? AND course_id = ?',
        'ii',
        [(int) $student_id, (int) $course_id]
    );
    if ($existing) {
        return true;
    }

    $student = db_fetch_one($conn, 'SELECT name FROM users WHERE id = ?', 'i', [(int) $student_id]);
    $course = db_fetch_one($conn, 'SELECT title FROM courses WHERE id = ?', 'i', [(int) $course_id]);

    if (!$student || !$course) {
        return false;
    }

    $code = 'EDU-' . strtoupper(substr(md5(uniqid((string) $student_id, true)), 0, 10));
    $today = date('Y-m-d');

    db_execute(
        $conn,
        'INSERT INTO certificates (student_id, course_id, student_name, course_name, completion_date, certificate_code, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        'iisssss',
        [
            (int) $student_id,
            (int) $course_id,
            $student['name'],
            $course['title'],
            $today,
            $code,
            'pending',
        ]
    );

    return true;
}

/**
 * Handle file upload with validation.
 *
 * @return array ['success'=>bool, 'path'=>string, 'filename'=>string, 'error'=>string]
 */
function upload_file($file, $target_dir, $allowed_extensions, $max_size = 524288000)
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'error' => 'No file uploaded.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload failed. Error code: ' . $file['error']];
    }

    if ($file['size'] > $max_size) {
        return ['success' => false, 'error' => 'File is too large.'];
    }

    $original = basename($file['name']);
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed_extensions, true)) {
        return ['success' => false, 'error' => 'File type not allowed. Allowed: ' . implode(', ', $allowed_extensions)];
    }

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    $safe_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $original);
    $destination = rtrim($target_dir, '/\\') . DIRECTORY_SEPARATOR . $safe_name;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'error' => 'Could not save uploaded file.'];
    }

    return [
        'success'  => true,
        'path'     => $safe_name,
        'filename' => $original,
    ];
}

/**
 * Get teacher dashboard stats.
 */
function teacher_stats($conn, $teacher_id)
{
    $courses = count_where($conn, 'courses', 'teacher_id = ?', 'i', [(int) $teacher_id]);

    $students_row = db_fetch_one(
        $conn,
        'SELECT COUNT(DISTINCT e.student_id) AS cnt FROM enrollments e
         INNER JOIN courses c ON c.id = e.course_id WHERE c.teacher_id = ?',
        'i',
        [(int) $teacher_id]
    );
    $students = (int) ($students_row['cnt'] ?? 0);

    $subs_row = db_fetch_one(
        $conn,
        'SELECT COUNT(*) AS cnt FROM assignment_submissions s
         INNER JOIN assignments a ON a.id = s.assignment_id
         INNER JOIN courses c ON c.id = a.course_id WHERE c.teacher_id = ?',
        'i',
        [(int) $teacher_id]
    );
    $submissions = (int) ($subs_row['cnt'] ?? 0);

    return [
        'courses'     => $courses,
        'students'    => $students,
        'submissions' => $submissions,
    ];
}

/**
 * Admin dashboard stats.
 */
function admin_stats($conn)
{
    return [
        'users'       => count_where($conn, 'users', "status = 'active'"),
        'courses'     => count_where($conn, 'courses', "status = 'published'"),
        'pending'     => count_where($conn, 'teacher_requests', "status = 'pending'"),
        'enrollments' => count_where($conn, 'enrollments'),
    ];
}

/**
 * Student sidebar HTML snippet (keeps UI consistent).
 */
function student_sidebar($active = 'dashboard')
{
    $items = [
        'dashboard'    => ['dashboard.php', 'layout-dashboard', 'Dashboard'],
        'catalog'      => ['catalog.php', 'search', 'Course Catalog'],
        'my-courses'   => ['my-courses.php', 'book-open', 'My Courses'],
        'quiz'         => ['quiz-dashboard.php', 'check-square', 'Quizzes'],
        'assignments'  => ['assignments.php', 'file-text', 'Assignments'],
        'certificates' => ['certificates.php', 'award', 'Certificates'],
    ];

    $html = '<aside class="sidebar"><ul class="sidebar-menu">';
    foreach ($items as $key => $item) {
        $cls = ($active === $key) ? 'sidebar-link active' : 'sidebar-link';
        $html .= '<li class="sidebar-item"><a href="' . $item[0] . '" class="' . $cls . '">';
        $html .= '<i data-lucide="' . $item[1] . '"></i> ' . $item[2] . '</a></li>';
    }
    $html .= '<li class="sidebar-item mt-20" style="border-top: 1px solid var(--border-color); padding-top: 10px;">';
    $html .= '<a href="../logout.php" class="sidebar-link btn-danger"><i data-lucide="log-out"></i> Logout</a></li>';
    $html .= '</ul></aside>';
    return $html;
}

function teacher_sidebar($active = 'dashboard')
{
    $items = [
        'dashboard'   => ['dashboard.php', 'layout-dashboard', 'Dashboard'],
        'courses'     => ['courses.php', 'book-open', 'My Courses'],
        'upload'      => ['upload.php', 'upload-cloud', 'Upload Content'],
        'create-quiz' => ['create-quiz.php', 'plus-circle', 'Create Quiz'],
        'grading'     => ['grading.php', 'check-square', 'Mark Submissions'],
    ];

    $html = '<aside class="sidebar"><ul class="sidebar-menu">';
    foreach ($items as $key => $item) {
        $cls = ($active === $key) ? 'sidebar-link active' : 'sidebar-link';
        $html .= '<li class="sidebar-item"><a href="' . $item[0] . '" class="' . $cls . '">';
        $html .= '<i data-lucide="' . $item[1] . '"></i> ' . $item[2] . '</a></li>';
    }
    $html .= '<li class="sidebar-item mt-20"><a href="../logout.php" class="sidebar-link btn-danger"><i data-lucide="log-out"></i> Logout</a></li>';
    $html .= '</ul></aside>';
    return $html;
}

function admin_sidebar($active = 'dashboard')
{
    $items = [
        'dashboard'     => ['dashboard.php', 'layout-dashboard', 'Dashboard'],
        'manage-courses'=> ['manage-courses.php', 'book', 'Manage Courses'],
        'approvals'     => ['approvals.php', 'user-check', 'Instructor Approvals'],
        'categories'    => ['categories.php', 'layers', 'Categories'],
        'certificates'  => ['certificates.php', 'award', 'Certificates'],
        'users'         => ['users.php', 'users', 'All Users'],
        'enrollments'   => ['enrollments.php', 'clipboard-list', 'Enrollments'],
    ];

    $html = '<aside class="sidebar"><ul class="sidebar-menu">';
    foreach ($items as $key => $item) {
        $cls = ($active === $key) ? 'sidebar-link active' : 'sidebar-link';
        $html .= '<li class="sidebar-item"><a href="' . $item[0] . '" class="' . $cls . '">';
        $html .= '<i data-lucide="' . $item[1] . '"></i> ' . $item[2] . '</a></li>';
    }
    $html .= '<li class="sidebar-item mt-20"><a href="../logout.php" class="sidebar-link btn-danger"><i data-lucide="log-out"></i> Logout</a></li>';
    $html .= '</ul></aside>';
    return $html;
}

function nav_user_block($user, $subtitle)
{
    return '<div class="user-profile flex-between" style="gap: 15px;">
        <div class="text-right">
            <div style="font-weight: 700;">' . e($user['name']) . '</div>
            <div class="stat-label">' . e($subtitle) . '</div>
        </div>
        <div class="stat-icon" style="background: var(--border-color);"><i data-lucide="user"></i></div>
    </div>';
}

function page_footer_scripts()
{
    return '<script>if(typeof lucide!=="undefined"){lucide.createIcons();}</script>';
}
