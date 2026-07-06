<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$user = current_user();
$categories = db_fetch_all($conn, 'SELECT id, name FROM categories ORDER BY name');
$teachers = db_fetch_all($conn, "SELECT id, name FROM users WHERE role = 'teacher' AND status = 'active' ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Course - Admin Portal</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar">
        <div class="container nav-content">
            <a href="dashboard.php" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
            <?php echo nav_user_block($user, 'System Administrator'); ?>
        </div>
    </nav>
    <div class="container dashboard-container">
        <?php echo admin_sidebar('manage-courses'); ?>
        <main class="main-content">
            <header class="mb-20">
                <h1>Create Course</h1>
                <p class="stat-label">Only admins can add new courses and assign them to teachers.</p>
            </header>
            <div class="card" style="max-width: 900px;">
                <form method="POST" action="actions.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="create_course">
                    <div class="grid grid-2 mb-20" style="gap: 20px;">
                        <div class="form-field"><label>Course Title</label><input type="text" name="title" class="form-input" required></div>
                        <div class="form-field"><label>Course Category</label>
                            <select name="category_id" class="form-input" required>
                                <option value="">Select category</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo (int)$cat['id']; ?>"><?php echo e($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-2 mb-20" style="gap: 20px;">
                        <div class="form-field"><label>Assign to Teacher</label>
                            <select name="teacher_id" class="form-input">
                                <option value="">Select instructor</option>
                                <?php foreach ($teachers as $t): ?>
                                <option value="<?php echo (int)$t['id']; ?>"><?php echo e($t['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field"><label>Course Level</label>
                            <select name="level" class="form-input">
                                <option value="beginner">Beginner</option>
                                <option value="intermediate">Intermediate</option>
                                <option value="advanced">Advanced</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-2 mb-20" style="gap: 20px;">
                        <div class="form-field"><label>Price (USD)</label><input type="number" name="price" class="form-input" value="0" min="0" step="0.01"></div>
                        <div class="form-field"><label>Course Duration</label><input type="text" name="duration" class="form-input" placeholder="e.g. 12 hours"></div>
                    </div>
                    <div class="form-field mb-20"><label>Short Description</label><textarea name="short_description" class="form-input" rows="3"></textarea></div>
                    <div class="form-field mb-20"><label>Full Description</label><textarea name="description" class="form-input" rows="5"></textarea></div>
                    <div class="grid grid-2 mb-20" style="gap: 20px;">
                        <div class="form-field"><label>Course Thumbnail</label><input type="file" name="thumbnail" class="form-input" accept="image/*"></div>
                        <div class="form-field"><label>Publication Status</label>
                            <select name="status" class="form-input">
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                                <option value="pending">Pending Approval</option>
                            </select>
                        </div>
                    </div>
                    <div style="display: flex; gap: 12px; justify-content: flex-end;">
                        <a href="manage-courses.php" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary">Create Course</button>
                    </div>
                </form>
            </div>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
