<?php
require_once __DIR__ . '/../config/auth.php';
require_role('company');

$company = get_company_by_user($conn, (int)$_SESSION['user_id']);
if (!$company) {
    set_flash('error', 'Company profile not found.');
    redirect('logout.php');
}
$companyId = (int)$company['id'];
$pageTitle = 'Company Dashboard';

$stmtStats = $conn->prepare(
    "SELECT
        (SELECT COUNT(*) FROM jobs WHERE company_id = ?) AS total_jobs,
        COUNT(a.id) AS total_applicants,
        SUM(CASE WHEN a.status IN ('Shortlisted', 'Interview Scheduled') THEN 1 ELSE 0 END) AS shortlisted_cnt,
        SUM(CASE WHEN a.status = 'Selected' THEN 1 ELSE 0 END) AS selected_cnt
     FROM jobs j
     LEFT JOIN applications a ON a.job_id = j.id
     WHERE j.company_id = ?"
);
$stmtStats->bind_param('ii', $companyId, $companyId);
$stmtStats->execute();
$stats = $stmtStats->get_result()->fetch_assoc();
$stmtStats->close();

// Recent applications
$stmtApps = $conn->prepare(
    "SELECT a.id, a.status, a.applied_at, j.title AS job_title,
            u.name AS student_name, s.roll_number, s.department, s.cgpa
     FROM applications a
     INNER JOIN jobs j ON a.job_id = j.id
     INNER JOIN students s ON a.student_id = s.id
     INNER JOIN users u ON s.user_id = u.id
     WHERE j.company_id = ?
     ORDER BY a.applied_at DESC
     LIMIT 6"
);
$stmtApps->bind_param('i', $companyId);
$stmtApps->execute();
$recentApps = $stmtApps->get_result();

// Company's posted jobs
$stmtJobs = $conn->prepare(
    "SELECT j.*, (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS app_count
     FROM jobs j
     WHERE j.company_id = ?
     ORDER BY j.created_at DESC
     LIMIT 5"
);
$stmtJobs->bind_param('i', $companyId);
$stmtJobs->execute();
$myJobs = $stmtJobs->get_result();

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="grid grid-4 mb-3">
    <div class="stat-card">
        <div>
            <div class="stat-label">Total Jobs Posted</div>
            <div class="stat-value"><?php echo (int)($stats['total_jobs'] ?? 0); ?></div>
        </div>
        <div class="stat-icon">J</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Total Applicants</div>
            <div class="stat-value"><?php echo (int)($stats['total_applicants'] ?? 0); ?></div>
        </div>
        <div class="stat-icon">A</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Shortlisted / Interview</div>
            <div class="stat-value"><?php echo (int)($stats['shortlisted_cnt'] ?? 0); ?></div>
        </div>
        <div class="stat-icon warning">S</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Selected Students</div>
            <div class="stat-value"><?php echo (int)($stats['selected_cnt'] ?? 0); ?></div>
        </div>
        <div class="stat-icon success">H</div>
    </div>
</div>

<div class="card mb-3">
    <div class="flex-between">
        <div>
            <h2 class="card-title"><?php echo e($company['company_name']); ?></h2>
            <p class="text-small text-muted" style="margin:4px 0 0;">
                <?php echo e($company['industry']); ?> &bull; <?php echo e($company['location'] ?: 'India'); ?> &bull;
                Approval Status: <span class="badge <?php echo status_badge_class($company['approval_status']); ?>"><?php echo e(ucfirst($company['approval_status'])); ?></span>
            </p>
        </div>
        <div class="flex-center">
            <a href="<?php echo e(url('company/profile.php')); ?>" class="btn btn-outline btn-sm">Update Profile</a>
            <a href="<?php echo e(url('company/post_job.php')); ?>" class="btn btn-primary btn-sm">+ Post New Job</a>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Applications</h2>
            <a href="<?php echo e(url('company/applicants.php')); ?>" class="btn btn-outline btn-sm">Manage All</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Job Role</th>
                        <th>CGPA</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($recentApps && $recentApps->num_rows > 0): ?>
                    <?php while ($app = $recentApps->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?php echo e($app['student_name']); ?></strong><br>
                                <span class="text-small text-muted"><?php echo e($app['roll_number']); ?> &bull; <?php echo e($app['department']); ?></span>
                            </td>
                            <td class="text-small"><?php echo e($app['job_title']); ?></td>
                            <td><?php echo e(number_format((float)$app['cgpa'], 2)); ?></td>
                            <td><span class="badge <?php echo status_badge_class($app['status']); ?>"><?php echo e($app['status']); ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="text-muted">No applications received yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">My Posted Jobs</h2>
            <a href="<?php echo e(url('company/post_job.php')); ?>" class="btn btn-outline btn-sm">Manage Jobs</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Job Title</th>
                        <th>Verification</th>
                        <th>Applicants</th>
                        <th>Deadline</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($myJobs && $myJobs->num_rows > 0): ?>
                    <?php while ($job = $myJobs->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?php echo e($job['title']); ?></strong><br>
                                <span class="text-small text-muted"><?php echo e($job['salary_package']); ?></span>
                            </td>
                            <td><span class="badge <?php echo status_badge_class($job['verification_status']); ?>"><?php echo e(ucfirst($job['verification_status'])); ?></span></td>
                            <td><a href="<?php echo e(url('company/applicants.php?job_id=' . (int)$job['id'])); ?>" class="badge badge-info"><?php echo (int)$job['app_count']; ?> Applicants</a></td>
                            <td class="text-small"><?php echo e(format_date($job['deadline'])); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="text-muted">No jobs posted yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

