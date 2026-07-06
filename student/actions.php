<?php
/**
 * Student action handler - enroll, lessons, quizzes, assignments.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$user = current_user();
$student_id = $user['id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/student/dashboard.php');
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'enroll':
        $course_id = (int) ($_POST['course_id'] ?? 0);
        $course = db_fetch_one($conn, "SELECT id FROM courses WHERE id = ? AND status = 'published'", 'i', [$course_id]);
        if ($course) {
            $exists = db_fetch_one($conn, 'SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?', 'ii', [$student_id, $course_id]);
            if (!$exists) {
                db_execute($conn, 'INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)', 'ii', [$student_id, $course_id]);
                set_flash('success', 'Enrolled successfully!');
            } else {
                set_flash('error', 'You are already enrolled in this course.');
            }
        }
        redirect(BASE_URL . '/student/catalog.php');

    case 'complete_lesson':
        $lesson_id = (int) ($_POST['lesson_id'] ?? 0);
        $course_id = (int) ($_POST['course_id'] ?? 0);

        // Verify enrollment
        $enrolled = db_fetch_one($conn, 'SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?', 'ii', [$student_id, $course_id]);
        if ($enrolled && $lesson_id) {
            $exists = db_fetch_one($conn, 'SELECT id FROM lesson_completions WHERE student_id = ? AND lesson_id = ?', 'ii', [$student_id, $lesson_id]);
            if (!$exists) {
                db_execute($conn, 'INSERT INTO lesson_completions (student_id, lesson_id) VALUES (?, ?)', 'ii', [$student_id, $lesson_id]);
            }
            update_enrollment_progress($conn, $student_id, $course_id);
            check_and_create_certificate($conn, $student_id, $course_id);
            set_flash('success', 'Lesson marked as complete!');
        }
        redirect(BASE_URL . '/student/course-viewer.php?course_id=' . $course_id . '&lesson_id=' . $lesson_id);

    case 'submit_quiz':
        $quiz_id = (int) ($_POST['quiz_id'] ?? 0);
        $answers = $_POST['answers'] ?? [];

        $quiz = db_fetch_one($conn, 'SELECT * FROM quizzes WHERE id = ?', 'i', [$quiz_id]);
        if (!$quiz) {
            redirect(BASE_URL . '/student/quiz-dashboard.php');
        }

        // Prevent multiple attempts: if any attempt exists for this quiz by this student, block further attempts
        $existingAttempt = db_fetch_one($conn, 'SELECT id FROM quiz_attempts WHERE quiz_id = ? AND student_id = ? LIMIT 1', 'ii', [$quiz_id, $student_id]);
        if ($existingAttempt) {
            set_flash('error', 'You have already attempted this quiz and cannot retake it.');
            redirect(BASE_URL . '/student/quiz-dashboard.php');
        }

        $questions = db_fetch_all($conn, 'SELECT id, points FROM quiz_questions WHERE quiz_id = ?', 'i', [$quiz_id]);
        $score = 0;
        $max_score = 0;

        db_execute($conn, 'INSERT INTO quiz_attempts (quiz_id, student_id, score, max_score, percentage, passed) VALUES (?, ?, 0, 0, 0, 0)', 'ii', [$quiz_id, $student_id]);
        $attempt_id = db_last_id($conn);

        foreach ($questions as $q) {
            $max_score += (float) $q['points'];
            $selected = (int) ($answers[$q['id']] ?? 0);
            $correct_opt = db_fetch_one($conn, 'SELECT id FROM quiz_options WHERE question_id = ? AND is_correct = 1 LIMIT 1', 'i', [(int)$q['id']]);
            $is_correct = ($correct_opt && (int)$correct_opt['id'] === $selected) ? 1 : 0;
            if ($is_correct) {
                $score += (float) $q['points'];
            }
            db_execute($conn, 'INSERT INTO quiz_attempt_answers (attempt_id, question_id, selected_option_id, is_correct) VALUES (?, ?, ?, ?)', 'iiii', [$attempt_id, (int)$q['id'], $selected ?: null, $is_correct]);
        }

        $percentage = $max_score > 0 ? round(($score / $max_score) * 100, 2) : 0;
        $passed = $percentage >= (float) $quiz['pass_score'] ? 1 : 0;

        db_execute($conn, 'UPDATE quiz_attempts SET score=?, max_score=?, percentage=?, passed=? WHERE id=?', 'ddiii', [$score, $max_score, $percentage, $passed, $attempt_id]);

        if ($passed) {
            check_and_create_certificate($conn, $student_id, (int)$quiz['course_id']);
        }

        set_flash('success', 'Quiz submitted! Score: ' . $percentage . '%' . ($passed ? ' — Passed!' : ' — Not passed.'));
        redirect(BASE_URL . '/student/quiz-dashboard.php');

    case 'submit_assignment':
        $assignment_id = (int) ($_POST['assignment_id'] ?? 0);
        $assignment = db_fetch_one(
            $conn,
            'SELECT a.* FROM assignments a
             INNER JOIN enrollments e ON e.course_id = a.course_id AND e.student_id = ?
             WHERE a.id = ?',
            'ii',
            [$student_id, $assignment_id]
        );

        if (!$assignment) {
            set_flash('error', 'Invalid assignment.');
            redirect(BASE_URL . '/student/assignments.php');
        }

        $file_path = null;
        $original = null;
        if (!empty($_FILES['submission_file']['name'])) {
            $up = upload_file($_FILES['submission_file'], UPLOAD_ASSIGNMENTS, ['pdf', 'doc', 'docx', 'zip', 'txt', 'jpg', 'png']);
            if (!$up['success']) {
                set_flash('error', $up['error']);
                redirect(BASE_URL . '/student/assignments.php');
            }
            $file_path = $up['path'];
            $original = $up['filename'];
        }

        $exists = db_fetch_one($conn, 'SELECT id FROM assignment_submissions WHERE assignment_id = ? AND student_id = ?', 'ii', [$assignment_id, $student_id]);
        if ($exists) {
            db_execute($conn, 'UPDATE assignment_submissions SET file_path=?, original_filename=?, submitted_at=NOW(), status=? WHERE id=?', 'sssi', [$file_path, $original, 'pending', (int)$exists['id']]);
        } else {
            db_execute($conn, 'INSERT INTO assignment_submissions (assignment_id, student_id, file_path, original_filename) VALUES (?, ?, ?, ?)', 'iiss', [$assignment_id, $student_id, $file_path, $original]);
        }

        set_flash('success', 'Assignment submitted successfully.');
        redirect(BASE_URL . '/student/assignments.php');

    default:
        redirect(BASE_URL . '/student/dashboard.php');
}
