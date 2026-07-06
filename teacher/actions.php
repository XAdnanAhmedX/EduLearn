<?php
/**
 * Teacher action handler - courses, lessons, quizzes, assignments, grading.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('teacher');

$user = current_user();
$teacher_id = $user['id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/teacher/dashboard.php');
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'create_course':
        set_flash('error', 'Only administrators can create courses. Please ask an admin to create and assign courses.');
        redirect(BASE_URL . '/teacher/courses.php');

    case 'update_course':
        $id = (int) ($_POST['id'] ?? 0);
        $course = db_fetch_one($conn, 'SELECT id FROM courses WHERE id = ? AND teacher_id = ?', 'ii', [$id, $teacher_id]);
        if ($course) {
            db_execute(
                $conn,
                'UPDATE courses SET title = ?, description = ?, level = ? WHERE id = ? AND teacher_id = ?',
                'sssii',
                [trim($_POST['title'] ?? ''), trim($_POST['description'] ?? ''), $_POST['level'] ?? 'beginner', $id, $teacher_id]
            );
            set_flash('success', 'Course updated.');
        }
        redirect(BASE_URL . '/teacher/courses.php');

    case 'delete_course':
        set_flash('error', 'Only administrators can delete courses.');
        redirect(BASE_URL . '/teacher/courses.php');

    case 'upload_lesson':
        $course_id = (int) ($_POST['course_id'] ?? 0);
        $course = db_fetch_one($conn, 'SELECT id FROM courses WHERE id = ? AND teacher_id = ?', 'ii', [$course_id, $teacher_id]);
        if (!$course) {
            set_flash('error', 'Invalid course.');
            redirect(BASE_URL . '/teacher/upload.php');
        }

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $lesson_type = $_POST['lesson_type'] ?? 'video';
        $video_path = null;
        $pdf_path = null;
        $youtube_url = null;

        if ($lesson_type === 'video' && !empty($_FILES['file']['name'])) {
            $up = upload_file($_FILES['file'], UPLOAD_VIDEOS, ['mp4', 'webm', 'ogg']);
            if ($up['success']) {
                $video_path = $up['path'];
            } else {
                set_flash('error', $up['error']);
                redirect(BASE_URL . '/teacher/upload.php');
            }
        } elseif ($lesson_type === 'youtube' && !empty($_POST['youtube_url'])) {
            $youtube_url = trim($_POST['youtube_url']);
            if (!filter_var($youtube_url, FILTER_VALIDATE_URL)) {
                set_flash('error', 'Invalid YouTube URL format.');
                redirect(BASE_URL . '/teacher/upload.php');
            }
        } elseif ($lesson_type === 'pdf' && !empty($_FILES['file']['name'])) {
            $up = upload_file($_FILES['file'], UPLOAD_PDFS, ['pdf']);
            if ($up['success']) {
                $pdf_path = $up['path'];
            } else {
                set_flash('error', $up['error']);
                redirect(BASE_URL . '/teacher/upload.php');
            }
        }

        $sort = count_course_lessons($conn, $course_id) + 1;
        db_execute(
            $conn,
            'INSERT INTO lessons (course_id, title, description, lesson_type, video_path, pdf_path, youtube_url, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'issssssi',
            [$course_id, $title, $description, $lesson_type, $video_path, $pdf_path, $youtube_url, $sort]
        );
        set_flash('success', 'Lesson uploaded successfully.');
        redirect(BASE_URL . '/teacher/upload.php');

    case 'create_quiz':
        $course_id = (int) ($_POST['course_id'] ?? 0);
        $course = db_fetch_one($conn, 'SELECT id FROM courses WHERE id = ? AND teacher_id = ?', 'ii', [$course_id, $teacher_id]);
        if (!$course) {
            set_flash('error', 'Invalid course.');
            redirect(BASE_URL . '/teacher/create-quiz.php');
        }

        $title = trim($_POST['quiz_title'] ?? '');
        $pass_score = (float) ($_POST['pass_score'] ?? 70);
        $time_limit = (int) ($_POST['time_limit'] ?? 15);

        db_execute(
            $conn,
            'INSERT INTO quizzes (course_id, teacher_id, title, pass_score, time_limit_minutes) VALUES (?, ?, ?, ?, ?)',
            'iisdi',
            [$course_id, $teacher_id, $title, $pass_score, $time_limit]
        );
        $quiz_id = db_last_id($conn);

        // Process questions from form arrays
        $questions = $_POST['questions'] ?? [];
        $options = $_POST['options'] ?? [];
        $correct = $_POST['correct'] ?? [];

        $q_order = 0;
        foreach ($questions as $q_index => $q_text) {
            $q_text = trim($q_text);
            if ($q_text === '') continue;

            db_execute($conn, 'INSERT INTO quiz_questions (quiz_id, question_text, sort_order) VALUES (?, ?, ?)', 'isi', [$quiz_id, $q_text, $q_order]);
            $question_id = db_last_id($conn);

            if (isset($options[$q_index]) && is_array($options[$q_index])) {
                $o_order = 0;
                foreach ($options[$q_index] as $o_index => $opt_text) {
                    $opt_text = trim($opt_text);
                    if ($opt_text === '') continue;
                    $is_correct = (isset($correct[$q_index]) && (int)$correct[$q_index] === (int)$o_index) ? 1 : 0;
                    db_execute($conn, 'INSERT INTO quiz_options (question_id, option_text, is_correct, sort_order) VALUES (?, ?, ?, ?)', 'isii', [$question_id, $opt_text, $is_correct, $o_order]);
                    $o_order++;
                }
            }
            $q_order++;
        }

        set_flash('success', 'Quiz created successfully.');
        redirect(BASE_URL . '/teacher/create-quiz.php');

    case 'create_assignment':
        $course_id = (int) ($_POST['course_id'] ?? 0);
        $course = db_fetch_one($conn, 'SELECT id FROM courses WHERE id = ? AND teacher_id = ?', 'ii', [$course_id, $teacher_id]);
        if ($course) {
            db_execute(
                $conn,
                'INSERT INTO assignments (course_id, teacher_id, title, instructions, due_date, max_marks) VALUES (?, ?, ?, ?, ?, ?)',
                'iisssd',
                [$course_id, $teacher_id, trim($_POST['title'] ?? ''), trim($_POST['instructions'] ?? ''), $_POST['due_date'] ?: null, (float)($_POST['max_marks'] ?? 100)]
            );
            set_flash('success', 'Assignment created.');
        }
        redirect(BASE_URL . '/teacher/create-quiz.php?tab=assignment');

    case 'grade_submission':
        $sub_id = (int) ($_POST['submission_id'] ?? 0);
        $marks = (float) ($_POST['marks'] ?? 0);
        $feedback = trim($_POST['feedback'] ?? '');

        $sub = db_fetch_one(
            $conn,
            'SELECT s.id FROM assignment_submissions s
             INNER JOIN assignments a ON a.id = s.assignment_id
             INNER JOIN courses c ON c.id = a.course_id
             WHERE s.id = ? AND c.teacher_id = ?',
            'ii',
            [$sub_id, $teacher_id]
        );

        if ($sub) {
            db_execute(
                $conn,
                'UPDATE assignment_submissions SET marks = ?, feedback = ?, status = ? WHERE id = ?',
                'dssi',
                [$marks, $feedback, 'graded', $sub_id]
            );

            // Check certificate eligibility for student
            $info = db_fetch_one(
                $conn,
                'SELECT s.student_id, a.course_id FROM assignment_submissions s
                 INNER JOIN assignments a ON a.id = s.assignment_id WHERE s.id = ?',
                'i',
                [$sub_id]
            );
            if ($info) {
                check_and_create_certificate($conn, (int)$info['student_id'], (int)$info['course_id']);
            }

            set_flash('success', 'Submission graded.');
        }
        redirect(BASE_URL . '/teacher/grading.php');

    default:
        redirect(BASE_URL . '/teacher/dashboard.php');
}
