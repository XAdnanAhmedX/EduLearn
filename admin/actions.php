<?php
/**
 * Admin action handler - categories, courses, teachers, certificates.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'create_category':
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($name !== '') {
            db_execute($conn, 'INSERT INTO categories (name, description) VALUES (?, ?)', 'ss', [$name, $desc]);
            set_flash('success', 'Category created successfully.');
        }
        redirect(BASE_URL . '/admin/categories.php');

    case 'edit_category':
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($id && $name !== '') {
            db_execute($conn, 'UPDATE categories SET name = ?, description = ? WHERE id = ?', 'ssi', [$name, $desc, $id]);
            set_flash('success', 'Category updated.');
        }
        redirect(BASE_URL . '/admin/categories.php');

    case 'delete_category':
        $id = (int) ($_POST['id'] ?? 0);
        if ($id) {
            db_execute($conn, 'DELETE FROM categories WHERE id = ?', 'i', [$id]);
            set_flash('success', 'Category deleted.');
        }
        redirect(BASE_URL . '/admin/categories.php');

    case 'create_course':
    case 'update_course':
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $category_id = (int) ($_POST['category_id'] ?? 0);
        $teacher_id = (int) ($_POST['teacher_id'] ?? 0) ?: null;
        $level = $_POST['level'] ?? 'beginner';
        $price = (float) ($_POST['price'] ?? 0);
        $duration = trim($_POST['duration'] ?? '');
        $short_desc = trim($_POST['short_description'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'draft';

        $thumbnail = null;
        if (!empty($_FILES['thumbnail']['name'])) {
            $up = upload_file($_FILES['thumbnail'], UPLOAD_THUMBNAILS, ['jpg', 'jpeg', 'png', 'webp'], 5242880);
            if ($up['success']) {
                $thumbnail = $up['path'];
            }
        }

        if ($title && $category_id) {
            if ($action === 'create_course') {
                if ($teacher_id > 0) {
                    db_execute(
                        $conn,
                        'INSERT INTO courses (category_id, teacher_id, title, short_description, description, level, price, duration, thumbnail, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        'iissssdsss',
                        [$category_id, $teacher_id, $title, $short_desc, $description, $level, $price, $duration, $thumbnail, $status]
                    );
                } else {
                    db_execute(
                        $conn,
                        'INSERT INTO courses (category_id, title, short_description, description, level, price, duration, thumbnail, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        'issssdsss',
                        [$category_id, $title, $short_desc, $description, $level, $price, $duration, $thumbnail, $status]
                    );
                }
                set_flash('success', 'Course created successfully.');
            } else {
                if ($thumbnail) {
                    db_execute(
                        $conn,
                        'UPDATE courses SET category_id=?, teacher_id=?, title=?, short_description=?, description=?, level=?, price=?, duration=?, thumbnail=?, status=? WHERE id=?',
                        'iissssdsssi',
                        [$category_id, $teacher_id, $title, $short_desc, $description, $level, $price, $duration, $thumbnail, $status, $id]
                    );
                } else {
                    db_execute(
                        $conn,
                        'UPDATE courses SET category_id=?, teacher_id=?, title=?, short_description=?, description=?, level=?, price=?, duration=?, status=? WHERE id=?',
                        'iissssdsi',
                        [$category_id, $teacher_id, $title, $short_desc, $description, $level, $price, $duration, $status, $id]
                    );
                }
                set_flash('success', 'Course updated.');
            }
        }
        redirect(BASE_URL . '/admin/manage-courses.php');

    case 'delete_course':
        $id = (int) ($_POST['id'] ?? 0);
        if ($id) {
            db_execute($conn, 'DELETE FROM courses WHERE id = ?', 'i', [$id]);
            set_flash('success', 'Course deleted.');
        }
        redirect(BASE_URL . '/admin/manage-courses.php');

    case 'approve_teacher':
        $request_id = (int) ($_POST['request_id'] ?? 0);
        $req = db_fetch_one($conn, 'SELECT user_id FROM teacher_requests WHERE id = ? AND status = ?', 'is', [$request_id, 'pending']);
        if ($req) {
            db_execute($conn, 'UPDATE teacher_requests SET status = ?, reviewed_at = NOW() WHERE id = ?', 'si', ['approved', $request_id]);
            db_execute($conn, 'UPDATE users SET status = ? WHERE id = ?', 'si', ['active', (int)$req['user_id']]);
            set_flash('success', 'Instructor approved.');
        }
        redirect(BASE_URL . '/admin/approvals.php');

    case 'reject_teacher':
        $request_id = (int) ($_POST['request_id'] ?? 0);
        $req = db_fetch_one($conn, 'SELECT user_id FROM teacher_requests WHERE id = ?', 'i', [$request_id]);
        if ($req) {
            db_execute($conn, 'UPDATE teacher_requests SET status = ?, reviewed_at = NOW() WHERE id = ?', 'si', ['rejected', $request_id]);
            db_execute($conn, 'UPDATE users SET status = ? WHERE id = ?', 'si', ['inactive', (int)$req['user_id']]);
            set_flash('success', 'Instructor request rejected.');
        }
        redirect(BASE_URL . '/admin/approvals.php');

    case 'issue_certificate':
        $cert_id = (int) ($_POST['certificate_id'] ?? 0);
        $c = db_fetch_one($conn, 'SELECT student_id, course_id FROM certificates WHERE id = ?', 'i', [$cert_id]);
        if ($c) {
            db_execute($conn, 'UPDATE certificates SET status = ? WHERE id = ?', 'si', ['issued', $cert_id]);
            set_flash('success', 'Certificate issued successfully.');
        } else {
            set_flash('error', 'Certificate not found.');
        }
        redirect(BASE_URL . '/admin/certificates.php');

    case 'generate_certificate':
        $student_id = (int) ($_POST['student_id'] ?? 0);
        $course_id = (int) ($_POST['course_id'] ?? 0);
        if ($student_id && $course_id) {
            // Allow admin to create or issue certificates directly when student progress is complete.
            $en = db_fetch_one($conn, 'SELECT progress FROM enrollments WHERE student_id = ? AND course_id = ?', 'ii', [$student_id, $course_id]);
            if ($en && (float)$en['progress'] >= 100.0) {
                check_and_create_certificate($conn, $student_id, $course_id);
                db_execute($conn, 'UPDATE certificates SET status = ? WHERE student_id = ? AND course_id = ?', 'sii', ['issued', $student_id, $course_id]);
                set_flash('success', 'Certificate generated and issued.');
            } else {
                set_flash('error', 'Cannot generate certificate: student progress is incomplete.');
            }
        }
        redirect(BASE_URL . '/admin/certificates.php');

    default:
        redirect(BASE_URL . '/admin/dashboard.php');
}
