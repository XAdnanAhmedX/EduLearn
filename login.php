<?php
/**
 * Login page - displays form and processes authentication.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

redirect_if_logged_in();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'student';

    if (!is_valid_email($email) || $password === '') {
        $error = 'Please enter a valid email and password.';
    } elseif (!in_array($role, ['student', 'teacher', 'admin'], true)) {
        $error = 'Invalid role selected.';
    } else {
        $result = authenticate_user($conn, $email, $password, $role);

        if ($result === null) {
            $error = 'Invalid email, password, or role. Please try again.';
        } elseif (isset($result['error']) && $result['error'] === 'account_inactive') {
            if ($result['status'] === 'pending') {
                $error = 'Your account is pending approval. Please wait for admin confirmation.';
            } else {
                $error = 'Your account is not active. Contact support.';
            }
        } else {
            login_user($result);
            $redirects = [
                'admin'   => BASE_URL . '/admin/dashboard.php',
                'teacher' => BASE_URL . '/teacher/dashboard.php',
                'student' => BASE_URL . '/student/dashboard.php',
            ];
            redirect($redirects[$role]);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - EduLearn</title>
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
            <a href="index.php" class="btn btn-outline">Back to Home</a>
        </div>
    </nav>

    <div class="auth-page">
        <div class="card auth-form-card">
            <div class="text-center mb-20">
                <h2>Welcome Back</h2>
                <p class="stat-label">Access your personal learning portal.</p>
            </div>

            <?php echo display_flash(); ?>
            <?php if ($error): ?>
                <div class="card mb-20" style="border-left: 4px solid var(--error-red); padding: 12px 16px; color: var(--error-red);">
                    <?php echo e($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="form-field">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-input" placeholder="e.g. student@edulearn.com" required value="<?php echo e($_POST['email'] ?? ''); ?>">
                </div>
                <div class="form-field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-input" placeholder="••••••••" required>
                </div>
                <div class="form-field">
                    <label for="role">Sign In As</label>
                    <select id="role" name="role" class="form-input" required>
                        <option value="student" <?php echo (($_POST['role'] ?? '') === 'student') ? 'selected' : ''; ?>>Student</option>
                        <option value="teacher" <?php echo (($_POST['role'] ?? '') === 'teacher') ? 'selected' : ''; ?>>Teacher</option>
                        <option value="admin" <?php echo (($_POST['role'] ?? '') === 'admin') ? 'selected' : ''; ?>>Administrator</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-full">Sign In</button>
            </form>

            <div class="text-center mt-20">
                <p class="stat-label">
                    New to EduLearn? <a href="signup.php" style="color: var(--primary-blue); font-weight: 700; text-decoration: none;">Create an account</a>
                </p>
            </div>
        </div>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
