<?php
declare(strict_types=1);

final class AuthController extends Controller
{
    public static function csrf(): void
    {
        Response::success([
            'csrf_token' => Security::csrfToken(),
        ]);
    }

    public static function register(): void
    {
        self::requireCsrf();
        $input = self::input();

        $errors = Validator::validate($input, [
            'full_name' => 'required|string|min:3|max:150',
            'email' => 'required|email|max:191',
            'password' => 'required|string|min:8|max:255',
            'role' => 'required|in:student,teacher',
            'expertise' => 'nullable|string|max:255',
            'experience_years' => 'nullable|integer',
            'bio' => 'nullable|string|max:5000',
        ]);

        if (($input['role'] ?? 'student') === 'teacher') {
            $teacherErrors = Validator::validate($input, [
                'expertise' => 'required|string|min:2|max:255',
                'experience_years' => 'required|integer',
                'bio' => 'required|string|min:20|max:5000',
            ]);
            $errors = array_merge_recursive($errors, $teacherErrors);
        }

        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        if (User::findByEmail((string) $input['email'])) {
            Response::error('Email address is already registered', 409);
        }

        $userId = User::createAccount([
            'full_name' => $input['full_name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'role' => $input['role'],
            'expertise' => $input['expertise'] ?? null,
            'experience_years' => $input['experience_years'] ?? null,
            'bio' => $input['bio'] ?? null,
        ]);

        $user = User::findIdentity($userId);
        Response::success([
            'user' => $user,
            'approval_status' => $input['role'] === 'teacher' ? 'pending' : 'approved',
            'csrf_token' => Security::csrfToken(),
        ], 'Account created successfully', 201);
    }

    public static function login(): void
    {
        self::requireCsrf();
        $input = self::input();

        $errors = Validator::validate($input, [
            'email' => 'required|email|max:191',
            'password' => 'required|string|min:1|max:255',
            'role' => 'nullable|in:student,teacher,admin',
        ]);

        if ($errors) {
            Response::error('Validation failed', 422, $errors);
        }

        $user = User::authenticate((string) $input['email'], (string) $input['password']);
        if (!$user) {
            Response::error('Invalid email or password', 401);
        }

        if (($input['role'] ?? null) !== null && $user['role_code'] !== $input['role']) {
            Response::error('Selected role does not match this account', 403);
        }

        if (($user['account_status'] ?? 'active') !== 'active') {
            Response::error('Account is suspended or inactive', 403);
        }

        if (($user['role_code'] ?? '') === 'teacher' && ($user['approval_status'] ?? '') !== 'approved') {
            Response::error('Instructor account is pending approval', 403, [
                'approval_status' => $user['approval_status'],
            ]);
        }

        Security::regenerateSession();
        $_SESSION['auth_user'] = [
            'id' => (int) $user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role_code'],
            'role_name' => $user['role_name'],
            'approval_status' => $user['approval_status'],
            'account_status' => $user['account_status'],
        ];

        User::updateLastLogin((int) $user['id']);

        $redirectTo = match ($user['role_code']) {
            'admin' => '../admin/dashboard.html',
            'teacher' => '../teacher/dashboard.html',
            default => '../student/dashboard.html',
        };

        Response::success([
            'user' => $_SESSION['auth_user'],
            'redirect_to' => $redirectTo,
            'csrf_token' => Security::csrfToken(),
        ], 'Login successful');
    }

    public static function logout(): void
    {
        self::requireCsrf();

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();

        Security::startSession();
        Security::csrfToken();

        Response::success(['csrf_token' => Security::csrfToken()], 'Logged out successfully');
    }

    public static function me(): void
    {
        $user = Security::currentUser();
        if (!$user) {
            Response::error('Not authenticated', 401);
        }

        Response::success([
            'user' => $user,
            'csrf_token' => Security::csrfToken(),
        ]);
    }
}
