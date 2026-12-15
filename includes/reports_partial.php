<?php
/**
 * Shared Placement Reports Partial (used by Admin and Placement Officer)
 */
if (!defined('BASE_URL')) {
    exit('Direct access not allowed.');
}

// Handle CSV Export before sending HTML
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="campus_placement_report_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Roll Number', 'Student Name', 'Department', 'CGPA', 'Company', 'Job Role', 'Package', 'Application Status', 'Applied Date']);

    $csvRes = $conn->query(
        "SELECT s.roll_number, u.name AS student_name, s.department, s.cgpa,
                c.company_name, j.title AS job_title, j.salary_package, a.status, a.applied_at
         FROM applications a
         INNER JOIN students s ON a.student_id = s.id
         INNER JOIN users u ON s.user_id = u.id
         INNER JOIN jobs j ON a.job_id = j.id
         INNER JOIN companies c ON j.company_id = c.id
         ORDER BY a.applied_at DESC"
    );
    while ($row = $csvRes->fetch_assoc()) {
        fputcsv($out, [
            $row['roll_number'],
            $row['student_name'],
            $row['department'],
            $row['cgpa'],
            $row['company_name'],
            $row['job_title'],
            $row['salary_package'],
            $row['status'],
            $row['applied_at']
        ]);
    }
    fclose($out);
    exit;
}

$summary = $conn->query(
    "SELECT
        (SELECT COUNT(*) FROM students) AS total_students,
        (SELECT COUNT(*) FROM students WHERE is_verified = 1) AS verified_students,
        (SELECT COUNT(*) FROM companies WHERE approval_status = 'approved') AS approved_companies,
        (SELECT COUNT(*) FROM jobs WHERE verification_status = 'approved') AS approved_jobs,
        (SELECT COUNT(*) FROM applications) AS total_apps,
        (SELECT COUNT(DISTINCT student_id) FROM applications WHERE status = 'Selected') AS placed_students,
        (SELECT COUNT(*) FROM applications WHERE status = 'Rejected') AS rejected_apps"
)->fetch_assoc();

$placementRate = $summary['total_students'] > 0
    ? round(($summary['placed_students'] / $summary['total_students']) * 100, 1)
    : 0;

$deptReport = $conn->query(
    "SELECT s.department,
            COUNT(DISTINCT s.id) AS student_cnt,
            COUNT(DISTINCT a.id) AS app_cnt,
            COUNT(DISTINCT CASE WHEN a.status = 'Selected' THEN s.id END) AS placed_cnt
     FROM students s
     LEFT JOIN applications a ON a.student_id = s.id
     GROUP BY s.department
     ORDER BY placed_cnt DESC, student_cnt DESC"
);

$companyReport = $conn->query(
    "SELECT c.company_name, c.location,
            COUNT(DISTINCT j.id) AS job_cnt,
            COUNT(DISTINCT a.id) AS app_cnt,
            COUNT(DISTINCT CASE WHEN a.status = 'Shortlisted' THEN a.id END) AS shortlisted_cnt,
            COUNT(DISTINCT CASE WHEN a.status = 'Selected' THEN a.id END) AS selected_cnt
     FROM companies c
     LEFT JOIN jobs j ON j.company_id = c.id
     LEFT JOIN applications a ON a.job_id = j.id
     WHERE c.approval_status = 'approved'
     GROUP BY c.id
     ORDER BY selected_cnt DESC, app_cnt DESC"
);

$placedList = $conn->query(
    "SELECT u.name AS student_name, s.roll_number, s.department, s.cgpa,
            c.company_name, j.title AS job_title, j.salary_package, a.updated_at
     FROM applications a
     INNER JOIN students s ON a.student_id = s.id
     INNER JOIN users u ON s.user_id = u.id
     INNER JOIN jobs j ON a.job_id = j.id
     INNER JOIN companies c ON j.company_id = c.id
     WHERE a.status = 'Selected'
     ORDER BY a.updated_at DESC"
);

require_once __DIR__ . '/sidebar.php';
?>

<div class="flex-between mb-3 no-print">
    <div>
        <p class="text-muted" style="margin:0;">Comprehensive campus recruitment analytics and placement summary.</p>
    </div>
    <div class="flex-center">
        <a href="?export=csv" class="btn btn-success btn-sm">Download CSV Report</a>
        <button type="button" onclick="window.print()" class="btn btn-navy btn-sm">Print / Save PDF</button>
    </div>
</div>

<div class="grid grid-4 mb-3">
    <div class="stat-card">
        <div>
            <div class="stat-label">Placement Rate</div>
            <div class="stat-value"><?php echo $placementRate; ?>%</div>
        </div>
        <div class="stat-icon success">%</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Placed Students</div>
            <div class="stat-value"><?php echo (int)$summary['placed_students']; ?> / <?php echo (int)$summary['total_students']; ?></div>
        </div>
        <div class="stat-icon">P</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Verified Companies</div>
            <div class="stat-value"><?php echo (int)$summary['approved_companies']; ?></div>
        </div>
        <div class="stat-icon">C</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Total Applications</div>
            <div class="stat-value"><?php echo (int)$summary['total_apps']; ?></div>
        </div>
        <div class="stat-icon warning">A</div>
    </div>
</div>

<div class="grid grid-2 mb-3">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Department-Wise Placement Breakdown</h2>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Department</th>
                        <th>Students</th>
                        <th>Applications</th>
                        <th>Placed</th>
                        <th>% Placed</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $deptReport->fetch_assoc()): ?>
                    <?php $pct = $row['student_cnt'] > 0 ? round(($row['placed_cnt'] / $row['student_cnt']) * 100, 1) : 0; ?>
                    <tr>
                        <td><strong><?php echo e($row['department']); ?></strong></td>
                        <td><?php echo (int)$row['student_cnt']; ?></td>
                        <td><?php echo (int)$row['app_cnt']; ?></td>
                        <td><span class="badge badge-success"><?php echo (int)$row['placed_cnt']; ?></span></td>
                        <td><?php echo $pct; ?>%</td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Company-Wise Recruitment Summary</h2>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Company</th>
                        <th>Jobs</th>
                        <th>Applicants</th>
                        <th>Selected</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($comp = $companyReport->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?php echo e($comp['company_name']); ?></strong><br>
                            <span class="text-small text-muted"><?php echo e($comp['location'] ?: 'India'); ?></span>
                        </td>
                        <td><?php echo (int)$comp['job_cnt']; ?></td>
                        <td><?php echo (int)$comp['app_cnt']; ?></td>
                        <td><span class="badge badge-success"><?php echo (int)$comp['selected_cnt']; ?></span></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Selected Candidates List</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Roll No</th>
                    <th>Student Name</th>
                    <th>Department</th>
                    <th>CGPA</th>
                    <th>Company</th>
                    <th>Role</th>
                    <th>Package</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($placedList && $placedList->num_rows > 0): ?>
                <?php while ($p = $placedList->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo e($p['roll_number']); ?></td>
                        <td><strong><?php echo e($p['student_name']); ?></strong></td>
                        <td class="text-small"><?php echo e($p['department']); ?></td>
                        <td><?php echo e(number_format((float)$p['cgpa'], 2)); ?></td>
                        <td><?php echo e($p['company_name']); ?></td>
                        <td><?php echo e($p['job_title']); ?></td>
                        <td><span class="badge badge-success"><?php echo e($p['salary_package']); ?></span></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" class="text-muted">No selected candidates recorded yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
