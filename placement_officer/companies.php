<?php
require_once __DIR__ . '/../config/auth.php';
require_role('placement_officer');

$pageTitle = 'Registered Partner Companies';

$companies = $conn->query(
    "SELECT c.*, u.name AS contact_person, u.email,
            (SELECT COUNT(*) FROM jobs j WHERE j.company_id = c.id) AS total_jobs,
            (SELECT COUNT(*) FROM jobs j WHERE j.company_id = c.id AND j.verification_status = 'approved') AS approved_jobs
     FROM companies c
     INNER JOIN users u ON c.user_id = u.id
     ORDER BY c.company_name ASC"
);

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Registered Companies Directory</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Company Name</th>
                    <th>Contact</th>
                    <th>Industry &amp; Location</th>
                    <th>Jobs (Approved / Total)</th>
                    <th>Approval Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($companies && $companies->num_rows > 0): ?>
                <?php while ($c = $companies->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?php echo e($c['company_name']); ?></strong><br>
                            <span class="text-small text-muted"><?php echo e(mb_strimwidth($c['description'], 0, 90, '...')); ?></span>
                        </td>
                        <td class="text-small">
                            <?php echo e($c['contact_person']); ?><br>
                            <span class="text-muted"><?php echo e($c['email']); ?> &bull; <?php echo e($c['contact_number']); ?></span>
                        </td>
                        <td class="text-small">
                            <?php echo e($c['industry']); ?><br>
                            <span class="text-muted"><?php echo e($c['location'] ?: 'India'); ?></span>
                        </td>
                        <td><?php echo (int)$c['approved_jobs']; ?> / <?php echo (int)$c['total_jobs']; ?></td>
                        <td><span class="badge <?php echo status_badge_class($c['approval_status']); ?>"><?php echo e(ucfirst($c['approval_status'])); ?></span></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5" class="text-muted">No companies registered yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

