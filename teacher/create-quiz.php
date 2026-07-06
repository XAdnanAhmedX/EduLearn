<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('teacher');

$user = current_user();
$courses = db_fetch_all($conn, 'SELECT id, title FROM courses WHERE teacher_id = ? ORDER BY title', 'i', [$user['id']]);
$tab = $_GET['tab'] ?? 'quiz';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Quiz - Instructor</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'Verified Instructor'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo teacher_sidebar('create-quiz'); ?>
        <main class="main-content">
            <?php echo display_flash(); ?>
            <header class="mb-20"><h1>Create New Quiz / Assignment</h1><p class="stat-label">Design interactive assessments for your students.</p></header>

            <div class="flex-between mb-20" style="gap:10px;">
                <a href="?tab=quiz" class="btn <?php echo $tab==='quiz'?'btn-primary':'btn-outline'; ?>">Create Quiz</a>
                <a href="?tab=assignment" class="btn <?php echo $tab==='assignment'?'btn-primary':'btn-outline'; ?>">Create Assignment</a>
            </div>

            <?php if ($tab === 'assignment'): ?>
            <div class="card" style="max-width:800px;">
                <form method="POST" action="actions.php">
                    <input type="hidden" name="action" value="create_assignment">
                    <div class="form-field"><label>Assignment Title</label><input type="text" name="title" class="form-input" required></div>
                    <div class="form-field"><label>Course</label>
                        <select name="course_id" class="form-input" required>
                            <?php foreach ($courses as $c): ?><option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['title']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-field"><label>Instructions</label><textarea name="instructions" class="form-input" rows="4"></textarea></div>
                    <div class="grid grid-2 mb-20" style="gap:20px;">
                        <div class="form-field"><label>Due Date</label><input type="date" name="due_date" class="form-input"></div>
                        <div class="form-field"><label>Max Marks</label><input type="number" name="max_marks" class="form-input" value="100"></div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full">Create Assignment</button>
                </form>
            </div>
            <?php else: ?>
            <div class="card" style="max-width:800px;">
                <form method="POST" action="actions.php" id="quizForm">
                    <input type="hidden" name="action" value="create_quiz">
                    <div class="form-field"><label>Quiz Title</label><input type="text" name="quiz_title" class="form-input" required placeholder="e.g. JavaScript Fundamentals Final"></div>
                    <div class="grid grid-2 mb-20" style="gap:20px;">
                        <div class="form-field"><label>Select Course</label>
                            <select name="course_id" class="form-input" required>
                                <?php foreach ($courses as $c): ?><option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['title']); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field"><label>Passing Score (%)</label><input type="number" name="pass_score" class="form-input" value="70" min="0" max="100"></div>
                    </div>
                    <div class="form-field mb-20"><label>Time Limit (minutes)</label><input type="number" name="time_limit" class="form-input" value="15"></div>

                    <div id="questionsContainer">
                        <div class="card question-block" style="background:#f8fafc;border:1px dashed var(--border-color);margin-bottom:20px;padding:15px;">
                            <div class="form-field"><label>Question 1</label><input type="text" name="questions[0]" class="form-input" required placeholder="Enter question"></div>
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                                <input type="text" name="options[0][0]" class="form-input" placeholder="Option A" required>
                                <input type="text" name="options[0][1]" class="form-input" placeholder="Option B" required>
                                <input type="text" name="options[0][2]" class="form-input" placeholder="Option C">
                                <input type="text" name="options[0][3]" class="form-input" placeholder="Option D">
                            </div>
                            <div class="form-field mt-10"><label>Correct Option (0=A, 1=B, 2=C, 3=D)</label><input type="number" name="correct[0]" class="form-input" value="0" min="0" max="3"></div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline btn-full mb-20" onclick="addQuestion()"><i data-lucide="plus"></i> Add Another Question</button>
                    <button type="submit" class="btn btn-primary btn-full">Save and Publish Quiz</button>
                </form>
            </div>
            <script>
            let qCount = 1;
            function addQuestion(){
                const c = document.getElementById('questionsContainer');
                const div = document.createElement('div');
                div.className = 'card question-block';
                div.style.cssText = 'background:#f8fafc;border:1px dashed var(--border-color);margin-bottom:20px;padding:15px;';
                div.innerHTML = `<div class="form-field"><label>Question ${qCount+1}</label><input type="text" name="questions[${qCount}]" class="form-input" required></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <input type="text" name="options[${qCount}][0]" class="form-input" placeholder="Option A" required>
                    <input type="text" name="options[${qCount}][1]" class="form-input" placeholder="Option B" required>
                    <input type="text" name="options[${qCount}][2]" class="form-input" placeholder="Option C">
                    <input type="text" name="options[${qCount}][3]" class="form-input" placeholder="Option D">
                </div>
                <div class="form-field mt-10"><label>Correct Option</label><input type="number" name="correct[${qCount}]" class="form-input" value="0" min="0" max="3"></div>`;
                c.appendChild(div);
                qCount++;
            }
            </script>
            <?php endif; ?>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
