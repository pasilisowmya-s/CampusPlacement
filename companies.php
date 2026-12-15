<?php
require_once __DIR__ . '/config/auth.php';
$pageTitle = 'Registered Companies';

$search = trim($_GET['q'] ?? '');
$sql = "SELECT c.*,
        (SELECT COUNT(*) FROM jobs j WHERE j.company_id = c.id AND j.verification_status = 'approved' AND j.is_active = 1) AS active_jobs
        FROM companies c
        WHERE c.approval_status = 'approved'";

if ($search !== '') {
    $sql .= " AND (c.company_name LIKE ? OR c.industry LIKE ? OR c.location LIKE ?)";
    $stmt = $conn->prepare($sql . " ORDER BY c.company_name ASC");
    $like = '%' . $search . '%';
    $stmt->bind_param('sss', $like, $like, $like);
    $stmt->execute();
    $companies = $stmt->get_result();
} else {
    $companies = $conn->query($sql . " ORDER BY c.company_name ASC");
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="flex-between mb-2">
            <div>
                <h1 class="section-title">Registered Partner Companies</h1>
                <p class="section-subtitle">Verified recruiters actively hiring through our Campus Placement Cell.</p>
            </div>
            <a href="<?php echo e(url('jobs.php')); ?>" class="btn btn-primary">Browse All Jobs</a>
        </div>

        <form method="get" class="filter-bar">
            <div class="filter-item">
                <label class="form-label" for="q">Search Company, Industry, or Location</label>
                <input type="text" id="q" name="q" class="form-control" value="<?php echo e($search); ?>" placeholder="e.g., TechVista, AI, Bengaluru">
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Search</button>
                <?php if ($search !== ''): ?>
                    <a href="<?php echo e(url('companies.php')); ?>" class="btn btn-outline">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="grid grid-3">
            <?php if ($companies && $companies->num_rows > 0): ?>
                <?php while ($comp = $companies->fetch_assoc()): ?>
                    <div class="card job-card">
                        <div>
                            <div class="flex-between mb-1">
                                <span class="badge badge-info"><?php echo e($comp['industry'] ?: 'Technology'); ?></span>
                                <span class="badge badge-success"><?php echo (int)$comp['active_jobs']; ?> Open Jobs</span>
                            </div>
                            <h3 style="margin:10px 0 6px;color:var(--primary-dark);"><?php echo e($comp['company_name']); ?></h3>
                            <p class="text-small text-muted" style="margin:0 0 12px;">
                                <?php echo e(mb_strimwidth($comp['description'], 0, 140, '...')); ?>
                            </p>
                            <div class="text-small text-muted">
                                <div><strong>Location:</strong> <?php echo e($comp['location'] ?: 'India'); ?></div>
                                <div><strong>Contact:</strong> <?php echo e($comp['contact_number']); ?></div>
                                <?php if (!empty($comp['website'])): ?>
                                    <div><strong>Website:</strong> <a href="<?php echo e($comp['website']); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($comp['website']); ?></a></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="mt-2">
                            <a href="<?php echo e(url('jobs.php?q=' . urlencode($comp['company_name']))); ?>" class="btn btn-outline btn-sm" style="width:100%;">View Company Jobs</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card"><p class="text-muted">No approved companies matched your search.</p></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

