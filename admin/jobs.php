<?php
require_once __DIR__ . '/../config/auth.php';
require_role('admin');

$pageTitle = 'Manage Job Postings';

if (isset($_GET['action'], $_GET['id'])) {
    $jobId = (int)$_GET['id'];
    $act = $_GET['action'];

    if ($act === 'approve') {
        $conn->query("UPDATE jobs SET verification_status = 'approved' WHERE id = " . $jobId);
        set_flash('success', 'Job posting verified and published to students.');
    } elseif ($act === 'reject') {
        $conn->query("UPDATE jobs SET verification_status = 'rejected' WHERE id = " . $jobId);
        set_flash('warning', 'Job posting rejected.');
    } elseif ($act === 'toggle') {
        $conn->query("UPDATE jobs SET is_active = 1 - is_active WHERE id = " . $jobId);
        set_flash('info', 'Job active state toggled.');
    } elseif ($act === 'delete') {
        $conn->query("DELETE FROM jobs WHERE id = " . $jobId);
        set_flash('success', 'Job posting removed permanently.');
    }
    redirect('admin/jobs.php');
}

$statusFilter = trim($_GET['status'] ?? '');
$sql = "SELECT j.*, c.company_name,
               (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS app_count
        FROM jobs j
        INNER JOIN companies c ON j.company_id = c.id";

if ($statusFilter !== '') {
    $stmt = $conn->prepare($sql . " WHERE j.verification_status = ? ORDER BY j.created_at DESC");
    $stmt->bind_param('s', $statusFilter);
    $stmt->execute();
    $jobs = $stmt->get_result();
} else {
    $jobs = $conn->query($sql . " ORDER BY j.created_at DESC");
}

require_once __DIR__ . '/../includes/sidebar.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-item">
        <label class="form-label">Filter by Verification Status</label>
        <select name="status" class="form-control">
            <option value="">All Job Postings</option>
            <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending Verification</option>
            <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved</option>
            <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
        </select>
    </div>
    <div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?php echo e(url('admin/jobs.php')); ?>" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">All Job Postings</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Job &amp; Company</th>
                    <th>Package / Min CGPA</th>
                    <th>Deadline</th>
                    <th>Verification</th>
                    <th>Active</th>
                    <th>Applications</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($jobs && $jobs->num_rows > 0): ?>
                <?php while ($job = $jobs->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?php echo e($job['title']); ?></strong><br>
                            <span class="text-small text-muted"><?php echo e($job['company_name']); ?> &bull; <?php echo e($job['job_type']); ?> &bull; <?php echo e($job['location']); ?></span>
                        </td>
                        <td class="text-small">
                            <?php echo e($job['salary_package']); ?><br>
                            <span class="text-muted">Min CGPA: <?php echo e(number_format((float)$job['min_cgpa'], 2)); ?></span>
                        </td>
                        <td class="text-small"><?php echo e(format_date($job['deadline'])); ?></td>
                        <td><span class="badge <?php echo status_badge_class($job['verification_status']); ?>"><?php echo e(ucfirst($job['verification_status'])); ?></span></td>
                        <td>
                            <a href="<?php echo e(url('admin/jobs.php?action=toggle&id=' . (int)$job['id'])); ?>" class="badge <?php echo (int)$job['is_active'] === 1 ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo (int)$job['is_active'] === 1 ? 'Active' : 'Closed'; ?>
                            </a>
                        </td>
                        <td><?php echo (int)$job['app_count']; ?></td>
                        <td>
                            <?php if ($job['verification_status'] !== 'approved'): ?>
                                <a href="<?php echo e(url('admin/jobs.php?action=approve&id=' . (int)$job['id'])); ?>" class="btn btn-success btn-sm">Approve</a>
                            <?php endif; ?>
                            <?php if ($job['verification_status'] !== 'rejected'): ?>
                                <a href="<?php echo e(url('admin/jobs.php?action=reject&id=' . (int)$job['id'])); ?>" class="btn btn-warning btn-sm">Reject</a>
                            <?php endif; ?>
                            <a href="<?php echo e(url('admin/jobs.php?action=delete&id=' . (int)$job['id'])); ?>" class="btn btn-danger btn-sm" data-confirm="Remove this job posting permanently?">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" class="text-muted">No job postings found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

