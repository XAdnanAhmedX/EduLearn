<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$user = current_user();
$courses = db_fetch_all(
    $conn,
    'SELECT c.*, cat.name AS category_name, u.name AS teacher_name
     FROM courses c
     LEFT JOIN categories cat ON cat.id = c.category_id
     LEFT JOIN users u ON u.id = c.teacher_id
     ORDER BY c.created_at DESC'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courses - Admin Portal</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar">
        <div class="container nav-content">
            <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
            <?php echo nav_user_block($user, 'System Administrator'); ?>
        </div>
    </nav>
    <div class="container dashboard-container">
        <?php echo admin_sidebar('manage-courses'); ?>
        <main class="main-content">
            <?php echo display_flash(); ?>
            <header class="flex-between mb-20">
                <h1>Manage Courses</h1>
                <a href="create-course.php" class="btn btn-primary"><i data-lucide="plus"></i> Create New Course</a>
            </header>
            <div class="card list-container">
                <div class="list-item" style="background: #f8fafc; font-weight: 700;">
                    <span>Course Name</span><span>Instructor</span><span>Status</span><span>Action</span>
                </div>
                <?php if (empty($courses)): ?>
                    <div class="list-item"><span class="stat-label">No courses yet.</span></div>
                <?php else: ?>
                    <?php foreach ($courses as $c): ?>
                    <div class="list-item">
                        <div>
                            <div style="font-weight: 600;"><?php echo e($c['title']); ?></div>
                            <div class="stat-label"><?php echo e($c['category_name']); ?></div>
                        </div>
                        <div class="stat-label"><?php echo e($c['teacher_name'] ?? 'Unassigned'); ?></div>
                        <span style="color: <?php echo $c['status']==='published'?'var(--success-green)':'var(--warning-yellow)'; ?>; font-weight: 700;"><?php echo strtoupper(e($c['status'])); ?></span>
                        <div style="display: flex; gap: 10px;">
                            <a href="edit-course.php?id=<?php echo (int)$c['id']; ?>" class="btn btn-outline" style="font-size: 0.8rem;">Edit</a>
                            <form method="POST" action="actions.php" onsubmit="return confirm('Delete this course?');">
                                <input type="hidden" name="action" value="delete_course">
                                <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                <button type="submit" class="btn btn-outline btn-danger" style="font-size: 0.8rem;">Delete</button>
                            </form>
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
