<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$user = current_user();
$student_id = $user['id'];

$available = db_fetch_all(
    $conn,
    'SELECT q.*, c.title AS course_title
     FROM quizzes q
     INNER JOIN courses c ON c.id = q.course_id
     INNER JOIN enrollments e ON e.course_id = c.id AND e.student_id = ?
     ORDER BY q.created_at DESC',
    'i',
    [$student_id]
);

$attempts = db_fetch_all(
    $conn,
    'SELECT qa.*, q.title AS quiz_title, c.title AS course_title
     FROM quiz_attempts qa
     INNER JOIN quizzes q ON q.id = qa.quiz_id
     INNER JOIN courses c ON c.id = q.course_id
     WHERE qa.student_id = ?
     ORDER BY qa.submitted_at DESC LIMIT 10',
    'i',
    [$student_id]
);

$upcoming = count($available);
$completed = count_where($conn, 'quiz_attempts', 'student_id = ?', 'i', [$student_id]);
$passed = count_where($conn, 'quiz_attempts', 'student_id = ? AND passed = 1', 'i', [$student_id]);

$avg_row = db_fetch_one($conn, 'SELECT AVG(percentage) AS avg_score FROM quiz_attempts WHERE student_id = ?', 'i', [$student_id]);
$avg = round((float)($avg_row['avg_score'] ?? 0), 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Quiz Dashboard - EduLearn</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="dashboard.php" class="logo"><i data-lucide="chevron-left"></i><span>Back to Dashboard</span></a>
        <div style="font-weight:700;">Quiz Dashboard</div><div></div>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo student_sidebar('quiz'); ?>
        <main class="main-content">
            <?php echo display_flash(); ?>
            <header class="mb-20"><h1>Quiz Center</h1><p class="stat-label">Attend quizzes and review your scores.</p></header>
            <div class="stats-grid">
                <div class="card stat-card"><div class="stat-icon" style="background:#eff6ff;color:#2563eb;"><i data-lucide="clock"></i></div><div class="stat-value"><?php echo $upcoming; ?></div><div class="stat-label">Available Quizzes</div></div>
                <div class="card stat-card"><div class="stat-icon" style="background:#f0fdf4;color:#10b981;"><i data-lucide="check-circle"></i></div><div class="stat-value"><?php echo $completed; ?></div><div class="stat-label">Attempts</div></div>
                <div class="card stat-card"><div class="stat-icon" style="background:#fffbeb;color:#f59e0b;"><i data-lucide="percent"></i></div><div class="stat-value"><?php echo $avg; ?>%</div><div class="stat-label">Average Score</div></div>
                <div class="card stat-card"><div class="stat-icon" style="background:#faf5ff;color:#7c3aed;"><i data-lucide="award"></i></div><div class="stat-value"><?php echo $passed; ?></div><div class="stat-label">Passed Quizzes</div></div>
            </div>
            <section class="mb-20">
                <h2 class="mb-20">Available Quizzes</h2>
                <div class="card list-container">
                    <?php if (empty($available)): ?>
                        <div class="list-item"><span class="stat-label">No quizzes available in your enrolled courses.</span></div>
                    <?php else: ?>
                        <?php foreach ($available as $q): ?>
                        <div class="list-item">
                            <div><div style="font-weight:600;"><?php echo e($q['title']); ?></div><div class="stat-label"><?php echo e($q['course_title']); ?> • <?php echo (int)$q['time_limit_minutes']; ?> mins • Pass: <?php echo (float)$q['pass_score']; ?>%</div></div>
                            <a href="quiz-attempt.php?quiz_id=<?php echo (int)$q['id']; ?>" class="btn btn-primary">Attend Quiz</a>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
            <section>
                <h2 class="mb-20">Recent Quiz Activity</h2>
                <div class="card list-container">
                    <div class="list-item" style="background:#f8fafc;font-weight:700;"><span>Quiz</span><span>Date</span><span>Status</span><span>Score</span></div>
                    <?php foreach ($attempts as $a): ?>
                    <div class="list-item">
                        <div><div style="font-weight:600;"><?php echo e($a['quiz_title']); ?></div><div class="stat-label"><?php echo e($a['course_title']); ?></div></div>
                        <div class="stat-label"><?php echo date('M d, Y', strtotime($a['submitted_at'])); ?></div>
                        <span style="color:<?php echo $a['passed']?'var(--success-green)':'var(--warning-yellow)'; ?>;font-weight:700;"><?php echo $a['passed']?'Passed':'Failed'; ?></span>
                        <span><?php echo number_format((float)$a['percentage'], 0); ?>%</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
