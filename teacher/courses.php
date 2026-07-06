<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('teacher');

$user = current_user();
$courses = db_fetch_all(
    $conn,
    'SELECT c.*, cat.name AS category_name,
     (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) AS student_count
     FROM courses c
     LEFT JOIN categories cat ON cat.id = c.category_id
     WHERE c.teacher_id = ? ORDER BY c.created_at DESC',
    'i',
    [$user['id']]
);
$categories = db_fetch_all($conn, 'SELECT id, name FROM categories ORDER BY name');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Courses - Instructor</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'Verified Instructor'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo teacher_sidebar('courses'); ?>
        <main class="main-content">
            <?php echo display_flash(); ?>
            <header class="flex-between mb-20">
                <h1>Manage Your Courses</h1>
            </header>

            <div class="course-grid">
                <?php if (empty($courses)): ?>
                    <div class="card"><p class="stat-label">No courses yet. Ask an administrator to assign you a course.</p></div>
                <?php else: ?>
                    <?php foreach ($courses as $c): ?>
                    <div class="card course-card">
                        <img src="<?php echo $c['thumbnail'] ? '../uploads/thumbnails/'.e($c['thumbnail']) : 'https://images.unsplash.com/photo-1675495277087-10598bf7bcd1?w=400'; ?>" class="course-thumb" alt="Course">
                        <div class="course-info">
                            <span class="category-tag"><?php echo e($c['category_name']); ?></span>
                            <h3><?php echo e($c['title']); ?></h3>
                            <p class="stat-label mb-20"><?php echo (int)$c['student_count']; ?> Students Enrolled</p>
                            <div class="flex-between">
                                <button class="btn btn-outline" onclick="editCourse(<?php echo (int)$c['id']; ?>,'<?php echo e(addslashes($c['title'])); ?>','<?php echo e(addslashes($c['description']??'')); ?>','<?php echo e($c['level']); ?>')">Edit Course</button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div id="editBox" class="card mt-20" style="display:none;max-width:700px;">
                <form method="POST" action="actions.php">
                    <input type="hidden" name="action" value="update_course">
                    <input type="hidden" name="id" id="edit_course_id">
                    <div class="form-field"><label>Title</label><input type="text" name="title" id="edit_title" class="form-input" required></div>
                    <div class="form-field"><label>Description</label><textarea name="description" id="edit_desc" class="form-input" rows="3"></textarea></div>
                    <div class="form-field"><label>Level</label><select name="level" id="edit_level" class="form-input"><option value="beginner">Beginner</option><option value="intermediate">Intermediate</option><option value="advanced">Advanced</option></select></div>
                    <button type="submit" class="btn btn-primary">Update</button>
                </form>
            </div>
        </main>
    </div>
    <script>
    function editCourse(id,title,desc,level){document.getElementById('editBox').style.display='block';document.getElementById('edit_course_id').value=id;document.getElementById('edit_title').value=title;document.getElementById('edit_desc').value=desc;document.getElementById('edit_level').value=level;}
    lucide.createIcons();
    </script>
</body>
</html>
