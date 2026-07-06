<?php
/**
 * Authentication & session management for EduLearn LMS.
 * Handles login state, role checks, and redirects.
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

/**
 * Check if a user is logged in.
 */
function is_logged_in()
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current logged-in user data from session.
 */
function current_user()
{
    if (!is_logged_in()) {
        return null;
    }

    return [
        'id'    => (int) $_SESSION['user_id'],
        'name'  => $_SESSION['user_name'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'role'  => $_SESSION['user_role'] ?? '',
    ];
}

/**
 * Store user in session after successful login.
 */
function login_user($user)
{
    $_SESSION['user_id']    = (int) $user['id'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role']  = $user['role'];
}

/**
 * Destroy session and log user out.
 */
function logout_user()
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * Redirect to login if not authenticated.
 */
function require_login()
{
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

/**
 * Require a specific role; redirect if wrong role or not logged in.
 *
 * @param string|array $roles Single role or array of allowed roles
 */
function require_role($roles)
{
    require_login();

    $allowed = is_array($roles) ? $roles : [$roles];
    $current = $_SESSION['user_role'] ?? '';

    if (!in_array($current, $allowed, true)) {
        header('Location: ' . BASE_URL . '/login.php?error=access_denied');
        exit;
    }
}

/**
 * Redirect logged-in users away from login/signup pages.
 */
function redirect_if_logged_in()
{
    if (!is_logged_in()) {
        return;
    }

    $role = $_SESSION['user_role'] ?? 'student';
    $paths = [
        'admin'   => BASE_URL . '/admin/dashboard.php',
        'teacher' => BASE_URL . '/teacher/dashboard.php',
        'student' => BASE_URL . '/student/dashboard.php',
    ];

    header('Location: ' . ($paths[$role] ?? BASE_URL . '/index.php'));
    exit;
}

/**
 * Authenticate user by email and password.
 * Returns user row on success, null on failure.
 */
function authenticate_user($conn, $email, $password, $expected_role)
{
    $email = trim(strtolower($email));

    $user = db_fetch_one(
        $conn,
        'SELECT id, name, email, password, role, status FROM users WHERE email = ? LIMIT 1',
        's',
        [$email]
    );

    if (!$user) {
        return null;
    }

    // Verify password hash
    if (!password_verify($password, $user['password'])) {
        return null;
    }

    // Role must match what user selected on login form
    if ($user['role'] !== $expected_role) {
        return null;
    }

    // Block inactive or pending accounts (except admin)
    if ($user['status'] !== 'active') {
        return ['error' => 'account_inactive', 'status' => $user['status']];
    }

    unset($user['password']);
    return $user;
}

/**
 * Flash message helpers (one-time messages after redirect).
 */
function set_flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash()
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function display_flash()
{
    $flash = get_flash();
    if (!$flash) {
        return '';
    }

    $class = $flash['type'] === 'error' ? 'error-red' : 'success-green';
    $msg = htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8');
    return '<div class="card mb-20" style="border-left: 4px solid var(--' . ($flash['type'] === 'error' ? 'error-red' : 'success-green') . '); padding: 12px 16px;">' . $msg . '</div>';
}
