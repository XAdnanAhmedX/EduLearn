<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$user = current_user();
$pending = db_fetch_all($conn, "SELECT * FROM certificates WHERE status = 'pending' ORDER BY created_at DESC");
$issued = db_fetch_all($conn, "SELECT * FROM certificates WHERE status = 'issued' ORDER BY created_at DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Certificate Management - Admin</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'System Administrator'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo admin_sidebar('certificates'); ?>
        <main class="main-content">
            <?php echo display_flash(); ?>
            <header class="mb-20"><h1>Certificate Management</h1><p class="stat-label">Issue certificates to successful students.</p></header>
            <section class="mb-20">
                <h2 class="mb-20">Pending Certificate Issuance</h2>
                <div class="card list-container">
                    <div class="list-item" style="background: #f8fafc; font-weight: 700;">
                        <span>Student</span><span>Course</span><span>Completed</span><span>Action</span>
                    </div>
                    <?php if (empty($pending)): ?>
                        <div class="list-item"><span class="stat-label">No pending certificates.</span></div>
                    <?php else: ?>
                        <?php foreach ($pending as $c): ?>
                        <div class="list-item">
                            <div style="font-weight:600;"><?php echo e($c['student_name']); ?></div>
                            <div class="stat-label"><?php echo e($c['course_name']); ?></div>
                            <div class="stat-label"><?php echo e($c['completion_date']); ?></div>
                            <form method="POST" action="actions.php">
                                <input type="hidden" name="action" value="issue_certificate">
                                <input type="hidden" name="certificate_id" value="<?php echo (int)$c['id']; ?>">
                                <button class="btn btn-primary btn-sm">Issue Certificate</button>
                            </form>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
            <section>
                <h2 class="mb-20">Recently Issued</h2>
                <div class="card list-container">
                    <?php foreach ($issued as $c): ?>
                    <div class="list-item">
                        <span><?php echo e($c['student_name']); ?></span>
                        <span class="stat-label"><?php echo e($c['course_name']); ?></span>
                        <span class="stat-label"><?php echo e($c['certificate_code']); ?></span>
                        <span style="color:var(--success-green);font-weight:700;">ISSUED</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
