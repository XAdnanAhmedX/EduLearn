<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$user = current_user();
$courses = db_fetch_all(
    $conn,
    'SELECT c.*, e.progress, cat.name AS category_name
     FROM enrollments e
     INNER JOIN courses c ON c.id = e.course_id
     LEFT JOIN categories cat ON cat.id = c.category_id
     WHERE e.student_id = ? ORDER BY e.enrolled_at DESC',
    'i',
    [$user['id']]
);
$count = count($courses);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Courses - EduLearn</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'Student Account'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo student_sidebar('my-courses'); ?>
        <main class="main-content">
            <header class="mb-20"><h1>My Learning Library</h1><p class="stat-label">You are currently enrolled in <?php echo $count; ?> course<?php echo $count!==1?'s':''; ?>.</p></header>
            <div class="course-grid">
                <?php if (empty($courses)): ?>
                    <div class="card"><p class="stat-label">No courses yet. <a href="catalog.php">Browse catalog</a></p></div>
                <?php else: ?>
                    <?php foreach ($courses as $c): ?>
                    <div class="card course-card">
                        <img src="<?php echo $c['thumbnail'] ? '../uploads/thumbnails/'.e($c['thumbnail']) : 'https://images.unsplash.com/photo-1516116216624-53e697fedbea?w=400'; ?>" class="course-thumb" alt="Course">
                        <div class="course-info">
                            <span class="category-tag"><?php echo e($c['category_name']); ?></span>
                            <h3 class="mb-20"><?php echo e($c['title']); ?></h3>
                            <div class="progress-container"><div class="progress-bar" style="width:<?php echo (float)$c['progress']; ?>%;"></div></div>
                            <div class="flex-between stat-label mb-20"><span><?php echo number_format((float)$c['progress'], 0); ?>% Complete</span></div>
                            <a href="course-viewer.php?course_id=<?php echo (int)$c['id']; ?>" class="btn btn-primary btn-full">Continue Learning</a>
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
