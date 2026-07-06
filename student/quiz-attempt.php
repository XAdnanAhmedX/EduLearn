<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$user = current_user();
$quiz_id = (int) ($_GET['quiz_id'] ?? 0);

$quiz = db_fetch_one(
    $conn,
    'SELECT q.*, c.title AS course_title FROM quizzes q
     INNER JOIN courses c ON c.id = q.course_id
     INNER JOIN enrollments e ON e.course_id = c.id AND e.student_id = ?
     WHERE q.id = ?',
    'ii',
    [$user['id'], $quiz_id]
);

if (!$quiz) {
    set_flash('error', 'Quiz not found or you are not enrolled.');
    redirect(BASE_URL . '/student/quiz-dashboard.php');
}

$questions = db_fetch_all($conn, 'SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY sort_order, id', 'i', [$quiz_id]);
foreach ($questions as &$q) {
    $q['options'] = db_fetch_all($conn, 'SELECT * FROM quiz_options WHERE question_id = ? ORDER BY sort_order, id', 'i', [(int)$q['id']]);
}
unset($q);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attend Quiz - EduLearn</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="quiz-dashboard.php" class="logo"><i data-lucide="chevron-left"></i><span>Back to Quiz Dashboard</span></a>
        <div style="font-weight:700;">Attend Quiz</div><div></div>
    </div></nav>
    <div class="container dashboard-container" style="padding-top:30px;">
        <main class="main-content" style="width:100%;">
            <header class="mb-20"><h1><?php echo e($quiz['title']); ?></h1><p class="stat-label">Answer all questions and submit when ready.</p></header>
            <div class="card mb-20">
                <div class="flex-between mb-10">
                    <div><div style="font-weight:700;">Duration</div><div class="stat-label"><?php echo (int)$quiz['time_limit_minutes']; ?> minutes</div></div>
                    <div><div style="font-weight:700;">Passing Score</div><div class="stat-label"><?php echo (float)$quiz['pass_score']; ?>%</div></div>
                </div>
            </div>
            <form method="POST" action="actions.php">
                <input type="hidden" name="action" value="submit_quiz">
                <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
                <div class="card list-container mb-20">
                    <?php if (empty($questions)): ?>
                        <div class="list-item"><span class="stat-label">This quiz has no questions yet.</span></div>
                    <?php else: ?>
                        <?php foreach ($questions as $i => $q): ?>
                        <div class="list-item" style="flex-direction:column;gap:16px;">
                            <div><div style="font-weight:600;"><?php echo ($i+1); ?>. <?php echo e($q['question_text']); ?></div><div class="stat-label">Choose one answer.</div></div>
                            <div>
                                <?php foreach ($q['options'] as $opt): ?>
                                <label style="display:block;margin-bottom:8px;"><input type="radio" name="answers[<?php echo (int)$q['id']; ?>]" value="<?php echo (int)$opt['id']; ?>" required> <?php echo e($opt['option_text']); ?></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php if (!empty($questions)): ?>
                <button type="submit" class="btn btn-primary btn-full">Submit Quiz</button>
                <?php endif; ?>
            </form>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
