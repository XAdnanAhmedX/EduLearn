<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$user = current_user();
$users = db_fetch_all($conn, 'SELECT id, name, email, role, status, created_at FROM users ORDER BY created_at DESC');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Users - Admin</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'System Administrator'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo admin_sidebar('users'); ?>
        <main class="main-content">
            <header class="mb-20"><h1>All Users</h1></header>
            <div class="card list-container">
                <div class="list-item" style="background:#f8fafc;font-weight:700;">
                    <span>Name</span><span>Email</span><span>Role</span><span>Status</span><span>Joined</span>
                </div>
                <?php foreach ($users as $u): ?>
                <div class="list-item">
                    <span style="font-weight:600;"><?php echo e($u['name']); ?></span>
                    <span class="stat-label"><?php echo e($u['email']); ?></span>
                    <span><?php echo ucfirst(e($u['role'])); ?></span>
                    <span><?php echo ucfirst(e($u['status'])); ?></span>
                    <span class="stat-label"><?php echo date('M d, Y', strtotime($u['created_at'])); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
