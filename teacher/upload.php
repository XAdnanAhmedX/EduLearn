<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('teacher');

$user = current_user();
$courses = db_fetch_all($conn, 'SELECT id, title FROM courses WHERE teacher_id = ? ORDER BY title', 'i', [$user['id']]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Upload Content - EduLearn</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'Verified Instructor'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo teacher_sidebar('upload'); ?>
        <main class="main-content">
            <?php echo display_flash(); ?>
            <header class="mb-20"><h1>Upload Course Material</h1><p class="stat-label">Add new lessons or resources to your assigned courses.</p></header>
            <div class="card" style="max-width:800px;">
                <form method="POST" action="actions.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload_lesson">
                    <div class="grid grid-2 mb-20" style="gap:20px;">
                        <div class="form-field"><label>Assigned Course</label>
                            <select name="course_id" class="form-input" required>
                                <?php foreach ($courses as $c): ?><option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['title']); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field"><label>Content Type</label>
                            <select name="lesson_type" class="form-input" required onchange="updateContentFields(this.value)">
                                <option value="video">Upload Video File</option>
                                <option value="youtube">YouTube Link</option>
                                <option value="pdf">Reading Material (PDF)</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-field"><label>Lesson Title</label><input type="text" name="title" class="form-input" required placeholder="e.g. Understanding ES6 Modules"></div>
                    <div class="form-field"><label>Description</label><textarea name="description" class="form-input" rows="4"></textarea></div>
                    
                    <div id="fileUploadField" class="form-field">
                        <label>Upload File (MP4 or PDF)</label>
                        <input type="file" name="file" class="form-input" accept=".mp4,.webm,.pdf">
                    </div>
                    
                    <div id="youtubeField" class="form-field" style="display:none;">
                        <label>YouTube Video URL</label>
                        <input type="url" name="youtube_url" class="form-input" placeholder="e.g. https://www.youtube.com/watch?v=dQw4w9WgXcQ">
                        <p class="stat-label" style="margin-top:8px;color:#64748b;">Paste the full YouTube link or just the video ID</p>
                    </div>
                    
                    <div style="display:flex;gap:12px;justify-content:flex-end;">
                        <a href="dashboard.php" class="btn btn-outline">Discard</a>
                        <button type="submit" class="btn btn-primary">Publish to Course</button>
                    </div>
                </form>
            </div>
        </main>
    </div>
    <script>
        function updateContentFields(contentType) {
            const fileField = document.getElementById('fileUploadField');
            const youtubeField = document.getElementById('youtubeField');
            const fileInput = fileField.querySelector('input[type="file"]');
            const youtubeInput = youtubeField.querySelector('input[type="url"]');
            
            if (contentType === 'youtube') {
                fileField.style.display = 'none';
                youtubeField.style.display = 'block';
                fileInput.removeAttribute('required');
                youtubeInput.setAttribute('required', 'required');
            } else if (contentType === 'pdf') {
                fileField.style.display = 'block';
                youtubeField.style.display = 'none';
                fileInput.setAttribute('required', 'required');
                youtubeInput.removeAttribute('required');
                fileInput.setAttribute('accept', '.pdf');
            } else {
                fileField.style.display = 'block';
                youtubeField.style.display = 'none';
                fileInput.setAttribute('required', 'required');
                youtubeInput.removeAttribute('required');
                fileInput.setAttribute('accept', '.mp4,.webm,.ogg');
            }
        }
    </script>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
