<?php
require_once __DIR__ . '/../config/auth.php';
require_role('placement_officer');

$pageTitle = 'Monitor Student Applications';

$statusFilter = trim($_GET['status'] ?? '');
$deptFilter = trim($_GET['dept'] ?? '');

$where = ["1=1"];
$params = [];
$types = '';

if ($statusFilter !== '') {
    $where[] = "a.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}
if ($deptFilter !== '') {
    $where[] = "s.department = ?";
    $params[] = $deptFilter;
    $types .= 's';
}

$sql = "SELECT a.*, u.name AS student_name, s.roll_number, s.department, s.cgpa,
               j.title AS job_title, j.salary_package, c.company_name
        FROM applications a
        INNER JOIN students s ON a.student_id = s.id
        INNER JOIN users u ON s.user_id = u.id
        INNER JOIN jobs j ON a.job_id = j.id
        INNER JOIN companies c ON j.company_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY a.applied_at DESC";

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$apps = $stmt->get_result();

require_once __DIR__ . '/../includes/sidebar.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-item">
        <label class="form-label">Filter by Status</label>
        <select name="status" class="form-control">
            <option value="">All Statuses</option>
            <?php foreach (['Applied', 'Shortlisted', 'Interview Scheduled', 'Selected', 'Rejected'] as $st): ?>
                <option value="<?php echo e($st); ?>" <?php echo $statusFilter === $st ? 'selected' : ''; ?>><?php echo e($st); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-item">
        <label class="form-label">Filter by Department</label>
        <select name="dept" class="form-control">
            <option value="">All Departments</option>
            <?php foreach (get_departments() as $dept): ?>
                <option value="<?php echo e($dept); ?>" <?php echo $deptFilter === $dept ? 'selected' : ''; ?>><?php echo e($dept); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?php echo e(url('placement_officer/applications.php?status=Selected')); ?>" class="btn btn-success">Selected</a>
        <a href="<?php echo e(url('placement_officer/applications.php?status=Rejected')); ?>" class="btn btn-danger">Rejected</a>
        <a href="<?php echo e(url('placement_officer/applications.php')); ?>" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Recruitment Tracking &amp; Applications</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Department / CGPA</th>
                    <th>Company &amp; Role</th>
                    <th>Package</th>
                    <th>Status</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($apps && $apps->num_rows > 0): ?>
                <?php while ($app = $apps->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?php echo e($app['student_name']); ?></strong><br>
                            <span class="text-small text-muted"><?php echo e($app['roll_number']); ?></span>
                        </td>
                        <td class="text-small">
                            <?php echo e($app['department']); ?><br>
                            CGPA: <?php echo e(number_format((float)$app['cgpa'], 2)); ?>
                        </td>
                        <td class="text-small">
                            <strong><?php echo e($app['job_title']); ?></strong><br>
                            <span class="text-muted"><?php echo e($app['company_name']); ?></span>
                        </td>
                        <td><?php echo e($app['salary_package']); ?></td>
                        <td><span class="badge <?php echo status_badge_class($app['status']); ?>"><?php echo e($app['status']); ?></span></td>
                        <td class="text-small text-muted"><?php echo e($app['remarks'] ?: '-'); ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" class="text-muted">No applications match the filter.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

