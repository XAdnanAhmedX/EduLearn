<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/Response.php';
require_once __DIR__ . '/helpers/Security.php';
require_once __DIR__ . '/helpers/Validator.php';
require_once __DIR__ . '/helpers/FileUpload.php';

spl_autoload_register(static function (string $class): void {
    foreach (['helpers', 'models', 'controllers', 'middleware'] as $directory) {
        $path = __DIR__ . '/' . $directory . '/' . $class . '.php';
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
});

Security::startSession();
FileUpload::ensureDirectories();
Security::csrfToken();
