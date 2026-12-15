<?php
require_once __DIR__ . '/../config/auth.php';
require_role('admin');

$pageTitle = 'Manage Companies';

// Approve / Reject Company
if (isset($_GET['action'], $_GET['id'])) {
    $compId = (int)$_GET['id'];
    $act = $_GET['action'];

    $cStmt = $conn->prepare("SELECT user_id FROM companies WHERE id = ? LIMIT 1");
    $cStmt->bind_param('i', $compId);
    $cStmt->execute();
    $comp = $cStmt->get_result()->fetch_assoc();
    $cStmt->close();

    if ($comp) {
        if ($act === 'approve') {
            $conn->query("UPDATE companies SET approval_status = 'approved' WHERE id = " . $compId);
            $conn->query("UPDATE users SET status = 'active' WHERE id = " . (int)$comp['user_id']);
            set_flash('success', 'Company approved and activated for login and job posting.');
        } elseif ($act === 'reject') {
            $conn->query("UPDATE companies SET approval_status = 'rejected' WHERE id = " . $compId);
            $conn->query("UPDATE users SET status = 'rejected' WHERE id = " . (int)$comp['user_id']);
            set_flash('warning', 'Company registration rejected.');
        } elseif ($act === 'delete') {
            $conn->query("DELETE FROM users WHERE id = " . (int)$comp['user_id']);
            set_flash('success', 'Company account and its job postings deleted.');
        }
    }
    redirect('admin/companies.php');
}

$statusFilter = trim($_GET['status'] ?? '');
$sql = "SELECT c.*, u.name AS contact_person, u.email,
               (SELECT COUNT(*) FROM jobs j WHERE j.company_id = c.id) AS total_jobs
        FROM companies c
        INNER JOIN users u ON c.user_id = u.id";

if ($statusFilter !== '') {
    $stmt = $conn->prepare($sql . " WHERE c.approval_status = ? ORDER BY c.created_at DESC");
    $stmt->bind_param('s', $statusFilter);
    $stmt->execute();
    $companies = $stmt->get_result();
} else {
    $companies = $conn->query($sql . " ORDER BY c.created_at DESC");
}

require_once __DIR__ . '/../includes/sidebar.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-item">
        <label class="form-label">Filter by Approval Status</label>
        <select name="status" class="form-control">
            <option value="">All Companies</option>
            <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending Approval</option>
            <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved</option>
            <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
        </select>
    </div>
    <div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?php echo e(url('admin/companies.php')); ?>" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Registered Companies</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Company</th>
                    <th>Contact Person</th>
                    <th>Industry &amp; Location</th>
                    <th>Jobs</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($companies && $companies->num_rows > 0): ?>
                <?php while ($c = $companies->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?php echo e($c['company_name']); ?></strong><br>
                            <span class="text-small text-muted"><?php echo e(mb_strimwidth($c['description'], 0, 80, '...')); ?></span>
                        </td>
                        <td class="text-small">
                            <?php echo e($c['contact_person']); ?><br>
                            <span class="text-muted"><?php echo e($c['email']); ?> &bull; <?php echo e($c['contact_number']); ?></span>
                        </td>
                        <td class="text-small">
                            <?php echo e($c['industry']); ?><br>
                            <span class="text-muted"><?php echo e($c['location'] ?: 'India'); ?></span>
                        </td>
                        <td><?php echo (int)$c['total_jobs']; ?></td>
                        <td><span class="badge <?php echo status_badge_class($c['approval_status']); ?>"><?php echo e(ucfirst($c['approval_status'])); ?></span></td>
                        <td>
                            <?php if ($c['approval_status'] !== 'approved'): ?>
                                <a href="<?php echo e(url('admin/companies.php?action=approve&id=' . (int)$c['id'])); ?>" class="btn btn-success btn-sm">Approve</a>
                            <?php endif; ?>
                            <?php if ($c['approval_status'] !== 'rejected'): ?>
                                <a href="<?php echo e(url('admin/companies.php?action=reject&id=' . (int)$c['id'])); ?>" class="btn btn-warning btn-sm" data-confirm="Reject this company?">Reject</a>
                            <?php endif; ?>
                            <a href="<?php echo e(url('admin/companies.php?action=delete&id=' . (int)$c['id'])); ?>" class="btn btn-danger btn-sm" data-confirm="Delete this company permanently?">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" class="text-muted">No companies found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

