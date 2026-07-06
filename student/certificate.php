<?php
/**
 * Printable certificate page for students.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$id = (int) ($_GET['id'] ?? 0);
$user = current_user();

$cert = db_fetch_one(
    $conn,
    "SELECT * FROM certificates WHERE id = ? AND student_id = ? AND status = 'issued'",
    'ii',
    [$id, $user['id']]
);

if (!$cert) {
    die('Certificate not found or not yet issued.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Certificate - <?php echo e($cert['course_name']); ?></title>
    <style>
        body { font-family: Georgia, serif; background: #f8fafc; margin: 0; padding: 40px; }
        .cert { max-width: 900px; margin: 0 auto; background: #fff; border: 8px double #2563eb; padding: 60px; text-align: center; }
        h1 { color: #2563eb; font-size: 2.5rem; margin-bottom: 10px; }
        h2 { font-size: 1.8rem; margin: 30px 0 10px; }
        p { color: #64748b; font-size: 1.1rem; }
        .code { margin-top: 40px; font-size: 0.9rem; color: #94a3b8; }
        @media print { body { padding: 0; background: #fff; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:center;margin-bottom:20px;">
        <button onclick="window.print()" style="padding:12px 24px;background:#2563eb;color:#fff;border:none;border-radius:8px;cursor:pointer;">Print Certificate</button>
        <a href="certificates.php" style="margin-left:10px;">Back</a>
    </div>
    <div class="cert">
        <h1>EduLearn Academy</h1>
        <p>Certificate of Completion</p>
        <p>This is to certify that</p>
        <h2><?php echo e($cert['student_name']); ?></h2>
        <p>has successfully completed the course</p>
        <h2><?php echo e($cert['course_name']); ?></h2>
        <p>Completion Date: <?php echo date('F d, Y', strtotime($cert['completion_date'])); ?></p>
        <p class="code">Verification Code: <?php echo e($cert['certificate_code']); ?></p>
    </div>
</body>
</html>
