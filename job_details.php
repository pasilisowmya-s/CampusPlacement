<?php
require_once __DIR__ . '/config/auth.php';

$jobId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($jobId <= 0) {
    set_flash('error', 'Invalid job selected.');
    redirect('jobs.php');
}

$stmt = $conn->prepare(
    "SELECT j.*, c.company_name, c.description AS company_description, c.website, c.industry, c.contact_number
     FROM jobs j
     INNER JOIN companies c ON j.company_id = c.id
     WHERE j.id = ? AND j.verification_status = 'approved' AND c.approval_status = 'approved'
     LIMIT 1"
);
$stmt->bind_param('i', $jobId);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$job) {
    set_flash('error', 'Job posting not found or not yet verified.');
    redirect('jobs.php');
}

$pageTitle = $job['title'];
$isExpired = strtotime($job['deadline']) < strtotime(date('Y-m-d'));

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="mb-2">
            <a href="<?php echo e(url('jobs.php')); ?>" class="btn btn-outline btn-sm">&larr; Back to All Jobs</a>
        </div>

        <div class="grid grid-3">
            <div class="card" style="grid-column: span 2;">
                <div class="flex-between mb-2">
                    <div>
                        <span class="badge badge-info"><?php echo e($job['job_type']); ?></span>
                        <?php if (!$job['is_active'] || $isExpired): ?>
                            <span class="badge badge-danger">Closed / Expired</span>
                        <?php else: ?>
                            <span class="badge badge-success">Active Drive</span>
                        <?php endif; ?>
                    </div>
                    <span class="text-small text-muted">Posted <?php echo e(format_date($job['created_at'])); ?></span>
                </div>

                <h1 class="section-title" style="margin-bottom:4px;"><?php echo e($job['title']); ?></h1>
                <p style="font-weight:600;color:var(--primary);margin-top:0;"><?php echo e($job['company_name']); ?></p>

                <hr style="border:none;border-top:1px solid var(--border-color);margin:18px 0;">

                <h3 style="margin-top:0;color:var(--primary-dark);">Job Description</h3>
                <p style="white-space:pre-line;color:var(--text-secondary);"><?php echo e($job['description']); ?></p>

                <h3 style="color:var(--primary-dark);">Eligibility Criteria</h3>
                <p style="white-space:pre-line;color:var(--text-secondary);"><?php echo e($job['eligibility_criteria']); ?></p>

                <div class="grid grid-2 mt-2">
                    <div class="card" style="background:var(--bg-muted);padding:14px;">
                        <div class="text-small text-muted">Minimum Required CGPA</div>
                        <strong style="font-size:1.15rem;color:var(--primary-dark);"><?php echo e(number_format((float)$job['min_cgpa'], 2)); ?></strong>
                    </div>
                    <div class="card" style="background:var(--bg-muted);padding:14px;">
                        <div class="text-small text-muted">Eligible Departments</div>
                        <strong style="color:var(--primary-dark);"><?php echo e($job['eligible_departments']); ?></strong>
                    </div>
                </div>
            </div>

            <div>
                <div class="card mb-2">
                    <h3 class="card-title mb-2">Drive Summary</h3>
                    <p class="text-small"><strong>Salary Package:</strong> <?php echo e($job['salary_package']); ?></p>
                    <p class="text-small"><strong>Location:</strong> <?php echo e($job['location']); ?></p>
                    <p class="text-small"><strong>Job Type:</strong> <?php echo e($job['job_type']); ?></p>
                    <p class="text-small"><strong>Application Deadline:</strong> <?php echo e(format_date($job['deadline'])); ?></p>

                    <div class="mt-3">
                        <?php if (is_logged_in() && $_SESSION['role'] === 'student'): ?>
                            <a href="<?php echo e(url('student/job_details.php?id=' . (int)$job['id'])); ?>" class="btn btn-primary" style="width:100%;">Check Eligibility &amp; Apply</a>
                        <?php elseif (is_logged_in()): ?>
                            <a href="<?php echo e(url(dashboard_url_for_role($_SESSION['role']))); ?>" class="btn btn-outline" style="width:100%;">Go to Dashboard</a>
                        <?php else: ?>
                            <a href="<?php echo e(url('login.php')); ?>" class="btn btn-primary" style="width:100%;">Login as Student to Apply</a>
                            <p class="text-small text-muted text-center mt-1">New student? <a href="<?php echo e(url('register.php')); ?>">Create an account</a></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <h3 class="card-title mb-2">About <?php echo e($job['company_name']); ?></h3>
                    <p class="text-small text-muted"><?php echo e($job['company_description']); ?></p>
                    <p class="text-small"><strong>Industry:</strong> <?php echo e($job['industry']); ?></p>
                    <p class="text-small"><strong>Contact:</strong> <?php echo e($job['contact_number']); ?></p>
                    <?php if (!empty($job['website'])): ?>
                        <p class="text-small"><a href="<?php echo e($job['website']); ?>" target="_blank" rel="noopener noreferrer">Visit Company Website &rarr;</a></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

