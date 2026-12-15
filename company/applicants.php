<?php
require_once __DIR__ . '/../config/auth.php';
require_role('company');

$company = get_company_by_user($conn, (int)$_SESSION['user_id']);
$companyId = (int)$company['id'];
$pageTitle = 'Manage Applicants & Interviews';

// Handle POST: status update or interview scheduling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $appId = (int)($_POST['application_id'] ?? 0);

    // Verify application belongs to one of this company's jobs
    $checkStmt = $conn->prepare(
        "SELECT a.id, a.status, j.title
         FROM applications a
         INNER JOIN jobs j ON a.job_id = j.id
         WHERE a.id = ? AND j.company_id = ?
         LIMIT 1"
    );
    $checkStmt->bind_param('ii', $appId, $companyId);
    $checkStmt->execute();
    $appRow = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if (!$appRow) {
        set_flash('error', 'Unauthorized or invalid application.');
        redirect('company/applicants.php');
    }

    if ($action === 'update_status') {
        $newStatus = $_POST['status'] ?? 'Applied';
        $remarks = trim($_POST['remarks'] ?? '');
        $allowed = ['Applied', 'Shortlisted', 'Interview Scheduled', 'Selected', 'Rejected'];
        if (!in_array($newStatus, $allowed, true)) {
            set_flash('error', 'Invalid status selected.');
            redirect('company/applicants.php');
        }

        $up = $conn->prepare("UPDATE applications SET status = ?, remarks = ? WHERE id = ?");
        $up->bind_param('ssi', $newStatus, $remarks, $appId);
        $up->execute();
        $up->close();

        // Also sync interview result if marked Selected/Rejected
        if ($newStatus === 'Selected') {
            $conn->query("UPDATE interviews SET result_status = 'Passed' WHERE application_id = " . $appId);
        } elseif ($newStatus === 'Rejected') {
            $conn->query("UPDATE interviews SET result_status = 'Failed' WHERE application_id = " . $appId);
        }

        log_application_history($conn, $appId, $appRow['status'], $newStatus, (int)$_SESSION['user_id'], $remarks ?: 'Updated by company');
        set_flash('success', 'Application status updated to ' . $newStatus . '.');
        redirect('company/applicants.php');
    } elseif ($action === 'schedule_interview') {
        $intDate = trim($_POST['interview_date'] ?? '');
        $intTime = trim($_POST['interview_time'] ?? '');
        $mode = ($_POST['mode'] ?? 'Online') === 'Offline' ? 'Offline' : 'Online';
        $venue = trim($_POST['venue_or_link'] ?? '');
        $roundName = trim($_POST['round_name'] ?? 'Technical Round 1');
        $instructions = trim($_POST['instructions'] ?? '');

        if ($intDate === '' || $intTime === '' || $venue === '') {
            set_flash('error', 'Interview date, time, and venue/link are required.');
            redirect('company/applicants.php');
        }

        // Replace existing scheduled interview or insert new
        $ex = $conn->prepare("SELECT id FROM interviews WHERE application_id = ? LIMIT 1");
        $ex->bind_param('i', $appId);
        $ex->execute();
        $exRow = $ex->get_result()->fetch_assoc();
        $ex->close();

        if ($exRow) {
            $stmtInt = $conn->prepare(
                "UPDATE interviews
                 SET interview_date = ?, interview_time = ?, mode = ?, venue_or_link = ?, round_name = ?, instructions = ?, result_status = 'Scheduled', scheduled_by_role = 'company'
                 WHERE application_id = ?"
            );
            $stmtInt->bind_param('ssssssi', $intDate, $intTime, $mode, $venue, $roundName, $instructions, $appId);
        } else {
            $stmtInt = $conn->prepare(
                "INSERT INTO interviews (application_id, interview_date, interview_time, mode, venue_or_link, round_name, instructions, result_status, scheduled_by_role)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'Scheduled', 'company')"
            );
            $stmtInt->bind_param('issssss', $appId, $intDate, $intTime, $mode, $venue, $roundName, $instructions);
        }
        $stmtInt->execute();
        $stmtInt->close();

        $note = 'Interview scheduled on ' . $intDate . ' (' . $mode . ')';
        $up = $conn->prepare("UPDATE applications SET status = 'Interview Scheduled', remarks = ? WHERE id = ?");
        $up->bind_param('si', $note, $appId);
        $up->execute();
        $up->close();

        log_application_history($conn, $appId, $appRow['status'], 'Interview Scheduled', (int)$_SESSION['user_id'], $note);
        set_flash('success', 'Interview scheduled and student notified on their dashboard!');
        redirect('company/applicants.php');
    }
}

// Filters
$jobFilter = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;
$statusFilter = trim($_GET['status'] ?? '');

// Company jobs dropdown
$jobsStmt = $conn->prepare("SELECT id, title FROM jobs WHERE company_id = ? ORDER BY created_at DESC");
$jobsStmt->bind_param('i', $companyId);
$jobsStmt->execute();
$jobsList = $jobsStmt->get_result();

$where = ["j.company_id = ?"];
$params = [$companyId];
$types = 'i';

if ($jobFilter > 0) {
    $where[] = "j.id = ?";
    $params[] = $jobFilter;
    $types .= 'i';
}
if ($statusFilter !== '') {
    $where[] = "a.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

$sql = "SELECT a.*, j.title AS job_title,
               u.name AS student_name, u.email AS student_email,
               s.roll_number, s.phone, s.department, s.cgpa, s.skills, s.resume_path AS profile_resume,
               i.interview_date, i.interview_time, i.mode, i.venue_or_link, i.round_name, i.result_status
        FROM applications a
        INNER JOIN jobs j ON a.job_id = j.id
        INNER JOIN students s ON a.student_id = s.id
        INNER JOIN users u ON s.user_id = u.id
        LEFT JOIN interviews i ON i.application_id = a.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY a.applied_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$applicants = $stmt->get_result();

require_once __DIR__ . '/../includes/sidebar.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-item">
        <label class="form-label" for="job_id">Filter by Job</label>
        <select id="job_id" name="job_id" class="form-control">
            <option value="0">All Company Jobs</option>
            <?php while ($jOpt = $jobsList->fetch_assoc()): ?>
                <option value="<?php echo (int)$jOpt['id']; ?>" <?php echo $jobFilter === (int)$jOpt['id'] ? 'selected' : ''; ?>>
                    <?php echo e($jOpt['title']); ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="filter-item">
        <label class="form-label" for="status">Filter by Status</label>
        <select id="status" name="status" class="form-control">
            <option value="">All Statuses</option>
            <?php foreach (['Applied', 'Shortlisted', 'Interview Scheduled', 'Selected', 'Rejected'] as $st): ?>
                <option value="<?php echo e($st); ?>" <?php echo $statusFilter === $st ? 'selected' : ''; ?>>
                    <?php echo e($st); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?php echo e(url('company/applicants.php?status=Selected')); ?>" class="btn btn-success">Selected Candidates</a>
        <a href="<?php echo e(url('company/applicants.php')); ?>" class="btn btn-outline">Reset</a>
    </div>
</form>

<?php if ($applicants && $applicants->num_rows > 0): ?>
    <?php while ($app = $applicants->fetch_assoc()): ?>
        <?php $resumeUrl = !empty($app['resume_path']) ? $app['resume_path'] : ($app['profile_resume'] ?? ''); ?>
        <div class="card mb-2">
            <div class="flex-between mb-2">
                <div>
                    <h3 style="margin:0;color:var(--primary-dark);">
                        <?php echo e($app['student_name']); ?>
                        <span class="text-small text-muted">(<?php echo e($app['roll_number']); ?>)</span>
                    </h3>
                    <div class="text-small text-muted">
                        Applied for: <strong><?php echo e($app['job_title']); ?></strong> &bull;
                        Dept: <?php echo e($app['department']); ?> &bull;
                        CGPA: <strong><?php echo e(number_format((float)$app['cgpa'], 2)); ?></strong>
                    </div>
                </div>
                <div class="flex-center">
                    <span class="badge <?php echo status_badge_class($app['status']); ?>"><?php echo e($app['status']); ?></span>
                    <?php if (!empty($resumeUrl)): ?>
                        <a href="<?php echo e(url($resumeUrl)); ?>" target="_blank" class="btn btn-outline btn-sm">View Resume PDF</a>
                    <?php else: ?>
                        <span class="badge badge-secondary">No Resume PDF</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid grid-2" style="background:var(--bg-muted);padding:12px;border-radius:8px;margin-bottom:14px;">
                <div class="text-small">
                    <div><strong>Email:</strong> <?php echo e($app['student_email']); ?></div>
                    <div><strong>Phone:</strong> <?php echo e($app['phone']); ?></div>
                    <div><strong>Skills:</strong> <?php echo e($app['skills'] ?: 'Not specified'); ?></div>
                </div>
                <div class="text-small">
                    <div><strong>Cover Note:</strong> <?php echo e($app['cover_note'] ?: 'None provided'); ?></div>
                    <?php if (!empty($app['interview_date'])): ?>
                        <div class="mt-1">
                            <strong>Scheduled Interview:</strong> <?php echo e($app['round_name']); ?> on <?php echo e(format_date($app['interview_date'])); ?> at <?php echo e(date('h:i A', strtotime($app['interview_time']))); ?> (<?php echo e($app['mode']); ?>: <?php echo e($app['venue_or_link']); ?>)
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid grid-2">
                <form method="post" style="border:1px solid var(--border-color);padding:12px;border-radius:8px;">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="application_id" value="<?php echo (int)$app['id']; ?>">
                    <strong class="text-small">Update Application Status</strong>
                    <div class="grid grid-2 mt-1" style="gap:8px;">
                        <select name="status" class="form-control">
                            <?php foreach (['Applied', 'Shortlisted', 'Interview Scheduled', 'Selected', 'Rejected'] as $st): ?>
                                <option value="<?php echo e($st); ?>" <?php echo $app['status'] === $st ? 'selected' : ''; ?>>
                                    <?php echo e($st); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="remarks" class="form-control" value="<?php echo e($app['remarks']); ?>" placeholder="Remarks / feedback">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm mt-1">Save Status</button>
                </form>

                <form method="post" style="border:1px solid var(--border-color);padding:12px;border-radius:8px;">
                    <input type="hidden" name="action" value="schedule_interview">
                    <input type="hidden" name="application_id" value="<?php echo (int)$app['id']; ?>">
                    <strong class="text-small">Schedule / Update Interview</strong>
                    <div class="grid grid-3 mt-1" style="gap:8px;">
                        <input type="date" name="interview_date" class="form-control" required value="<?php echo e($app['interview_date'] ?? ''); ?>">
                        <input type="time" name="interview_time" class="form-control" required value="<?php echo e($app['interview_time'] ?? '10:30'); ?>">
                        <select name="mode" class="form-control">
                            <option value="Online" <?php echo ($app['mode'] ?? '') === 'Online' ? 'selected' : ''; ?>>Online</option>
                            <option value="Offline" <?php echo ($app['mode'] ?? '') === 'Offline' ? 'selected' : ''; ?>>Offline</option>
                        </select>
                    </div>
                    <div class="grid grid-2 mt-1" style="gap:8px;">
                        <input type="text" name="round_name" class="form-control" value="<?php echo e($app['round_name'] ?? 'Technical Round 1'); ?>" placeholder="Round name">
                        <input type="text" name="venue_or_link" class="form-control" required value="<?php echo e($app['venue_or_link'] ?? ''); ?>" placeholder="Meet link or Room number">
                    </div>
                    <input type="text" name="instructions" class="form-control mt-1" placeholder="Instructions for candidate (optional)">
                    <button type="submit" class="btn btn-navy btn-sm mt-1">Schedule Interview</button>
                </form>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <div class="card"><p class="text-muted">No applicants found matching your filter.</p></div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

