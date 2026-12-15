<?php
require_once __DIR__ . '/config/auth.php';
$pageTitle = 'Available Jobs';

$q = trim($_GET['q'] ?? '');
$location = trim($_GET['location'] ?? '');
$jobType = trim($_GET['job_type'] ?? '');
$maxCgpa = trim($_GET['max_cgpa'] ?? '');

$where = ["j.verification_status = 'approved'", "j.is_active = 1", "c.approval_status = 'approved'"];
$params = [];
$types = '';

if ($q !== '') {
    $where[] = "(j.title LIKE ? OR c.company_name LIKE ? OR j.description LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}
if ($location !== '') {
    $where[] = "j.location LIKE ?";
    $params[] = '%' . $location . '%';
    $types .= 's';
}
if ($jobType !== '') {
    $where[] = "j.job_type = ?";
    $params[] = $jobType;
    $types .= 's';
}
if ($maxCgpa !== '' && is_numeric($maxCgpa)) {
    $where[] = "j.min_cgpa <= ?";
    $params[] = (float)$maxCgpa;
    $types .= 'd';
}

$sql = "SELECT j.*, c.company_name
        FROM jobs j
        INNER JOIN companies c ON j.company_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY j.created_at DESC";

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$jobs = $stmt->get_result();

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="flex-between mb-2">
            <div>
                <h1 class="section-title">Available Placement Opportunities</h1>
                <p class="section-subtitle">Explore verified full-time roles and campus internships.</p>
            </div>
            <?php if (is_logged_in() && $_SESSION['role'] === 'student'): ?>
                <a href="<?php echo e(url('student/jobs.php')); ?>" class="btn btn-primary">Open Student Job Filter</a>
            <?php endif; ?>
        </div>

        <form method="get" class="filter-bar">
            <div class="filter-item">
                <label class="form-label" for="q">Role or Company</label>
                <input type="text" id="q" name="q" class="form-control" value="<?php echo e($q); ?>" placeholder="e.g., AI/ML, TechVista">
            </div>
            <div class="filter-item">
                <label class="form-label" for="location">Location</label>
                <input type="text" id="location" name="location" class="form-control" value="<?php echo e($location); ?>" placeholder="e.g., Bengaluru, Pune">
            </div>
            <div class="filter-item">
                <label class="form-label" for="job_type">Job Type</label>
                <select id="job_type" name="job_type" class="form-control">
                    <option value="">All Types</option>
                    <option value="Full-Time" <?php echo $jobType === 'Full-Time' ? 'selected' : ''; ?>>Full-Time</option>
                    <option value="Internship" <?php echo $jobType === 'Internship' ? 'selected' : ''; ?>>Internship</option>
                    <option value="Part-Time" <?php echo $jobType === 'Part-Time' ? 'selected' : ''; ?>>Part-Time</option>
                </select>
            </div>
            <div class="filter-item">
                <label class="form-label" for="max_cgpa">My CGPA (Filter Eligible)</label>
                <input type="number" step="0.01" min="0" max="10" id="max_cgpa" name="max_cgpa" class="form-control" value="<?php echo e($maxCgpa); ?>" placeholder="e.g., 7.50">
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Filter Jobs</button>
                <a href="<?php echo e(url('jobs.php')); ?>" class="btn btn-outline">Reset</a>
            </div>
        </form>

        <div class="grid grid-3">
            <?php if ($jobs && $jobs->num_rows > 0): ?>
                <?php while ($job = $jobs->fetch_assoc()): ?>
                    <?php $isExpired = strtotime($job['deadline']) < strtotime(date('Y-m-d')); ?>
                    <div class="card job-card">
                        <div>
                            <div class="flex-between mb-1">
                                <span class="badge badge-info"><?php echo e($job['job_type']); ?></span>
                                <?php if ($isExpired): ?>
                                    <span class="badge badge-danger">Deadline Passed</span>
                                <?php else: ?>
                                    <span class="badge badge-success">Open</span>
                                <?php endif; ?>
                            </div>
                            <h3 style="margin:8px 0 4px;color:var(--primary-dark);"><?php echo e($job['title']); ?></h3>
                            <div class="text-small mb-2" style="font-weight:600;color:var(--primary);"><?php echo e($job['company_name']); ?></div>
                            <p class="text-small text-muted" style="margin:0 0 12px;">
                                <?php echo e(mb_strimwidth($job['description'], 0, 120, '...')); ?>
                            </p>
                            <div class="job-meta">
                                <span><strong>Package:</strong> <?php echo e($job['salary_package']); ?></span>
                                <span><strong>Location:</strong> <?php echo e($job['location']); ?></span>
                                <span><strong>Min CGPA:</strong> <?php echo e(number_format((float)$job['min_cgpa'], 2)); ?></span>
                                <span><strong>Deadline:</strong> <?php echo e(format_date($job['deadline'])); ?></span>
                            </div>
                        </div>
                        <div class="mt-2">
                            <a href="<?php echo e(url('job_details.php?id=' . (int)$job['id'])); ?>" class="btn btn-primary btn-sm" style="width:100%;">View Job Description</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card"><p class="text-muted">No matching jobs found. Try clearing some filters.</p></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

