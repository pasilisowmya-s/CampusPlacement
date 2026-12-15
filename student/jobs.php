<?php
require_once __DIR__ . '/../config/auth.php';
require_role('student');

$student = get_student_by_user($conn, (int)$_SESSION['user_id']);
$studentId = (int)$student['id'];
$pageTitle = 'Placement Opportunities';

$q = trim($_GET['q'] ?? '');
$location = trim($_GET['location'] ?? '');
$jobType = trim($_GET['job_type'] ?? '');
$eligibleOnly = isset($_GET['eligible_only']) && $_GET['eligible_only'] === '1';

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

$sql = "SELECT j.*, c.company_name,
               (SELECT status FROM applications a WHERE a.job_id = j.id AND a.student_id = ? LIMIT 1) AS my_app_status
        FROM jobs j
        INNER JOIN companies c ON j.company_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY j.created_at DESC";

$fullTypes = 'i' . $types;
$fullParams = array_merge([$studentId], $params);

$stmt = $conn->prepare($sql);
$stmt->bind_param($fullTypes, ...$fullParams);
$stmt->execute();
$result = $stmt->get_result();

$jobList = [];
while ($row = $result->fetch_assoc()) {
    $elig = check_job_eligibility($student, $row);
    if ($eligibleOnly && !$elig['eligible']) {
        continue;
    }
    $row['eligibility'] = $elig;
    $jobList[] = $row;
}
$stmt->close();

require_once __DIR__ . '/../includes/sidebar.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-item">
        <label class="form-label" for="q">Search Company or Role</label>
        <input type="text" id="q" name="q" class="form-control" value="<?php echo e($q); ?>" placeholder="e.g., AI/ML, TechVista">
    </div>
    <div class="filter-item">
        <label class="form-label" for="location">Location</label>
        <input type="text" id="location" name="location" class="form-control" value="<?php echo e($location); ?>" placeholder="e.g., Bengaluru">
    </div>
    <div class="filter-item">
        <label class="form-label" for="job_type">Job Type</label>
        <select id="job_type" name="job_type" class="form-control">
            <option value="">All</option>
            <option value="Full-Time" <?php echo $jobType === 'Full-Time' ? 'selected' : ''; ?>>Full-Time</option>
            <option value="Internship" <?php echo $jobType === 'Internship' ? 'selected' : ''; ?>>Internship</option>
            <option value="Part-Time" <?php echo $jobType === 'Part-Time' ? 'selected' : ''; ?>>Part-Time</option>
        </select>
    </div>
    <div class="filter-item" style="flex:0 0 auto;padding-bottom:8px;">
        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-weight:600;">
            <input type="checkbox" name="eligible_only" value="1" <?php echo $eligibleOnly ? 'checked' : ''; ?>>
            Eligible Only (CGPA <?php echo e(number_format((float)$student['cgpa'], 2)); ?>)
        </label>
    </div>
    <div>
        <button type="submit" class="btn btn-primary">Search</button>
        <a href="<?php echo e(url('student/jobs.php')); ?>" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="grid grid-3">
    <?php if (!empty($jobList)): ?>
        <?php foreach ($jobList as $job): ?>
            <?php $elig = $job['eligibility']; ?>
            <div class="card job-card">
                <div>
                    <div class="flex-between mb-1">
                        <span class="badge badge-info"><?php echo e($job['job_type']); ?></span>
                        <?php if (!empty($job['my_app_status'])): ?>
                            <span class="badge <?php echo status_badge_class($job['my_app_status']); ?>"><?php echo e($job['my_app_status']); ?></span>
                        <?php elseif ($elig['eligible']): ?>
                            <span class="badge badge-success">Eligible</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Not Eligible</span>
                        <?php endif; ?>
                    </div>
                    <h3 style="margin:8px 0 4px;color:var(--primary-dark);"><?php echo e($job['title']); ?></h3>
                    <div class="text-small mb-2" style="font-weight:600;color:var(--primary);"><?php echo e($job['company_name']); ?></div>
                    <p class="text-small text-muted" style="margin:0 0 12px;">
                        <?php echo e(mb_strimwidth($job['description'], 0, 110, '...')); ?>
                    </p>
                    <div class="job-meta">
                        <span><strong>Package:</strong> <?php echo e($job['salary_package']); ?></span>
                        <span><strong>Location:</strong> <?php echo e($job['location']); ?></span>
                        <span><strong>Min CGPA:</strong> <?php echo e(number_format((float)$job['min_cgpa'], 2)); ?></span>
                        <span><strong>Deadline:</strong> <?php echo e(format_date($job['deadline'])); ?></span>
                    </div>
                </div>
                <div class="mt-2">
                    <a href="<?php echo e(url('student/job_details.php?id=' . (int)$job['id'])); ?>" class="btn btn-primary btn-sm" style="width:100%;">
                        <?php echo !empty($job['my_app_status']) ? 'View Application' : 'View Details &amp; Apply'; ?>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="card"><p class="text-muted">No matching jobs found.</p></div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

