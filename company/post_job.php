<?php
require_once __DIR__ . '/../config/auth.php';
require_role('company');

$company = get_company_by_user($conn, (int)$_SESSION['user_id']);
$companyId = (int)$company['id'];
$pageTitle = 'Post & Manage Jobs';
$errors = [];

// Handle Delete or Toggle Active
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $delStmt = $conn->prepare("DELETE FROM jobs WHERE id = ? AND company_id = ?");
    $delStmt->bind_param('ii', $delId, $companyId);
    $delStmt->execute();
    $delStmt->close();
    set_flash('success', 'Job posting deleted successfully.');
    redirect('company/post_job.php');
}

if (isset($_GET['toggle'])) {
    $togId = (int)$_GET['toggle'];
    $togStmt = $conn->prepare("UPDATE jobs SET is_active = 1 - is_active WHERE id = ? AND company_id = ?");
    $togStmt->bind_param('ii', $togId, $companyId);
    $togStmt->execute();
    $togStmt->close();
    set_flash('success', 'Job active status updated.');
    redirect('company/post_job.php');
}

// Check if editing an existing job
$editJob = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $eStmt = $conn->prepare("SELECT * FROM jobs WHERE id = ? AND company_id = ? LIMIT 1");
    $eStmt->bind_param('ii', $editId, $companyId);
    $eStmt->execute();
    $editJob = $eStmt->get_result()->fetch_assoc();
    $eStmt->close();
}

// Handle Create / Update form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jobId = (int)($_POST['job_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $salaryPackage = trim($_POST['salary_package'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $jobType = trim($_POST['job_type'] ?? 'Full-Time');
    $eligibilityCriteria = trim($_POST['eligibility_criteria'] ?? '');
    $eligibleDepts = trim($_POST['eligible_departments'] ?? 'All Departments');
    $minCgpa = (float)($_POST['min_cgpa'] ?? 0);
    $deadline = trim($_POST['deadline'] ?? '');

    if ($title === '' || $description === '' || $salaryPackage === '' || $location === '' || $eligibilityCriteria === '' || $deadline === '') {
        $errors[] = 'Please fill in all required job details.';
    }
    if ($minCgpa < 0 || $minCgpa > 10) {
        $errors[] = 'Minimum CGPA must be between 0.00 and 10.00.';
    }

    if (empty($errors)) {
        if ($jobId > 0) {
            $uStmt = $conn->prepare(
                "UPDATE jobs
                 SET title = ?, description = ?, salary_package = ?, location = ?, job_type = ?,
                     eligibility_criteria = ?, eligible_departments = ?, min_cgpa = ?, deadline = ?
                 WHERE id = ? AND company_id = ?"
            );
            $uStmt->bind_param(
                'sssssssdsii',
                $title, $description, $salaryPackage, $location, $jobType,
                $eligibilityCriteria, $eligibleDepts, $minCgpa, $deadline, $jobId, $companyId
            );
            $uStmt->execute();
            $uStmt->close();
            set_flash('success', 'Job posting updated successfully.');
        } else {
            $iStmt = $conn->prepare(
                "INSERT INTO jobs (company_id, title, description, salary_package, location, job_type, eligibility_criteria, eligible_departments, min_cgpa, deadline, verification_status, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 1)"
            );
            $iStmt->bind_param(
                'isssssssds',
                $companyId, $title, $description, $salaryPackage, $location, $jobType,
                $eligibilityCriteria, $eligibleDepts, $minCgpa, $deadline
            );
            $iStmt->execute();
            $iStmt->close();
            set_flash('success', 'Job posted! It is now pending verification by the Admin or Placement Officer.');
        }
        redirect('company/post_job.php');
    }
}

$jobsStmt = $conn->prepare(
    "SELECT j.*, (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS app_count
     FROM jobs j WHERE j.company_id = ? ORDER BY j.created_at DESC"
);
$jobsStmt->bind_param('i', $companyId);
$jobsStmt->execute();
$myJobs = $jobsStmt->get_result();

require_once __DIR__ . '/../includes/sidebar.php';
?>

<?php if (!empty($errors)): ?>
<div class="alert alert-error">
    <div>
        <?php foreach ($errors as $err): ?>
            <div>&bull; <?php echo e($err); ?></div>
        <?php endforeach; ?>
    </div>
    <button type="button" class="alert-close">&times;</button>
</div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-header">
        <h2 class="card-title"><?php echo $editJob ? 'Edit Job Posting' : 'Post a New Placement Opportunity'; ?></h2>
        <?php if ($editJob): ?>
            <a href="<?php echo e(url('company/post_job.php')); ?>" class="btn btn-outline btn-sm">Cancel Edit</a>
        <?php endif; ?>
    </div>

    <form method="post">
        <input type="hidden" name="job_id" value="<?php echo (int)($editJob['id'] ?? 0); ?>">

        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="title">Job Title *</label>
                <input type="text" id="title" name="title" class="form-control" required value="<?php echo e($editJob['title'] ?? ($_POST['title'] ?? '')); ?>" placeholder="e.g., Junior AI/ML Engineer">
            </div>
            <div class="form-group">
                <label class="form-label" for="salary_package">Salary Package / Stipend *</label>
                <input type="text" id="salary_package" name="salary_package" class="form-control" required value="<?php echo e($editJob['salary_package'] ?? ($_POST['salary_package'] ?? '')); ?>" placeholder="e.g., 8.5 LPA or 35,000 / Month">
            </div>
        </div>

        <div class="grid grid-3">
            <div class="form-group">
                <label class="form-label" for="location">Job Location *</label>
                <input type="text" id="location" name="location" class="form-control" required value="<?php echo e($editJob['location'] ?? ($_POST['location'] ?? '')); ?>" placeholder="e.g., Bengaluru">
            </div>
            <div class="form-group">
                <label class="form-label" for="job_type">Job Type *</label>
                <?php $curType = $editJob['job_type'] ?? ($_POST['job_type'] ?? 'Full-Time'); ?>
                <select id="job_type" name="job_type" class="form-control" required>
                    <option value="Full-Time" <?php echo $curType === 'Full-Time' ? 'selected' : ''; ?>>Full-Time</option>
                    <option value="Internship" <?php echo $curType === 'Internship' ? 'selected' : ''; ?>>Internship</option>
                    <option value="Part-Time" <?php echo $curType === 'Part-Time' ? 'selected' : ''; ?>>Part-Time</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="min_cgpa">Minimum CGPA Required *</label>
                <input type="number" step="0.01" min="0" max="10" id="min_cgpa" name="min_cgpa" class="form-control" required value="<?php echo e($editJob['min_cgpa'] ?? ($_POST['min_cgpa'] ?? '7.00')); ?>">
            </div>
        </div>

        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="eligible_departments">Eligible Departments *</label>
                <input type="text" id="eligible_departments" name="eligible_departments" class="form-control" required value="<?php echo e($editJob['eligible_departments'] ?? ($_POST['eligible_departments'] ?? 'All Departments')); ?>" placeholder="e.g., CSE (AI & ML), Computer Science (CSE) or All Departments">
            </div>
            <div class="form-group">
                <label class="form-label" for="deadline">Application Deadline *</label>
                <input type="date" id="deadline" name="deadline" class="form-control" required value="<?php echo e($editJob['deadline'] ?? ($_POST['deadline'] ?? date('Y-m-d', strtotime('+30 days')))); ?>">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="description">Job Description &amp; Responsibilities *</label>
            <textarea id="description" name="description" class="form-control" required placeholder="Describe role, tech stack, and growth opportunities..."><?php echo e($editJob['description'] ?? ($_POST['description'] ?? '')); ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label" for="eligibility_criteria">Detailed Eligibility Criteria *</label>
            <textarea id="eligibility_criteria" name="eligibility_criteria" class="form-control" required placeholder="Specify backlog policy, required skills, and selection rounds..."><?php echo e($editJob['eligibility_criteria'] ?? ($_POST['eligibility_criteria'] ?? '')); ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">
            <?php echo $editJob ? 'Update Job Posting' : 'Submit Job Posting for Verification'; ?>
        </button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">My Company Job Postings</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Title &amp; Type</th>
                    <th>Package</th>
                    <th>Min CGPA</th>
                    <th>Deadline</th>
                    <th>Verification</th>
                    <th>Active</th>
                    <th>Applicants</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($myJobs && $myJobs->num_rows > 0): ?>
                <?php while ($job = $myJobs->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?php echo e($job['title']); ?></strong><br>
                            <span class="text-small text-muted"><?php echo e($job['job_type']); ?> &bull; <?php echo e($job['location']); ?></span>
                        </td>
                        <td><?php echo e($job['salary_package']); ?></td>
                        <td><?php echo e(number_format((float)$job['min_cgpa'], 2)); ?></td>
                        <td class="text-small"><?php echo e(format_date($job['deadline'])); ?></td>
                        <td><span class="badge <?php echo status_badge_class($job['verification_status']); ?>"><?php echo e(ucfirst($job['verification_status'])); ?></span></td>
                        <td>
                            <a href="<?php echo e(url('company/post_job.php?toggle=' . (int)$job['id'])); ?>" class="badge <?php echo (int)$job['is_active'] === 1 ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo (int)$job['is_active'] === 1 ? 'Active' : 'Closed'; ?>
                            </a>
                        </td>
                        <td><a href="<?php echo e(url('company/applicants.php?job_id=' . (int)$job['id'])); ?>" class="badge badge-info"><?php echo (int)$job['app_count']; ?> View</a></td>
                        <td>
                            <a href="<?php echo e(url('company/post_job.php?edit=' . (int)$job['id'])); ?>" class="btn btn-outline btn-sm">Edit</a>
                            <a href="<?php echo e(url('company/post_job.php?delete=' . (int)$job['id'])); ?>" class="btn btn-danger btn-sm" data-confirm="Delete this job posting and all its applications?">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="8" class="text-muted">You have not posted any jobs yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

