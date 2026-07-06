<?php
/**
 * Database configuration for EduLearn LMS
 * Update these values to match your XAMPP MySQL setup.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'edulearn');

// Base URL path (adjust if project folder name differs)
define('BASE_URL', '/EduLearn-development');

// Upload directories (relative to project root)
define('UPLOAD_VIDEOS', __DIR__ . '/../uploads/videos/');
define('UPLOAD_PDFS', __DIR__ . '/../uploads/pdfs/');
define('UPLOAD_ASSIGNMENTS', __DIR__ . '/../uploads/assignments/');
define('UPLOAD_THUMBNAILS', __DIR__ . '/../uploads/thumbnails/');
