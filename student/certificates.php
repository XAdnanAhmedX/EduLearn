<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$user = current_user();
$certs = db_fetch_all($conn, 'SELECT * FROM certificates WHERE student_id = ? ORDER BY created_at DESC', 'i', [$user['id']]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Certificates - EduLearn</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <nav class="navbar"><div class="container nav-content">
        <a href="../index.html" class="logo"><div class="logo-box"><i data-lucide="graduation-cap"></i></div><span>EduLearn</span></a>
        <?php echo nav_user_block($user, 'Student Account'); ?>
    </div></nav>
    <div class="container dashboard-container">
        <?php echo student_sidebar('certificates'); ?>
        <main class="main-content">
            <header class="mb-20"><h1>My Achievements</h1><p class="stat-label">View and download your earned certificates.</p></header>
            <div class="course-grid">
                <?php if (empty($certs)): ?>
                    <div class="card text-center" style="padding:40px;"><p class="stat-label">Complete courses to earn certificates.</p></div>
                <?php else: ?>
                    <?php foreach ($certs as $c): ?>
                    <div class="card text-center" style="padding:40px;border-top:4px solid <?php echo $c['status']==='issued'?'var(--success-green)':'var(--warning-yellow)'; ?>;">
                        <div class="stat-icon" style="background:#f0fdf4;color:var(--success-green);margin:0 auto 20px;width:80px;height:80px;"><i data-lucide="award" style="width:40px;height:40px;"></i></div>
                        <h3><?php echo e($c['course_name']); ?></h3>
                        <p class="stat-label">Completed on <?php echo date('F d, Y', strtotime($c['completion_date'])); ?></p>
                        <span style="display:inline-block;margin-top:10px;padding:4px 12px;background:<?php echo $c['status']==='issued'?'#dcfce7':'#fef9c3'; ?>;color:<?php echo $c['status']==='issued'?'#15803d':'#92400e'; ?>;border-radius:20px;font-size:0.75rem;font-weight:700;"><?php echo strtoupper(e($c['status'])); ?></span>
                        <?php if ($c['status'] === 'issued'): ?>
                            <a href="certificate.php?id=<?php echo (int)$c['id']; ?>" target="_blank" class="btn btn-primary btn-full mt-20"><i data-lucide="download"></i> View / Print Certificate</a>
                        <?php else: ?>
                            <button class="btn btn-outline btn-full mt-20" disabled>Awaiting Admin Approval</button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <?php echo page_footer_scripts(); ?>
</body>
</html>
