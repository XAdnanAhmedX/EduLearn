<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$course = db_fetch_one($conn, 'SELECT * FROM courses WHERE id = ?', 'i', [$id]);
if (!$course) {
    set_flash('error', 'Course not found.');
    redirect(BASE_URL . '/admin/manage-courses.php');
}

$user = current_user();
$categories = db_fetch_all($conn, 'SELECT id, name FROM categories ORDER BY name');
$teachers = db_fetch_all($conn, "SELECT id, name FROM users WHERE role = 'teacher' AND status = 'active' ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Course - Admin</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="manage-courses.php" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'System Administrator'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo admin_sidebar('manage-courses'); ?>
        <main class="main-content">
            <header class="mb-20"><h1>Edit Course</h1></header>
            <div class="card" style="max-width: 900px;">
                <form method="POST" action="actions.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_course">
                    <input type="hidden" name="id" value="<?php echo (int)$course['id']; ?>">
                    <div class="grid grid-2 mb-20" style="gap: 20px;">
                        <div class="form-field"><label>Course Title</label><input type="text" name="title" class="form-input" required value="<?php echo e($course['title']); ?>"></div>
                        <div class="form-field"><label>Category</label>
                            <select name="category_id" class="form-input" required>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo (int)$cat['id']; ?>" <?php echo $cat['id']==$course['category_id']?'selected':''; ?>><?php echo e($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-2 mb-20" style="gap: 20px;">
                        <div class="form-field"><label>Teacher</label>
                            <select name="teacher_id" class="form-input">
                                <option value="">Unassigned</option>
                                <?php foreach ($teachers as $t): ?>
                                <option value="<?php echo (int)$t['id']; ?>" <?php echo $t['id']==$course['teacher_id']?'selected':''; ?>><?php echo e($t['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field"><label>Status</label>
                            <select name="status" class="form-input">
                                <?php foreach (['draft','published','pending','archived'] as $st): ?>
                                <option value="<?php echo $st; ?>" <?php echo $course['status']===$st?'selected':''; ?>><?php echo ucfirst($st); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-2 mb-20" style="gap: 20px;">
                        <div class="form-field"><label>Level</label>
                            <select name="level" class="form-input">
                                <?php foreach (['beginner','intermediate','advanced'] as $lv): ?>
                                <option value="<?php echo $lv; ?>" <?php echo $course['level']===$lv?'selected':''; ?>><?php echo ucfirst($lv); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field"><label>Price</label><input type="number" name="price" class="form-input" value="<?php echo e($course['price']); ?>" step="0.01"></div>
                    </div>
                    <div class="form-field mb-20"><label>Duration</label><input type="text" name="duration" class="form-input" value="<?php echo e($course['duration']); ?>"></div>
                    <div class="form-field mb-20"><label>Short Description</label><textarea name="short_description" class="form-input" rows="3"><?php echo e($course['short_description']); ?></textarea></div>
                    <div class="form-field mb-20"><label>Description</label><textarea name="description" class="form-input" rows="5"><?php echo e($course['description']); ?></textarea></div>
                    <div class="form-field mb-20"><label>New Thumbnail (optional)</label><input type="file" name="thumbnail" class="form-input" accept="image/*"></div>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
