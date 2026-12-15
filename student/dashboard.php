<?php
require_once __DIR__ . '/../config/auth.php';
require_role('student');

$student = get_student_by_user($conn, (int)$_SESSION['user_id']);
if (!$student) {
    set_flash('error', 'Student profile record not found.');
    redirect('logout.php');
}
$studentId = (int)$student['id'];
$pageTitle = 'Student Dashboard';

// Dashboard metrics
$totalJobs = (int)$conn->query(
    "SELECT COUNT(*) AS c FROM jobs j INNER JOIN companies c ON j.company_id = c.id
     WHERE j.verification_status = 'approved' AND j.is_active = 1 AND c.approval_status = 'approved' AND j.deadline >= CURDATE()"
)->fetch_assoc()['c'];

$stmtStats = $conn->prepare(
    "SELECT
        COUNT(*) AS total_applied,
        SUM(CASE WHEN status IN ('Shortlisted', 'Interview Scheduled') THEN 1 ELSE 0 END) AS shortlisted_cnt,
        SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) AS rejected_cnt,
        SUM(CASE WHEN status = 'Selected' THEN 1 ELSE 0 END) AS selected_cnt
     FROM applications WHERE student_id = ?"
);
$stmtStats->bind_param('i', $studentId);
$stmtStats->execute();
$stats = $stmtStats->get_result()->fetch_assoc();
$stmtStats->close();

// Recent approved opportunities
$recentJobs = $conn->query(
    "SELECT j.*, c.company_name
     FROM jobs j
     INNER JOIN companies c ON j.company_id = c.id
     WHERE j.verification_status = 'approved' AND j.is_active = 1 AND c.approval_status = 'approved'
     ORDER BY j.created_at DESC
     LIMIT 5"
);

// Recent applications
$stmtApps = $conn->prepare(
    "SELECT a.*, j.title AS job_title, c.company_name,
            i.interview_date, i.interview_time, i.mode, i.venue_or_link
     FROM applications a
     INNER JOIN jobs j ON a.job_id = j.id
     INNER JOIN companies c ON j.company_id = c.id
     LEFT JOIN interviews i ON i.application_id = a.id
     WHERE a.student_id = ?
     ORDER BY a.applied_at DESC
     LIMIT 5"
);
$stmtApps->bind_param('i', $studentId);
$stmtApps->execute();
$recentApps = $stmtApps->get_result();

// Placement announcements
$announcements = $conn->query(
    "SELECT title, message, created_at FROM announcements
     WHERE is_active = 1 AND audience IN ('all', 'students')
     ORDER BY created_at DESC LIMIT 3"
);

require_once __DIR__ . '/../includes/sidebar.php';
?>

<?php if (empty($student['resume_path'])): ?>
<div class="alert alert-warning">
    <span><strong>Action Recommended:</strong> You have not uploaded your PDF resume yet. Upload your resume before applying for jobs.</span>
    <a href="<?php echo e(url('student/profile.php')); ?>" class="btn btn-warning btn-sm">Upload Resume</a>
</div>
<?php endif; ?>

<div class="grid grid-4 mb-3">
    <div class="stat-card">
        <div>
            <div class="stat-label">Available Jobs</div>
            <div class="stat-value"><?php echo $totalJobs; ?></div>
        </div>
        <div class="stat-icon">J</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Jobs Applied</div>
            <div class="stat-value"><?php echo (int)($stats['total_applied'] ?? 0); ?></div>
        </div>
        <div class="stat-icon">A</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Shortlisted / Interview</div>
            <div class="stat-value"><?php echo (int)($stats['shortlisted_cnt'] ?? 0); ?></div>
        </div>
        <div class="stat-icon success">S</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Rejected</div>
            <div class="stat-value"><?php echo (int)($stats['rejected_cnt'] ?? 0); ?></div>
        </div>
        <div class="stat-icon danger">R</div>
    </div>
</div>

<div class="grid grid-3 mb-3">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">My Academic Profile</h2>
            <a href="<?php echo e(url('student/profile.php')); ?>" class="btn btn-outline btn-sm">Edit</a>
        </div>
        <p class="text-small"><strong>Name:</strong> <?php echo e($student['name']); ?></p>
        <p class="text-small"><strong>Roll Number:</strong> <?php echo e($student['roll_number']); ?></p>
        <p class="text-small"><strong>Department:</strong> <?php echo e($student['department']); ?></p>
        <p class="text-small"><strong>Year / Grad:</strong> <?php echo e($student['year_of_study']); ?> (<?php echo (int)$student['graduation_year']; ?>)</p>
        <p class="text-small"><strong>CGPA:</strong> <span class="badge badge-info"><?php echo e(number_format((float)$student['cgpa'], 2)); ?></span></p>
        <p class="text-small">
            <strong>Verification:</strong>
            <?php if ((int)$student['is_verified'] === 1): ?>
                <span class="badge badge-success">Verified</span>
            <?php else: ?>
                <span class="badge badge-warning">Pending Verification</span>
            <?php endif; ?>
        </p>
        <p class="text-small" style="margin-bottom:0;">
            <strong>Resume:</strong>
            <?php if (!empty($student['resume_path'])): ?>
                <a href="<?php echo e(url($student['resume_path'])); ?>" target="_blank" class="badge badge-success">View PDF</a>
            <?php else: ?>
                <span class="badge badge-danger">Not Uploaded</span>
            <?php endif; ?>
        </p>
    </div>

    <div class="card" style="grid-column: span 2;">
        <div class="card-header">
            <h2 class="card-title">Recent Placement Opportunities</h2>
            <a href="<?php echo e(url('student/jobs.php')); ?>" class="btn btn-primary btn-sm">Browse All Jobs</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Role &amp; Company</th>
                        <th>Package</th>
                        <th>Min CGPA</th>
                        <th>Eligibility</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($recentJobs && $recentJobs->num_rows > 0): ?>
                    <?php while ($job = $recentJobs->fetch_assoc()): ?>
                        <?php $elig = check_job_eligibility($student, $job); ?>
                        <tr>
                            <td>
                                <strong><?php echo e($job['title']); ?></strong><br>
                                <span class="text-small text-muted"><?php echo e($job['company_name']); ?> &bull; <?php echo e($job['location']); ?></span>
                            </td>
                            <td><?php echo e($job['salary_package']); ?></td>
                            <td><?php echo e(number_format((float)$job['min_cgpa'], 2)); ?></td>
                            <td>
                                <?php if ($elig['eligible']): ?>
                                    <span class="badge badge-success">Eligible</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Not Eligible</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?php echo e(url('student/job_details.php?id=' . (int)$job['id'])); ?>" class="btn btn-outline btn-sm">View</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-muted">No placement opportunities found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">My Application Statuses</h2>
            <a href="<?php echo e(url('student/applications.php')); ?>" class="btn btn-outline btn-sm">Track All</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Job &amp; Company</th>
                        <th>Status</th>
                        <th>Interview</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($recentApps && $recentApps->num_rows > 0): ?>
                    <?php while ($app = $recentApps->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?php echo e($app['job_title']); ?></strong><br>
                                <span class="text-small text-muted"><?php echo e($app['company_name']); ?></span>
                            </td>
                            <td><span class="badge <?php echo status_badge_class($app['status']); ?>"><?php echo e($app['status']); ?></span></td>
                            <td class="text-small">
                                <?php if (!empty($app['interview_date'])): ?>
                                    <?php echo e(format_date($app['interview_date'])); ?><br>
                                    <span class="text-muted"><?php echo e($app['mode']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="text-muted">You have not applied to any jobs yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Placement Announcements</h2>
            <a href="<?php echo e(url('announcements.php')); ?>" class="btn btn-outline btn-sm">View All</a>
        </div>
        <?php if ($announcements && $announcements->num_rows > 0): ?>
            <?php while ($ann = $announcements->fetch_assoc()): ?>
                <div style="padding:10px 0;border-bottom:1px solid var(--border-color);">
                    <div class="flex-between">
                        <strong style="color:var(--primary-dark);"><?php echo e($ann['title']); ?></strong>
                        <span class="text-small text-muted"><?php echo e(format_date($ann['created_at'])); ?></span>
                    </div>
                    <p class="text-small text-muted" style="margin:4px 0 0;"><?php echo e($ann['message']); ?></p>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="text-muted">No recent announcements.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

