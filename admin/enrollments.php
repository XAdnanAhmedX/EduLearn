<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$user = current_user();
$enrollments = db_fetch_all(
    $conn,
    'SELECT e.*, u.name AS student_name, c.title AS course_title
     FROM enrollments e
     INNER JOIN users u ON u.id = e.student_id
     INNER JOIN courses c ON c.id = e.course_id
     ORDER BY e.enrolled_at DESC'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Enrollments - Admin</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'System Administrator'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo admin_sidebar('enrollments'); ?>
        <main class="main-content">
            <header class="mb-20"><h1>All Enrollments</h1></header>
            <div class="card list-container">
                <div class="list-item" style="background:#f8fafc;font-weight:700;">
                    <span>Student</span><span>Course</span><span>Progress</span><span>Enrolled</span>
                </div>
                <?php if (empty($enrollments)): ?>
                    <div class="list-item"><span class="stat-label">No enrollments yet.</span></div>
                <?php else: ?>
                    <?php foreach ($enrollments as $e): ?>
                    <div class="list-item">
                        <span style="font-weight:600;"><?php echo e($e['student_name']); ?></span>
                        <span class="stat-label"><?php echo e($e['course_title']); ?></span>
                        <span><?php echo number_format((float)$e['progress'], 0); ?>%</span>
                        <span class="stat-label"><?php echo date('M d, Y', strtotime($e['enrolled_at'])); ?></span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
