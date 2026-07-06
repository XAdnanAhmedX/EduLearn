<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$user = current_user();
$categories = db_fetch_all($conn, 'SELECT c.*, (SELECT COUNT(*) FROM courses WHERE category_id = c.id) AS course_count FROM categories c ORDER BY c.name');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Admin Portal</title>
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
        <?php echo admin_sidebar('categories'); ?>
        <main class="main-content">
            <?php echo display_flash(); ?>
            <header class="flex-between mb-20">
                <h1>Manage Categories</h1>
                <button class="btn btn-primary" onclick="document.getElementById('newCatForm').style.display='block'"><i data-lucide="plus"></i> New Category</button>
            </header>

            <div id="newCatForm" class="card mb-20" style="display:none; max-width:600px;">
                <form method="POST" action="actions.php">
                    <input type="hidden" name="action" value="create_category">
                    <div class="form-field"><label>Name</label><input type="text" name="name" class="form-input" required></div>
                    <div class="form-field"><label>Description</label><textarea name="description" class="form-input" rows="3"></textarea></div>
                    <button type="submit" class="btn btn-primary">Save Category</button>
                </form>
            </div>

            <div class="stats-grid">
                <?php foreach ($categories as $cat): ?>
                <div class="card text-center">
                    <div class="stat-icon" style="background: #eff6ff; color: #2563eb; margin: 0 auto 10px;"><i data-lucide="layers"></i></div>
                    <h3><?php echo e($cat['name']); ?></h3>
                    <p class="stat-label"><?php echo (int)$cat['course_count']; ?> Courses</p>
                    <?php if ($cat['description']): ?><p class="stat-label"><?php echo e($cat['description']); ?></p><?php endif; ?>
                    <div class="flex-between mt-20" style="gap:8px;">
                        <button class="btn btn-outline" onclick="editCat(<?php echo (int)$cat['id']; ?>,'<?php echo e(addslashes($cat['name'])); ?>','<?php echo e(addslashes($cat['description'] ?? '')); ?>')">Edit</button>
                        <form method="POST" action="actions.php" onsubmit="return confirm('Delete this category?');">
                            <input type="hidden" name="action" value="delete_category">
                            <input type="hidden" name="id" value="<?php echo (int)$cat['id']; ?>">
                            <button type="submit" class="btn btn-outline btn-danger">Delete</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div id="editModal" class="card mt-20" style="display:none; max-width:600px;">
                <form method="POST" action="actions.php">
                    <input type="hidden" name="action" value="edit_category">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="form-field"><label>Name</label><input type="text" name="name" id="edit_name" class="form-input" required></div>
                    <div class="form-field"><label>Description</label><textarea name="description" id="edit_desc" class="form-input" rows="3"></textarea></div>
                    <button type="submit" class="btn btn-primary">Update</button>
                </form>
            </div>
        </main>
    </div>
    <script>
    function editCat(id,name,desc){document.getElementById('editModal').style.display='block';document.getElementById('edit_id').value=id;document.getElementById('edit_name').value=name;document.getElementById('edit_desc').value=desc;}
    lucide.createIcons();
    </script>
</body>
</html>
