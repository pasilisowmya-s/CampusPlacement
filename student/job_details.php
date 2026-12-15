<?php
require_once __DIR__ . '/../config/auth.php';
require_role('student');

$student = get_student_by_user($conn, (int)$_SESSION['user_id']);
$studentId = (int)$student['id'];
$jobId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($jobId <= 0) {
    set_flash('error', 'Invalid job specified.');
    redirect('student/jobs.php');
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
    set_flash('error', 'Job not found or not yet verified.');
    redirect('student/jobs.php');
}

$appStmt = $conn->prepare("SELECT * FROM applications WHERE job_id = ? AND student_id = ? LIMIT 1");
$appStmt->bind_param('ii', $jobId, $studentId);
$appStmt->execute();
$existingApp = $appStmt->get_result()->fetch_assoc();
$appStmt->close();

$elig = check_job_eligibility($student, $job);
$pageTitle = $job['title'];

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="mb-2">
    <a href="<?php echo e(url('student/jobs.php')); ?>" class="btn btn-outline btn-sm">&larr; Back to Available Jobs</a>
</div>

<div class="grid grid-3">
    <div class="card" style="grid-column: span 2;">
        <div class="flex-between mb-2">
            <span class="badge badge-info"><?php echo e($job['job_type']); ?></span>
            <?php if ($elig['eligible']): ?>
                <span class="badge badge-success">You Are Eligible</span>
            <?php else: ?>
                <span class="badge badge-danger">Eligibility Not Met</span>
            <?php endif; ?>
        </div>

        <h2 style="margin:0 0 4px;color:var(--primary-dark);"><?php echo e($job['title']); ?></h2>
        <p style="font-weight:600;color:var(--primary);margin-top:0;"><?php echo e($job['company_name']); ?> &bull; <?php echo e($job['location']); ?></p>

        <hr style="border:none;border-top:1px solid var(--border-color);margin:16px 0;">

        <h3 style="margin-top:0;">Job Description</h3>
        <p style="white-space:pre-line;color:var(--text-secondary);"><?php echo e($job['description']); ?></p>

        <h3>Eligibility &amp; Requirements</h3>
        <p style="white-space:pre-line;color:var(--text-secondary);"><?php echo e($job['eligibility_criteria']); ?></p>

        <div class="grid grid-2 mt-2">
            <div class="card" style="background:var(--bg-muted);padding:14px;">
                <div class="text-small text-muted">Minimum CGPA Required</div>
                <strong><?php echo e(number_format((float)$job['min_cgpa'], 2)); ?></strong>
                <span class="text-small text-muted">(Yours: <?php echo e(number_format((float)$student['cgpa'], 2)); ?>)</span>
            </div>
            <div class="card" style="background:var(--bg-muted);padding:14px;">
                <div class="text-small text-muted">Eligible Departments</div>
                <strong><?php echo e($job['eligible_departments']); ?></strong>
            </div>
        </div>
    </div>

    <div>
        <div class="card mb-2">
            <h3 class="card-title mb-2">Apply for This Role</h3>
            <p class="text-small"><strong>Salary Package:</strong> <?php echo e($job['salary_package']); ?></p>
            <p class="text-small"><strong>Deadline:</strong> <?php echo e(format_date($job['deadline'])); ?></p>

            <?php if ($existingApp): ?>
                <div class="alert alert-info">
                    <span>Already Applied &mdash; Status: <strong><?php echo e($existingApp['status']); ?></strong></span>
                </div>
                <a href="<?php echo e(url('student/applications.php')); ?>" class="btn btn-outline" style="width:100%;">Track My Application</a>
            <?php elseif (!$elig['eligible']): ?>
                <div class="alert alert-error" style="display:block;">
                    <strong>Not Eligible to Apply:</strong>
                    <ul style="margin:6px 0 0;padding-left:18px;">
                        <?php foreach ($elig['reasons'] as $reason): ?>
                            <li><?php echo e($reason); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php else: ?>
                <form method="post" action="<?php echo e(url('student/apply.php')); ?>" enctype="multipart/form-data">
                    <input type="hidden" name="job_id" value="<?php echo (int)$job['id']; ?>">

                    <div class="form-group">
                        <label class="form-label" for="cover_note">Brief Cover Note (Optional)</label>
                        <textarea id="cover_note" name="cover_note" class="form-control" placeholder="Highlight your relevant projects or skills..."></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Resume PDF</label>
                        <?php if (!empty($student['resume_path'])): ?>
                            <div class="text-small mb-1">
                                Current Profile Resume: <a href="<?php echo e(url($student['resume_path'])); ?>" target="_blank">View PDF</a>
                            </div>
                            <input type="file" name="resume" class="form-control" accept=".pdf,application/pdf" data-pdf-only>
                            <div class="form-hint">Optional: upload a different PDF for this application, or leave blank to use your profile resume.</div>
                        <?php else: ?>
                            <input type="file" name="resume" class="form-control" accept=".pdf,application/pdf" data-pdf-only required>
                            <div class="form-hint">Upload your PDF resume (max 2 MB). It will also be saved to your profile.</div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width:100%;" data-confirm="Submit your application for this role?">Submit Application</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3 class="card-title mb-2">Company Overview</h3>
            <p class="text-small"><strong><?php echo e($job['company_name']); ?></strong></p>
            <p class="text-small text-muted"><?php echo e($job['company_description']); ?></p>
            <p class="text-small"><strong>Industry:</strong> <?php echo e($job['industry']); ?></p>
            <?php if (!empty($job['website'])): ?>
                <a href="<?php echo e($job['website']); ?>" target="_blank" rel="noopener noreferrer" class="text-small">Website &rarr;</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

