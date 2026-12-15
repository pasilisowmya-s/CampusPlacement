<?php
require_once __DIR__ . '/../config/auth.php';
require_role('admin');

$pageTitle = 'Admin Dashboard';

$totalStudents = (int)$conn->query("SELECT COUNT(*) AS c FROM students")->fetch_assoc()['c'];
$totalCompanies = (int)$conn->query("SELECT COUNT(*) AS c FROM companies")->fetch_assoc()['c'];
$totalJobs = (int)$conn->query("SELECT COUNT(*) AS c FROM jobs")->fetch_assoc()['c'];
$totalApplications = (int)$conn->query("SELECT COUNT(*) AS c FROM applications")->fetch_assoc()['c'];
$totalSelected = (int)$conn->query("SELECT COUNT(*) AS c FROM applications WHERE status = 'Selected'")->fetch_assoc()['c'];

$pendingCompanies = (int)$conn->query("SELECT COUNT(*) AS c FROM companies WHERE approval_status = 'pending'")->fetch_assoc()['c'];
$pendingJobs = (int)$conn->query("SELECT COUNT(*) AS c FROM jobs WHERE verification_status = 'pending'")->fetch_assoc()['c'];

// Department-wise placement statistics
$deptStats = $conn->query(
    "SELECT s.department,
            COUNT(DISTINCT s.id) AS total_students,
            COUNT(DISTINCT CASE WHEN a.status = 'Selected' THEN s.id END) AS placed_students
     FROM students s
     LEFT JOIN applications a ON a.student_id = s.id
     GROUP BY s.department
     ORDER BY total_students DESC"
);

// Recent applications
$recentApps = $conn->query(
    "SELECT a.status, a.applied_at, u.name AS student_name, s.roll_number, j.title AS job_title, c.company_name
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

<?php if ($pendingCompanies > 0 || $pendingJobs > 0): ?>
<div class="alert alert-warning">
    <span>
        <strong>Pending Approvals:</strong>
        <?php echo $pendingCompanies; ?> company registration(s) and <?php echo $pendingJobs; ?> job posting(s) await review.
    </span>
    <div class="flex-center">
        <?php if ($pendingCompanies > 0): ?>
            <a href="<?php echo e(url('admin/companies.php?status=pending')); ?>" class="btn btn-warning btn-sm">Review Companies</a>
        <?php endif; ?>
        <?php if ($pendingJobs > 0): ?>
            <a href="<?php echo e(url('admin/jobs.php?status=pending')); ?>" class="btn btn-navy btn-sm">Verify Jobs</a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="grid grid-4 mb-3">
    <div class="stat-card">
        <div>
            <div class="stat-label">Total Students</div>
            <div class="stat-value"><?php echo $totalStudents; ?></div>
        </div>
        <div class="stat-icon">S</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Total Companies</div>
            <div class="stat-value"><?php echo $totalCompanies; ?></div>
        </div>
        <div class="stat-icon">C</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Total Job Postings</div>
            <div class="stat-value"><?php echo $totalJobs; ?></div>
        </div>
        <div class="stat-icon warning">J</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Selected / Applications</div>
            <div class="stat-value"><?php echo $totalSelected; ?> <span style="font-size:1rem;font-weight:500;color:var(--text-muted);">/ <?php echo $totalApplications; ?></span></div>
        </div>
        <div class="stat-icon success">P</div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Department-Wise Placement Statistics</h2>
            <a href="<?php echo e(url('admin/reports.php')); ?>" class="btn btn-outline btn-sm">Full Reports</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Department</th>
                        <th>Students</th>
                        <th>Placed</th>
                        <th>Rate</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($deptStats && $deptStats->num_rows > 0): ?>
                    <?php while ($row = $deptStats->fetch_assoc()): ?>
                        <?php $rate = $row['total_students'] > 0 ? round(($row['placed_students'] / $row['total_students']) * 100, 1) : 0; ?>
                        <tr>
                            <td><strong><?php echo e($row['department']); ?></strong></td>
                            <td><?php echo (int)$row['total_students']; ?></td>
                            <td><span class="badge badge-success"><?php echo (int)$row['placed_students']; ?></span></td>
                            <td><?php echo $rate; ?>%</td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="text-muted">No student records yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Applications</h2>
            <a href="<?php echo e(url('admin/applications.php')); ?>" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Company &amp; Role</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($recentApps && $recentApps->num_rows > 0): ?>
                    <?php while ($app = $recentApps->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?php echo e($app['student_name']); ?></strong><br>
                                <span class="text-small text-muted"><?php echo e($app['roll_number']); ?></span>
                            </td>
                            <td class="text-small">
                                <strong><?php echo e($app['job_title']); ?></strong><br>
                                <span class="text-muted"><?php echo e($app['company_name']); ?></span>
                            </td>
                            <td><span class="badge <?php echo status_badge_class($app['status']); ?>"><?php echo e($app['status']); ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="text-muted">No applications submitted yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

