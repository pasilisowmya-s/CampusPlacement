<?php
require_once __DIR__ . '/../config/auth.php';
require_role('admin');

$pageTitle = 'Manage Student Applications';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['application_id'], $_POST['status'])) {
    $appId = (int)$_POST['application_id'];
    $newStatus = $_POST['status'];
    $remarks = trim($_POST['remarks'] ?? '');
    $allowed = ['Applied', 'Shortlisted', 'Interview Scheduled', 'Selected', 'Rejected'];

    if (in_array($newStatus, $allowed, true)) {
        $old = $conn->query("SELECT status FROM applications WHERE id = " . $appId)->fetch_assoc();
        $stmt = $conn->prepare("UPDATE applications SET status = ?, remarks = ? WHERE id = ?");
        $stmt->bind_param('ssi', $newStatus, $remarks, $appId);
        $stmt->execute();
        $stmt->close();
        log_application_history($conn, $appId, $old['status'] ?? null, $newStatus, (int)$_SESSION['user_id'], 'Updated by Admin: ' . $remarks);
        set_flash('success', 'Application status updated.');
    }
    redirect('admin/applications.php');
}

$statusFilter = trim($_GET['status'] ?? '');
$sql = "SELECT a.*, u.name AS student_name, s.roll_number, s.department, s.cgpa,
               j.title AS job_title, c.company_name
        FROM applications a
        INNER JOIN students s ON a.student_id = s.id
        INNER JOIN users u ON s.user_id = u.id
        INNER JOIN jobs j ON a.job_id = j.id
        INNER JOIN companies c ON j.company_id = c.id";

if ($statusFilter !== '') {
    $stmt = $conn->prepare($sql . " WHERE a.status = ? ORDER BY a.applied_at DESC");
    $stmt->bind_param('s', $statusFilter);
    $stmt->execute();
    $apps = $stmt->get_result();
} else {
    $apps = $conn->query($sql . " ORDER BY a.applied_at DESC");
}

require_once __DIR__ . '/../includes/sidebar.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-item">
        <label class="form-label">Filter by Application Status</label>
        <select name="status" class="form-control">
            <option value="">All Applications</option>
            <?php foreach (['Applied', 'Shortlisted', 'Interview Scheduled', 'Selected', 'Rejected'] as $st): ?>
                <option value="<?php echo e($st); ?>" <?php echo $statusFilter === $st ? 'selected' : ''; ?>><?php echo e($st); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?php echo e(url('admin/applications.php')); ?>" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">All Campus Applications</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Dept / CGPA</th>
                    <th>Company &amp; Job</th>
                    <th>Applied On</th>
                    <th>Status</th>
                    <th>Update</th>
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
                        <td class="text-small"><?php echo e(format_date($app['applied_at'])); ?></td>
                        <td><span class="badge <?php echo status_badge_class($app['status']); ?>"><?php echo e($app['status']); ?></span></td>
                        <td>
                            <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                                <input type="hidden" name="application_id" value="<?php echo (int)$app['id']; ?>">
                                <select name="status" class="form-control" style="width:155px;padding:6px;">
                                    <?php foreach (['Applied', 'Shortlisted', 'Interview Scheduled', 'Selected', 'Rejected'] as $st): ?>
                                        <option value="<?php echo e($st); ?>" <?php echo $app['status'] === $st ? 'selected' : ''; ?>><?php echo e($st); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="remarks" class="form-control" style="width:140px;padding:6px;" value="<?php echo e($app['remarks']); ?>" placeholder="Remarks">
                                <button type="submit" class="btn btn-primary btn-sm">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" class="text-muted">No applications found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

