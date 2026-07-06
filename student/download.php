<?php
/**
 * Secure file download for PDF lessons.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();

$type = $_GET['type'] ?? '';
$file = basename($_GET['file'] ?? '');

if ($type === 'pdf' && $file !== '') {
    $path = UPLOAD_PDFS . $file;
    if (file_exists($path)) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        readfile($path);
        exit;
    }
}

http_response_code(404);
echo 'File not found.';
