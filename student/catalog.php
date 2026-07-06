<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$user = current_user();
$search = trim($_GET['q'] ?? '');

$sql = "SELECT c.*, cat.name AS category_name,
        (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) AS student_count,
        (SELECT id FROM enrollments WHERE course_id = c.id AND student_id = ?) AS enrolled
        FROM courses c
        LEFT JOIN categories cat ON cat.id = c.category_id
        WHERE c.status = 'published'";
$params = [$user['id']];
$types = 'i';

if ($search !== '') {
    $sql .= ' AND (c.title LIKE ? OR c.description LIKE ? OR cat.name LIKE ?)';
    $like = '%' . $search . '%';
    $params = array_merge($params, [$like, $like, $like]);
    $types .= 'sss';
}
$sql .= ' ORDER BY c.created_at DESC';

$courses = db_fetch_all($conn, $sql, $types, $params);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Course Catalog - EduLearn</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'Student Account'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo student_sidebar('catalog'); ?>
        <main class="main-content">
            <?php echo display_flash(); ?>
            <header class="mb-20"><h1>Explore Courses</h1><p class="stat-label">Find the perfect course to upgrade your skills.</p></header>
            <form method="GET" class="flex-between mb-20" style="gap:20px;">
                <div class="card flex-between" style="flex:1;padding:12px 20px;gap:15px;">
                    <i data-lucide="search" class="stat-label"></i>
                    <input type="text" name="q" value="<?php echo e($search); ?>" placeholder="Search courses or categories..." style="border:none;outline:none;width:100%;font-size:1rem;">
                </div>
                <button type="submit" class="btn btn-outline">Search</button>
            </form>
            <div class="course-grid">
                <?php if (empty($courses)): ?>
                    <div class="card"><p class="stat-label">No published courses found.</p></div>
                <?php else: ?>
                    <?php foreach ($courses as $c): ?>
                    <div class="card course-card">
                        <img src="<?php echo $c['thumbnail'] ? '../uploads/thumbnails/'.e($c['thumbnail']) : 'https://images.unsplash.com/photo-1666875753105-c63a6f3bdc86?w=400'; ?>" class="course-thumb" alt="Course">
                        <div class="course-info">
                            <span class="category-tag"><?php echo e($c['category_name']); ?></span>
                            <h3 class="mb-20"><?php echo e($c['title']); ?></h3>
                            <p class="stat-label mb-20"><?php echo e($c['short_description'] ?: $c['description']); ?></p>
                            <div class="flex-between mb-20"><div class="stat-label"><?php echo (int)$c['student_count']; ?> Students</div></div>
                            <?php if ($c['enrolled']): ?>
                                <a href="course-viewer.php?course_id=<?php echo (int)$c['id']; ?>" class="btn btn-outline btn-full">Go to Course</a>
                            <?php else: ?>
                                <form method="POST" action="actions.php"><input type="hidden" name="action" value="enroll"><input type="hidden" name="course_id" value="<?php echo (int)$c['id']; ?>"><button type="submit" class="btn btn-primary btn-full">Enroll Now</button></form>
                            <?php endif; ?>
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
