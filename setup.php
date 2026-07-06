<?php
/**
 * One-time setup: import schema and set demo passwords.
 * Visit: http://localhost/EduLearn-development/setup.php
 * Delete this file after setup in production.
 */

require_once __DIR__ . '/config/db.php';

$messages = [];

// Connect without database first to create it
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);
if (!$conn) {
    die('MySQL connection failed: ' . mysqli_connect_error());
}

$sql_file = __DIR__ . '/database/schema.sql';
if (!file_exists($sql_file)) {
    die('schema.sql not found');
}

$sql = file_get_contents($sql_file);

// Split and execute statements
if (mysqli_multi_query($conn, $sql)) {
    do {
        if ($result = mysqli_store_result($conn)) {
            mysqli_free_result($result);
        }
    } while (mysqli_next_result($conn));
    $messages[] = 'Database schema imported successfully.';
} else {
    $messages[] = 'Schema import error: ' . mysqli_error($conn);
}

mysqli_select_db($conn, DB_NAME);

// Set correct password hashes
$passwords = [
    'admin@edulearn.com'   => 'admin123',
    'teacher@edulearn.com' => 'teacher123',
    'student@edulearn.com' => 'student123',
];

foreach ($passwords as $email => $plain) {
    $hash = password_hash($plain, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, 'UPDATE users SET password = ? WHERE email = ?');
    mysqli_stmt_bind_param($stmt, 'ss', $hash, $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $messages[] = "Password set for {$email} => {$plain}";
}

// Create upload dirs
$dirs = ['uploads/videos', 'uploads/pdfs', 'uploads/assignments', 'uploads/thumbnails'];
foreach ($dirs as $dir) {
    $path = __DIR__ . '/' . $dir;
    if (!is_dir($path)) {
        mkdir($path, 0755, true);
        $messages[] = "Created directory: {$dir}";
    }
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>EduLearn Setup</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="auth-page">
    <div class="card auth-form-card">
        <h2>Setup Complete</h2>
        <ul>
            <?php foreach ($messages as $m): ?>
                <li><?php echo htmlspecialchars($m); ?></li>
            <?php endforeach; ?>
        </ul>
        <p><strong>Demo accounts:</strong></p>
        <ul>
            <li>Admin: admin@edulearn.com / admin123</li>
            <li>Teacher: teacher@edulearn.com / teacher123</li>
            <li>Student: student@edulearn.com / student123</li>
        </ul>
        <a href="login.php" class="btn btn-primary btn-full">Go to Login</a>
    </div>
</body>
</html>
