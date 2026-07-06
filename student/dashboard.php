<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$user = current_user();
$student_id = $user['id'];

$enrolled_count = count_where($conn, 'enrollments', 'student_id = ?', 'i', [$student_id]);
$cert_count = count_where($conn, 'certificates', "student_id = ? AND status = 'issued'", 'i', [$student_id]);

$my_courses = db_fetch_all(
    $conn,
    'SELECT c.*, e.progress, cat.name AS category_name
     FROM enrollments e
     INNER JOIN courses c ON c.id = e.course_id
     LEFT JOIN categories cat ON cat.id = c.category_id
     WHERE e.student_id = ? ORDER BY e.enrolled_at DESC LIMIT 3',
    'i',
    [$student_id]
);

$upcoming = db_fetch_all(
    $conn,
    'SELECT a.title, a.due_date, c.title AS course_title
     FROM assignments a
     INNER JOIN courses c ON c.id = a.course_id
     INNER JOIN enrollments e ON e.course_id = c.id AND e.student_id = ?
     WHERE a.due_date IS NOT NULL AND a.due_date >= CURDATE()
     ORDER BY a.due_date ASC LIMIT 5',
    'i',
    [$student_id]
);

$quizzes = db_fetch_all(
    $conn,
    'SELECT q.title, q.time_limit_minutes, c.title AS course_title
     FROM quizzes q
     INNER JOIN courses c ON c.id = q.course_id
     INNER JOIN enrollments e ON e.course_id = c.id AND e.student_id = ?
     LIMIT 5',
    'i',
    [$student_id]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Dashboard - EduLearn</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'Student Account'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo student_sidebar('dashboard'); ?>
        <main class="main-content">
            <?php echo display_flash(); ?>
            <header class="mb-20"><h1>Welcome back, <?php echo e(explode(' ', $user['name'])[0]); ?>! 👋</h1><p class="stat-label">Ready to continue your learning journey?</p></header>
            <div class="stats-grid">
                <div class="card stat-card"><div class="stat-icon" style="background:#eff6ff;color:#2563eb;"><i data-lucide="book-open"></i></div><div class="stat-value"><?php echo $enrolled_count; ?></div><div class="stat-label">Active Courses</div></div>
                <div class="card stat-card"><div class="stat-icon" style="background:#fffbeb;color:#f59e0b;"><i data-lucide="award"></i></div><div class="stat-value"><?php echo $cert_count; ?></div><div class="stat-label">Certificates</div></div>
            </div>

            <section class="mb-20">
                <div class="flex-between mb-20"><h2>Continue Learning</h2><a href="my-courses.php" class="stat-label" style="text-decoration:underline;">View All My Courses</a></div>
                <div class="course-grid">
                    <?php if (empty($my_courses)): ?>
                        <div class="card"><p class="stat-label">No enrolled courses. <a href="catalog.php">Browse catalog</a></p></div>
                    <?php else: ?>
                        <?php foreach ($my_courses as $c): ?>
                        <div class="card course-card">
                            <img src="<?php echo $c['thumbnail'] ? '../uploads/thumbnails/'.e($c['thumbnail']) : 'https://images.unsplash.com/photo-1675495277087-10598bf7bcd1?w=400'; ?>" class="course-thumb" alt="Course">
                            <div class="course-info">
                                <span class="category-tag"><?php echo e($c['category_name']); ?></span>
                                <h3 class="mb-20"><?php echo e($c['title']); ?></h3>
                                <div class="progress-container"><div class="progress-bar" style="width:<?php echo (float)$c['progress']; ?>%;"></div></div>
                                <div class="flex-between stat-label mb-20"><span><?php echo number_format((float)$c['progress'], 0); ?>% Complete</span></div>
                                <a href="course-viewer.php?course_id=<?php echo (int)$c['id']; ?>" class="btn btn-primary btn-full">Resume Course</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <?php if (!empty($quizzes)): ?>
            <section class="mb-20">
                <div class="flex-between mb-20"><h2>Quiz Center</h2><a href="quiz-dashboard.php" class="stat-label" style="text-decoration:underline;">Open Quiz Dashboard</a></div>
                <div class="card list-container">
                    <?php foreach ($quizzes as $q): ?>
                    <div class="list-item">
                        <div><div style="font-weight:600;"><?php echo e($q['title']); ?></div><div class="stat-label"><?php echo e($q['course_title']); ?> • <?php echo (int)$q['time_limit_minutes']; ?> mins</div></div>
                        <a href="quiz-dashboard.php" class="btn btn-primary">View Quizzes</a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <?php if (!empty($upcoming)): ?>
            <section>
                <h2 class="mb-20">Upcoming Deadlines</h2>
                <div class="card list-container">
                    <?php foreach ($upcoming as $a): ?>
                    <div class="list-item">
                        <div><div style="font-weight:600;"><?php echo e($a['title']); ?></div><div class="stat-label">Course: <?php echo e($a['course_title']); ?></div></div>
                        <div class="text-right"><div style="color:var(--error-red);font-weight:700;">Due <?php echo date('M d, Y', strtotime($a['due_date'])); ?></div></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
