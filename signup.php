<?php
/**
 * Registration page - creates student or teacher accounts.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

redirect_if_logged_in();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['fullname'] ?? '');
    $email    = trim(strtolower($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'student';
    $expertise = trim($_POST['expertise'] ?? '');
    $experience = (int) ($_POST['experience'] ?? 0);
    $bio      = trim($_POST['bio'] ?? '');

    if ($name === '' || !is_valid_email($email) || strlen($password) < 6) {
        $error = 'Please fill all required fields. Password must be at least 6 characters.';
    } elseif (!in_array($role, ['student', 'teacher'], true)) {
        $error = 'Invalid registration type.';
    } elseif ($role === 'teacher' && ($expertise === '' || $bio === '')) {
        $error = 'Teachers must provide expertise and bio.';
    } else {
        // Check duplicate email
        $exists = db_fetch_one($conn, 'SELECT id FROM users WHERE email = ?', 's', [$email]);
        if ($exists) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $status = ($role === 'teacher') ? 'pending' : 'active';

            $ok = db_execute(
                $conn,
                'INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, ?)',
                'sssss',
                [$name, $email, $hash, $role, $status]
            );

            if ($ok) {
                $user_id = db_last_id($conn);

                if ($role === 'teacher') {
                    db_execute(
                        $conn,
                        'INSERT INTO teacher_requests (user_id, expertise, experience_years, bio, status) VALUES (?, ?, ?, ?, ?)',
                        'isiss',
                        [$user_id, $expertise, $experience, $bio, 'pending']
                    );
                    set_flash('success', 'Account created! Your teacher application is pending admin approval.');
                } else {
                    set_flash('success', 'Account created successfully! You can now sign in.');
                }
                redirect(BASE_URL . '/login.php');
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Get Started - EduLearn</title>
    <link rel="stylesheet" href="css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar">
        <div class="container nav-content">
            <a href="index.php" class="logo">
                <div class="logo-box"><i data-lucide="graduation-cap"></i></div>
                <span>EduLearn</span>
            </a>
            <a href="login.php" class="btn btn-outline">Sign In</a>
        </div>
    </nav>

    <div class="auth-page">
        <div class="card auth-form-card">
            <div class="text-center mb-20">
                <h2>Create Your Account</h2>
                <p class="stat-label">Join our global community of learners and teachers.</p>
            </div>

            <?php if ($error): ?>
                <div class="card mb-20" style="border-left: 4px solid var(--error-red); padding: 12px 16px; color: var(--error-red);">
                    <?php echo e($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="signup.php">
                <div class="form-field">
                    <label for="fullname">Full Name</label>
                    <input type="text" id="fullname" name="fullname" class="form-input" placeholder="e.g. Mahmudul Hasan" required value="<?php echo e($_POST['fullname'] ?? ''); ?>">
                </div>
                <div class="form-field">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-input" placeholder="e.g. mahmudulhasan@gmail.com" required value="<?php echo e($_POST['email'] ?? ''); ?>">
                </div>
                <div class="form-field">
                    <label for="role">Register As</label>
                    <select id="role" name="role" class="form-input" required onchange="toggleTeacherFields()">
                        <option value="student" <?php echo (($_POST['role'] ?? 'student') === 'student') ? 'selected' : ''; ?>>Student</option>
                        <option value="teacher" <?php echo (($_POST['role'] ?? '') === 'teacher') ? 'selected' : ''; ?>>Teacher (Instructor)</option>
                    </select>
                </div>

                <div id="teacherFields" style="display: <?php echo (($_POST['role'] ?? '') === 'teacher') ? 'block' : 'none'; ?>; border-left: 3px solid var(--primary-blue); padding-left: 15px; margin-bottom: 20px;">
                    <div class="form-field">
                        <label for="expertise">Professional Expertise</label>
                        <input type="text" id="expertise" name="expertise" class="form-input" placeholder="e.g. Web Development, Data Science" value="<?php echo e($_POST['expertise'] ?? ''); ?>">
                    </div>
                    <div class="form-field">
                        <label for="experience">Years of Experience</label>
                        <input type="number" id="experience" name="experience" class="form-input" placeholder="e.g. 5" value="<?php echo e($_POST['experience'] ?? ''); ?>">
                    </div>
                    <div class="form-field">
                        <label for="bio">Brief Bio / Qualifications</label>
                        <textarea id="bio" name="bio" class="form-input" placeholder="Tell us about your background..."><?php echo e($_POST['bio'] ?? ''); ?></textarea>
                    </div>
                    <p class="stat-label" style="font-size: 0.8rem; color: var(--primary-blue);">
                        * Your instructor account will be pending admin approval.
                    </p>
                </div>

                <div class="form-field">
                    <label for="password">Create Password</label>
                    <input type="password" id="password" name="password" class="form-input" placeholder="••••••••" required minlength="6">
                </div>

                <button type="submit" class="btn btn-primary btn-full">Create Account</button>
            </form>

            <div class="text-center mt-20">
                <p class="stat-label">
                    Already have an account? <a href="login.php" style="color: var(--primary-blue); font-weight: 700; text-decoration: none;">Sign In</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        function toggleTeacherFields() {
            const role = document.getElementById('role').value;
            const fields = document.getElementById('teacherFields');
            fields.style.display = (role === 'teacher') ? 'block' : 'none';
            const teacherInputs = fields.querySelectorAll('input, textarea');
            teacherInputs.forEach(input => {
                if (input.id !== 'experience') input.required = (role === 'teacher');
            });
        }
        lucide.createIcons();
    </script>
</body>
</html>
