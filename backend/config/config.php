<?php
declare(strict_types=1);

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        return $value === false || $value === null || $value === '' ? $default : $value;
    }
}

define('APP_NAME', env('APP_NAME', 'EduLearn LMS'));
define('APP_ENV', env('APP_ENV', 'production'));
define('APP_DEBUG', filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOL));
define('BASE_PATH', dirname(__DIR__, 2));
define('BACKEND_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('UPLOAD_VIDEOS_PATH', UPLOAD_PATH . DIRECTORY_SEPARATOR . 'videos');
define('UPLOAD_PDFS_PATH', UPLOAD_PATH . DIRECTORY_SEPARATOR . 'pdfs');
define('UPLOAD_ASSIGNMENTS_PATH', UPLOAD_PATH . DIRECTORY_SEPARATOR . 'assignments');
define('UPLOAD_CERTIFICATES_PATH', UPLOAD_PATH . DIRECTORY_SEPARATOR . 'certificates');
define('API_BASE_URL', env('API_BASE_URL', 'http://localhost/EduLearn-development/backend/api/index.php'));
define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_PORT', env('DB_PORT', '3306'));
define('DB_NAME', env('DB_NAME', 'edulearn'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));
define('DB_CHARSET', env('DB_CHARSET', 'utf8mb4'));
