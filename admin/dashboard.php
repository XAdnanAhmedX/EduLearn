<?php
/**
 * Admin dashboard - platform overview with live stats.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$user = current_user();
$stats = admin_stats($conn);

$pending_teachers = db_fetch_all(
    $conn,
    'SELECT tr.id, tr.expertise, tr.created_at, u.name, u.email
     FROM teacher_requests tr
     INNER JOIN users u ON u.id = tr.user_id
     WHERE tr.status = ?
     ORDER BY tr.created_at DESC LIMIT 5',
    's',
    ['pending']
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal - EduLearn</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar">
        <div class="container nav-content">
            <a href="../index.html" class="logo">
                <div class="logo-box"><i data-lucide="graduation-cap"></i></div>
                <span>EduLearn</span>
            </a>
            <?php echo nav_user_block($user, 'System Administrator'); ?>
        </div>
    </nav>

    <div class="container dashboard-container">
        <?php echo admin_sidebar('dashboard'); ?>

        <main class="main-content">
            <?php echo display_flash(); ?>
            <header class="mb-20">
                <h1>Platform Overview</h1>
                <p class="stat-label">Welcome back! Here is what's happening on your platform today.</p>
            </header>

            <div class="stats-grid">
                <div class="card stat-card">
                    <div class="stat-icon" style="background: #eff6ff; color: #2563eb;"><i data-lucide="users"></i></div>
                    <div class="stat-value"><?php echo $stats['users']; ?></div>
                    <div class="stat-label">Total Active Users</div>
                </div>
                <div class="card stat-card">
                    <div class="stat-icon" style="background: #f0fdf4; color: #10b981;"><i data-lucide="book-open"></i></div>
                    <div class="stat-value"><?php echo $stats['courses']; ?></div>
                    <div class="stat-label">Published Courses</div>
                </div>
                <div class="card stat-card">
                    <div class="stat-icon" style="background: #fffbeb; color: #f59e0b;"><i data-lucide="user-plus"></i></div>
                    <div class="stat-value"><?php echo $stats['pending']; ?></div>
                    <div class="stat-label">Pending Instructors</div>
                </div>
                <div class="card stat-card">
                    <div class="stat-icon" style="background: #fef2f2; color: #ef4444;"><i data-lucide="clipboard-list"></i></div>
                    <div class="stat-value"><?php echo $stats['enrollments']; ?></div>
                    <div class="stat-label">Total Enrollments</div>
                </div>
            </div>

            <section class="card list-container">
                <div class="list-item" style="background: #f8fafc; font-weight: 700;">
                    <span>Pending Instructor Applications</span>
                    <a href="approvals.php" class="btn btn-outline" style="font-size: 0.8rem;">View All</a>
                </div>
                <?php if (empty($pending_teachers)): ?>
                    <div class="list-item"><span class="stat-label">No pending applications.</span></div>
                <?php else: ?>
                    <?php foreach ($pending_teachers as $t): ?>
                    <div class="list-item">
                        <div>
                            <div style="font-weight: 600;"><?php echo e($t['name']); ?></div>
                            <div class="stat-label"><?php echo e($t['expertise']); ?> • Applied <?php echo date('M d, Y', strtotime($t['created_at'])); ?></div>
                        </div>
                        <div style="display: flex; gap: 10px;">
                            <form method="POST" action="actions.php" style="display:inline;">
                                <input type="hidden" name="action" value="approve_teacher">
                                <input type="hidden" name="request_id" value="<?php echo (int)$t['id']; ?>">
                                <button type="submit" class="btn btn-primary">Approve</button>
                            </form>
                            <form method="POST" action="actions.php" style="display:inline;">
                                <input type="hidden" name="action" value="reject_teacher">
                                <input type="hidden" name="request_id" value="<?php echo (int)$t['id']; ?>">
                                <button type="submit" class="btn btn-outline btn-danger">Reject</button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
