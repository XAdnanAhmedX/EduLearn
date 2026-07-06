<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('teacher');

$user = current_user();
$stats = teacher_stats($conn, $user['id']);

$recent_subs = db_fetch_all(
    $conn,
    'SELECT s.*, u.name AS student_name, a.title AS assignment_title
     FROM assignment_submissions s
     INNER JOIN assignments a ON a.id = s.assignment_id
     INNER JOIN courses c ON c.id = a.course_id
     INNER JOIN users u ON u.id = s.student_id
     WHERE c.teacher_id = ?
     ORDER BY s.submitted_at DESC LIMIT 5',
    'i',
    [$user['id']]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Instructor Portal - EduLearn</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'Verified Instructor'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo teacher_sidebar('dashboard'); ?>
        <main class="main-content">
            <?php echo display_flash(); ?>
            <header class="flex-between mb-20"><div><h1>Instructor Overview</h1><p class="stat-label">Manage your students and assigned course content.</p></div></header>
            <div class="stats-grid">
                <div class="card stat-card"><div class="stat-icon" style="background:#eff6ff;color:#2563eb;"><i data-lucide="users"></i></div><div class="stat-value"><?php echo $stats['students']; ?></div><div class="stat-label">Total Enrolled Students</div></div>
                <div class="card stat-card"><div class="stat-icon" style="background:#f0fdf4;color:#10b981;"><i data-lucide="book"></i></div><div class="stat-value"><?php echo $stats['courses']; ?></div><div class="stat-label">Active Courses</div></div>
                <div class="card stat-card"><div class="stat-icon" style="background:#fffbeb;color:#f59e0b;"><i data-lucide="file-text"></i></div><div class="stat-value"><?php echo $stats['submissions']; ?></div><div class="stat-label">Total Submissions</div></div>
            </div>
            <section>
                <h2 class="mb-20">Recent Submissions to Grade</h2>
                <div class="card list-container">
                    <div class="list-item" style="background:#f8fafc;font-weight:700;"><span>Student</span><span>Assignment</span><span>Status</span><span>Action</span></div>
                    <?php if (empty($recent_subs)): ?>
                        <div class="list-item"><span class="stat-label">No submissions yet.</span></div>
                    <?php else: ?>
                        <?php foreach ($recent_subs as $s): ?>
                        <div class="list-item">
                            <div style="font-weight:600;"><?php echo e($s['student_name']); ?></div>
                            <div class="stat-label"><?php echo e($s['assignment_title']); ?></div>
                            <span style="padding:4px 10px;background:<?php echo $s['status']==='graded'?'#f0fdf4':'#fffbeb'; ?>;color:<?php echo $s['status']==='graded'?'#15803d':'#b45309'; ?>;border-radius:20px;font-size:0.75rem;font-weight:700;"><?php echo strtoupper(e($s['status'])); ?></span>
                            <a href="grading.php?id=<?php echo (int)$s['id']; ?>" class="btn btn-outline" style="font-size:0.8rem;">Grade Now</a>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
