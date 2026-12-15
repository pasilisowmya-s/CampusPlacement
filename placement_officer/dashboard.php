<?php
require_once __DIR__ . '/../config/auth.php';
require_role('placement_officer');

$pageTitle = 'Placement Officer Dashboard';

$totalStudents = (int)$conn->query("SELECT COUNT(*) AS c FROM students")->fetch_assoc()['c'];
$unverifiedStudents = (int)$conn->query("SELECT COUNT(*) AS c FROM students WHERE is_verified = 0")->fetch_assoc()['c'];
$pendingJobs = (int)$conn->query("SELECT COUNT(*) AS c FROM jobs WHERE verification_status = 'pending'")->fetch_assoc()['c'];
$scheduledInterviews = (int)$conn->query("SELECT COUNT(*) AS c FROM interviews WHERE result_status = 'Scheduled'")->fetch_assoc()['c'];
$selectedCount = (int)$conn->query("SELECT COUNT(*) AS c FROM applications WHERE status = 'Selected'")->fetch_assoc()['c'];
$rejectedCount = (int)$conn->query("SELECT COUNT(*) AS c FROM applications WHERE status = 'Rejected'")->fetch_assoc()['c'];

$upcomingInterviews = $conn->query(
    "SELECT i.*, u.name AS student_name, s.roll_number, j.title AS job_title, c.company_name
     FROM interviews i
     INNER JOIN applications a ON i.application_id = a.id
     INNER JOIN students s ON a.student_id = s.id
     INNER JOIN users u ON s.user_id = u.id
     INNER JOIN jobs j ON a.job_id = j.id
     INNER JOIN companies c ON j.company_id = c.id
     ORDER BY i.interview_date ASC, i.interview_time ASC
     LIMIT 6"
);

$recentApps = $conn->query(
    "SELECT a.status, a.applied_at, u.name AS student_name, s.department, j.title AS job_title, c.company_name
     FROM applications a
     INNER JOIN students s ON a.student_id = s.id
     INNER JOIN users u ON s.user_id = u.id
     INNER JOIN jobs j ON a.job_id = j.id
     INNER JOIN companies c ON j.company_id = c.id
     ORDER BY a.applied_at DESC
     LIMIT 6"
);

require_once __DIR__ . '/../includes/sidebar.php';
?>

<?php if ($unverifiedStudents > 0 || $pendingJobs > 0): ?>
<div class="alert alert-warning">
    <span>
        <strong>Officer Attention:</strong>
        <?php echo $unverifiedStudents; ?> unverified student profile(s) and <?php echo $pendingJobs; ?> pending job posting(s) require verification.
    </span>
    <div class="flex-center">
        <?php if ($unverifiedStudents > 0): ?>
            <a href="<?php echo e(url('placement_officer/students.php?verified=0')); ?>" class="btn btn-warning btn-sm">Verify Students</a>
        <?php endif; ?>
        <?php if ($pendingJobs > 0): ?>
            <a href="<?php echo e(url('placement_officer/jobs.php?status=pending')); ?>" class="btn btn-navy btn-sm">Verify Jobs</a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="grid grid-4 mb-3">
    <div class="stat-card">
        <div>
            <div class="stat-label">Registered Students</div>
            <div class="stat-value"><?php echo $totalStudents; ?></div>
        </div>
        <div class="stat-icon">S</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Scheduled Interviews</div>
            <div class="stat-value"><?php echo $scheduledInterviews; ?></div>
        </div>
        <div class="stat-icon warning">I</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Selected Students</div>
            <div class="stat-value"><?php echo $selectedCount; ?></div>
        </div>
        <div class="stat-icon success">P</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Rejected Applications</div>
            <div class="stat-value"><?php echo $rejectedCount; ?></div>
        </div>
        <div class="stat-icon danger">R</div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Interview Schedules</h2>
            <a href="<?php echo e(url('placement_officer/interviews.php')); ?>" class="btn btn-outline btn-sm">Manage Interviews</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Candidate</th>
                        <th>Company &amp; Role</th>
                        <th>Date &amp; Mode</th>
                        <th>Result</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($upcomingInterviews && $upcomingInterviews->num_rows > 0): ?>
                    <?php while ($int = $upcomingInterviews->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?php echo e($int['student_name']); ?></strong><br>
                                <span class="text-small text-muted"><?php echo e($int['roll_number']); ?></span>
                            </td>
                            <td class="text-small">
                                <strong><?php echo e($int['job_title']); ?></strong><br>
                                <span class="text-muted"><?php echo e($int['company_name']); ?></span>
                            </td>
                            <td class="text-small">
                                <?php echo e(format_date($int['interview_date'])); ?><br>
                                <span class="text-muted"><?php echo e($int['mode']); ?></span>
                            </td>
                            <td><span class="badge <?php echo status_badge_class($int['result_status']); ?>"><?php echo e($int['result_status']); ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="text-muted">No interviews scheduled.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Recruitment Activity</h2>
            <a href="<?php echo e(url('placement_officer/applications.php')); ?>" class="btn btn-outline btn-sm">Monitor All</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Role &amp; Company</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($recentApps && $recentApps->num_rows > 0): ?>
                    <?php while ($app = $recentApps->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?php echo e($app['student_name']); ?></strong><br>
                                <span class="text-small text-muted"><?php echo e($app['department']); ?></span>
                            </td>
                            <td class="text-small">
                                <strong><?php echo e($app['job_title']); ?></strong><br>
                                <span class="text-muted"><?php echo e($app['company_name']); ?></span>
                            </td>
                            <td><span class="badge <?php echo status_badge_class($app['status']); ?>"><?php echo e($app['status']); ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="text-muted">No recent recruitment activity.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

