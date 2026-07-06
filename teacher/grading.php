<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('teacher');

$user = current_user();
$grade_id = (int) ($_GET['id'] ?? 0);

$submissions = db_fetch_all(
    $conn,
    'SELECT s.*, u.name AS student_name, a.title AS assignment_title, a.max_marks
     FROM assignment_submissions s
     INNER JOIN assignments a ON a.id = s.assignment_id
     INNER JOIN courses c ON c.id = a.course_id
     INNER JOIN users u ON u.id = s.student_id
     WHERE c.teacher_id = ?
     ORDER BY s.submitted_at DESC',
    'i',
    [$user['id']]
);

$selected = null;
if ($grade_id) {
    foreach ($submissions as $s) {
        if ((int)$s['id'] === $grade_id) {
            $selected = $s;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Mark Submissions - Instructor</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'Verified Instructor'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo teacher_sidebar('grading'); ?>
        <main class="main-content">
            <?php echo display_flash(); ?>
            <header class="mb-20"><h1>Mark Submissions</h1><p class="stat-label">Review student work and provide feedback.</p></header>

            <?php if ($selected): ?>
            <div class="card mb-20" style="max-width:700px;">
                <h3>Grade: <?php echo e($selected['student_name']); ?> — <?php echo e($selected['assignment_title']); ?></h3>
                <?php if ($selected['file_path']): ?>
                    <p><a href="../uploads/assignments/<?php echo e($selected['file_path']); ?>" target="_blank" class="btn btn-outline">Download Submission</a></p>
                <?php endif; ?>
                <form method="POST" action="actions.php">
                    <input type="hidden" name="action" value="grade_submission">
                    <input type="hidden" name="submission_id" value="<?php echo (int)$selected['id']; ?>">
                    <div class="form-field"><label>Marks (out of <?php echo e($selected['max_marks']); ?>)</label><input type="number" name="marks" class="form-input" required max="<?php echo e($selected['max_marks']); ?>" value="<?php echo e($selected['marks'] ?? ''); ?>"></div>
                    <div class="form-field"><label>Feedback</label><textarea name="feedback" class="form-input" rows="4"><?php echo e($selected['feedback'] ?? ''); ?></textarea></div>
                    <button type="submit" class="btn btn-primary">Save Grade</button>
                </form>
            </div>
            <?php endif; ?>

            <div class="card list-container">
                <div class="list-item" style="background:#f8fafc;font-weight:700;"><span>Student</span><span>Assignment</span><span>Submitted</span><span>Action</span></div>
                <?php if (empty($submissions)): ?>
                    <div class="list-item"><span class="stat-label">No submissions yet.</span></div>
                <?php else: ?>
                    <?php foreach ($submissions as $s): ?>
                    <div class="list-item">
                        <div><div style="font-weight:600;"><?php echo e($s['student_name']); ?></div><div class="stat-label"><?php echo strtoupper(e($s['status'])); ?></div></div>
                        <div class="stat-label"><?php echo e($s['assignment_title']); ?></div>
                        <div class="stat-label"><?php echo date('M d, Y H:i', strtotime($s['submitted_at'])); ?></div>
                        <a href="grading.php?id=<?php echo (int)$s['id']; ?>" class="btn btn-primary">Grade Now</a>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
