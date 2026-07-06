<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$user = current_user();
$requests = db_fetch_all(
    $conn,
    'SELECT tr.*, u.name, u.email FROM teacher_requests tr
     INNER JOIN users u ON u.id = tr.user_id WHERE tr.status = ? ORDER BY tr.created_at DESC',
    's',
    ['pending']
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Instructor Approvals - Admin</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'System Administrator'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo admin_sidebar('approvals'); ?>
        <main class="main-content">
            <?php echo display_flash(); ?>
            <header class="mb-20"><h1>Instructor Approvals</h1><p class="stat-label">Review and approve new instructor applications.</p></header>
            <div class="card list-container">
                <div class="list-item" style="background: #f8fafc; font-weight: 700;">
                    <span>Instructor</span><span>Expertise</span><span>Applied Date</span><span>Action</span>
                </div>
                <?php if (empty($requests)): ?>
                    <div class="list-item"><span class="stat-label">No pending applications.</span></div>
                <?php else: ?>
                    <?php foreach ($requests as $r): ?>
                    <div class="list-item">
                        <div><div style="font-weight: 600;"><?php echo e($r['name']); ?></div><div class="stat-label"><?php echo e($r['email']); ?></div></div>
                        <div class="stat-label"><?php echo e($r['expertise']); ?> (<?php echo (int)$r['experience_years']; ?> yrs)</div>
                        <div class="stat-label"><?php echo date('M d, Y', strtotime($r['created_at'])); ?></div>
                        <div style="display:flex;gap:10px;">
                            <form method="POST" action="actions.php"><input type="hidden" name="action" value="approve_teacher"><input type="hidden" name="request_id" value="<?php echo (int)$r['id']; ?>"><button class="btn btn-primary">Approve</button></form>
                            <form method="POST" action="actions.php"><input type="hidden" name="action" value="reject_teacher"><input type="hidden" name="request_id" value="<?php echo (int)$r['id']; ?>"><button class="btn btn-outline btn-danger">Reject</button></form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
