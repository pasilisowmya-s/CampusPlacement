<?php
require_once __DIR__ . '/../config/auth.php';
require_role('student');

$student = get_student_by_user($conn, (int)$_SESSION['user_id']);
$studentId = (int)$student['id'];
$pageTitle = 'My Applications & Interviews';

$statusFilter = trim($_GET['status'] ?? '');
$where = ["a.student_id = ?"];
$params = [$studentId];
$types = 'i';

if ($statusFilter !== '') {
    $where[] = "a.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

$sql = "SELECT a.*, j.title AS job_title, j.salary_package, j.location, j.job_type,
               c.company_name,
               i.interview_date, i.interview_time, i.mode, i.venue_or_link, i.round_name, i.instructions, i.result_status
        FROM applications a
        INNER JOIN jobs j ON a.job_id = j.id
        INNER JOIN companies c ON j.company_id = c.id
        LEFT JOIN interviews i ON i.application_id = a.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY a.applied_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$applications = $stmt->get_result();

require_once __DIR__ . '/../includes/sidebar.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-item">
        <label class="form-label" for="status">Filter by Application Status</label>
        <select id="status" name="status" class="form-control">
            <option value="">All Applications</option>
            <?php foreach (['Applied', 'Shortlisted', 'Interview Scheduled', 'Selected', 'Rejected'] as $st): ?>
                <option value="<?php echo e($st); ?>" <?php echo $statusFilter === $st ? 'selected' : ''; ?>>
                    <?php echo e($st); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?php echo e(url('student/applications.php')); ?>" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Submitted Applications &amp; Interview Schedules</h2>
        <a href="<?php echo e(url('student/jobs.php')); ?>" class="btn btn-primary btn-sm">Apply to More Jobs</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Job &amp; Company</th>
                    <th>Package</th>
                    <th>Applied On</th>
                    <th>Current Status</th>
                    <th>Interview Schedule &amp; Results</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($applications && $applications->num_rows > 0): ?>
                <?php while ($app = $applications->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><a href="<?php echo e(url('student/job_details.php?id=' . (int)$app['job_id'])); ?>"><?php echo e($app['job_title']); ?></a></strong><br>
                            <span class="text-small text-muted"><?php echo e($app['company_name']); ?> &bull; <?php echo e($app['location']); ?></span>
                        </td>
                        <td><?php echo e($app['salary_package']); ?></td>
                        <td class="text-small"><?php echo e(format_date($app['applied_at'])); ?></td>
                        <td>
                            <span class="badge <?php echo status_badge_class($app['status']); ?>"><?php echo e($app['status']); ?></span>
                        </td>
                        <td class="text-small">
                            <?php if (!empty($app['interview_date'])): ?>
                                <strong><?php echo e($app['round_name']); ?></strong><br>
                                Date: <?php echo e(format_date($app['interview_date'])); ?> at <?php echo e(date('h:i A', strtotime($app['interview_time']))); ?><br>
                                Mode: <strong><?php echo e($app['mode']); ?></strong> &mdash;
                                <?php if (filter_var($app['venue_or_link'], FILTER_VALIDATE_URL)): ?>
                                    <a href="<?php echo e($app['venue_or_link']); ?>" target="_blank" rel="noopener noreferrer">Join Link</a>
                                <?php else: ?>
                                    <?php echo e($app['venue_or_link']); ?>
                                <?php endif; ?>
                                <br>
                                Interview Result: <span class="badge <?php echo status_badge_class($app['result_status']); ?>"><?php echo e($app['result_status']); ?></span>
                                <?php if (!empty($app['instructions'])): ?>
                                    <div class="text-muted mt-1">Note: <?php echo e($app['instructions']); ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">Not scheduled yet</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-small text-muted"><?php echo e($app['remarks'] ?: '-'); ?></td>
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

