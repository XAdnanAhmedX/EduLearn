<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$user = current_user();
$assignments = db_fetch_all(
    $conn,
    'SELECT a.*, c.title AS course_title, s.id AS submission_id, s.status AS sub_status, s.marks, s.feedback, s.submitted_at
     FROM assignments a
     INNER JOIN courses c ON c.id = a.course_id
     INNER JOIN enrollments e ON e.course_id = c.id AND e.student_id = ?
     LEFT JOIN assignment_submissions s ON s.assignment_id = a.id AND s.student_id = ?
     ORDER BY a.due_date ASC',
    'ii',
    [$user['id'], $user['id']]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Assignments - EduLearn</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'Student Account'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo student_sidebar('assignments'); ?>
        <main class="main-content">
            <?php echo display_flash(); ?>
            <header class="mb-20"><h1>Assignments</h1><p class="stat-label">Track and submit your coursework here.</p></header>
            <div class="card list-container">
                <div class="list-item" style="background:#f8fafc;font-weight:700;"><span>Task Name</span><span>Deadline</span><span>Status</span><span>Action</span></div>
                <?php if (empty($assignments)): ?>
                    <div class="list-item"><span class="stat-label">No assignments in your enrolled courses.</span></div>
                <?php else: ?>
                    <?php foreach ($assignments as $a): ?>
                    <div class="list-item">
                        <div><div style="font-weight:600;"><?php echo e($a['title']); ?></div><div class="stat-label"><?php echo e($a['course_title']); ?></div></div>
                        <div class="stat-label"><?php echo $a['due_date'] ? date('M d, Y', strtotime($a['due_date'])) : 'No deadline'; ?></div>
                        <?php if ($a['sub_status'] === 'graded'): ?>
                            <span style="color:var(--success-green);font-weight:700;">GRADED (<?php echo e($a['marks']); ?>/<?php echo e($a['max_marks']); ?>)</span>
                            <button class="btn btn-outline" onclick="alert(<?php echo json_encode($a['feedback'] ?: 'No feedback provided.'); ?>)">View Feedback</button>
                        <?php elseif ($a['submission_id']): ?>
                            <span style="color:var(--warning-yellow);font-weight:700;">SUBMITTED</span>
                            <span class="stat-label">Awaiting grade</span>
                        <?php else: ?>
                            <span style="color:var(--error-red);font-weight:700;">PENDING</span>
                            <button class="btn btn-primary" onclick="document.getElementById('form-<?php echo (int)$a['id']; ?>').style.display='block'">Submit Now</button>
                        <?php endif; ?>
                    </div>
                    <div id="form-<?php echo (int)$a['id']; ?>" class="card mb-20" style="display:none;">
                        <form method="POST" action="actions.php" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="submit_assignment">
                            <input type="hidden" name="assignment_id" value="<?php echo (int)$a['id']; ?>">
                            <div class="form-field"><label>Upload File</label><input type="file" name="submission_file" class="form-input" required></div>
                            <button type="submit" class="btn btn-primary">Submit Assignment</button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
