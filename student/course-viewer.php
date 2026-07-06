<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

// Helper function to extract YouTube video ID from various URL formats
function extract_youtube_id($url) {
    // Match various YouTube URL formats
    preg_match(
        '%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?\s]*)%i',
        $url,
        $match
    );
    return isset($match[1]) ? $match[1] : $url;
}

$user = current_user();
$course_id = (int) ($_GET['course_id'] ?? 0);
$lesson_id = (int) ($_GET['lesson_id'] ?? 0);

$enrollment = db_fetch_one($conn, 'SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?', 'ii', [$user['id'], $course_id]);
if (!$enrollment) {
    set_flash('error', 'You must enroll in this course first.');
    redirect(BASE_URL . '/student/catalog.php');
}

$course = db_fetch_one($conn, 'SELECT * FROM courses WHERE id = ?', 'i', [$course_id]);
$lessons = db_fetch_all($conn, 'SELECT * FROM lessons WHERE course_id = ? ORDER BY sort_order, id', 'i', [$course_id]);

if (empty($lessons)) {
    $current = null;
} elseif ($lesson_id) {
    $current = db_fetch_one($conn, 'SELECT * FROM lessons WHERE id = ? AND course_id = ?', 'ii', [$lesson_id, $course_id]);
} else {
    $current = $lessons[0];
}

if (!$current && !empty($lessons)) {
    $current = $lessons[0];
}

$completed_ids = [];
$comps = db_fetch_all($conn, 'SELECT lesson_id FROM lesson_completions WHERE student_id = ?', 'i', [$user['id']]);
foreach ($comps as $c) {
    $completed_ids[] = (int) $c['lesson_id'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Course Viewer - EduLearn</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar">
        <div class="container nav-content">
            <a href="dashboard.php" class="logo"><i data-lucide="chevron-left"></i><span>Back to Dashboard</span></a>
            <div style="font-weight:700;"><?php echo e($course['title']); ?></div>
            <?php if ($current): ?>
            <form method="POST" action="actions.php">
                <input type="hidden" name="action" value="complete_lesson">
                <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                <input type="hidden" name="lesson_id" value="<?php echo (int)$current['id']; ?>">
                <button type="submit" class="btn btn-primary" style="padding:8px 16px;">Finish Lesson</button>
            </form>
            <?php endif; ?>
        </div>
    </nav>
    <?php echo display_flash(); ?>
    <div class="viewer-container">
        <main class="video-area">
            <?php if (!$current): ?>
                <div class="video-placeholder text-center"><h3 style="color:white;">No lessons yet</h3><p class="stat-label">Check back later.</p></div>
            <?php elseif ($current['lesson_type'] === 'video' && $current['video_path']): ?>
                <video controls style="width:100%;max-height:500px;background:#000;">
                    <source src="../uploads/videos/<?php echo e($current['video_path']); ?>" type="video/mp4">
                </video>
            <?php elseif ($current['lesson_type'] === 'youtube' && $current['youtube_url']): ?>
                <div style="position:relative;width:100%;padding-bottom:56.25%;height:0;overflow:hidden;background:#000;border-radius:8px;">
                    <iframe 
                        style="position:absolute;top:0;left:0;width:100%;height:100%;border:none;" 
                        src="https://www.youtube.com/embed/<?php echo htmlspecialchars(extract_youtube_id($current['youtube_url'])); ?>?rel=0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                        allowfullscreen>
                    </iframe>
                </div>
            <?php elseif ($current['lesson_type'] === 'pdf' && $current['pdf_path']): ?>
                <div class="card text-center" style="padding:40px;">
                    <i data-lucide="file-text" style="width:64px;height:64px;color:var(--primary-blue);"></i>
                    <h3><?php echo e($current['title']); ?></h3>
                    <a href="download.php?type=pdf&file=<?php echo urlencode($current['pdf_path']); ?>" class="btn btn-primary mt-20"><i data-lucide="download"></i> Download PDF</a>
                </div>
            <?php else: ?>
                <div class="video-placeholder text-center">
                    <i data-lucide="play-circle" style="width:80px;height:80px;margin-bottom:20px;color:var(--border-color);"></i>
                    <h3 style="color:white;"><?php echo e($current['title']); ?></h3>
                </div>
            <?php endif; ?>
            <?php if ($current): ?>
            <div class="card" style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:white;">
                <h2 class="mb-20">About this lesson</h2>
                <p class="stat-label" style="color:#cbd5e1;"><?php echo e($current['description'] ?: 'No description provided.'); ?></p>
            </div>
            <?php endif; ?>
        </main>
        <aside class="playlist-area">
            <div style="padding:24px;border-bottom:1px solid var(--border-color);font-weight:700;background:#f8fafc;">
                Course Content (<?php echo count($lessons); ?> Lessons)
            </div>
            <?php foreach ($lessons as $i => $lesson): ?>
            <?php $is_active = $current && (int)$lesson['id'] === (int)$current['id']; $done = in_array((int)$lesson['id'], $completed_ids, true); ?>
            <a href="course-viewer.php?course_id=<?php echo $course_id; ?>&lesson_id=<?php echo (int)$lesson['id']; ?>" class="lesson-item<?php echo $is_active ? ' active' : ''; ?>" style="text-decoration:none;color:inherit;display:flex;">
                <div class="stat-icon" style="background:<?php echo $done?'#f0fdf4':($is_active?'#eff6ff':'var(--border-color)'); ?>;color:<?php echo $done?'#10b981':($is_active?'#2563eb':'var(--text-muted)'); ?>;width:32px;height:32px;">
                    <i data-lucide="<?php echo $lesson['lesson_type']==='pdf'?'file-text':($lesson['lesson_type']==='youtube'?'youtube':'play'); ?>" style="width:16px;"></i>
                </div>
                <div>
                    <div style="font-weight:600;"><?php echo ($i+1); ?>. <?php echo e($lesson['title']); ?></div>
                    <div class="stat-label"><?php echo ucfirst(e($lesson['lesson_type'])); ?><?php echo $done?' • Completed':''; ?></div>
                </div>
            </a>
            <?php endforeach; ?>
        </aside>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
