<?php
require_once __DIR__ . '/../config/auth.php';
require_role('placement_officer');

$pageTitle = 'Manage Interview Schedules';

// Schedule new interview or update interview result
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_interview') {
        $appId = (int)($_POST['application_id'] ?? 0);
        $intDate = trim($_POST['interview_date'] ?? '');
        $intTime = trim($_POST['interview_time'] ?? '');
        $mode = ($_POST['mode'] ?? 'Online') === 'Offline' ? 'Offline' : 'Online';
        $venue = trim($_POST['venue_or_link'] ?? '');
        $roundName = trim($_POST['round_name'] ?? 'Campus Technical Round');
        $instructions = trim($_POST['instructions'] ?? '');

        if ($appId <= 0 || $intDate === '' || $intTime === '' || $venue === '') {
            set_flash('error', 'Please select an application and fill in date, time, and venue/link.');
        } else {
            $ex = $conn->prepare("SELECT id FROM interviews WHERE application_id = ? LIMIT 1");
            $ex->bind_param('i', $appId);
            $ex->execute();
            $exists = $ex->get_result()->fetch_assoc();
            $ex->close();

            if ($exists) {
                $stmt = $conn->prepare(
                    "UPDATE interviews SET interview_date = ?, interview_time = ?, mode = ?, venue_or_link = ?, round_name = ?, instructions = ?, result_status = 'Scheduled', scheduled_by_role = 'placement_officer' WHERE application_id = ?"
                );
                $stmt->bind_param('ssssssi', $intDate, $intTime, $mode, $venue, $roundName, $instructions, $appId);
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO interviews (application_id, interview_date, interview_time, mode, venue_or_link, round_name, instructions, result_status, scheduled_by_role)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'Scheduled', 'placement_officer')"
                );
                $stmt->bind_param('issssss', $appId, $intDate, $intTime, $mode, $venue, $roundName, $instructions);
            }
            $stmt->execute();
            $stmt->close();

            $old = $conn->query("SELECT status FROM applications WHERE id = " . $appId)->fetch_assoc();
            $note = 'Interview scheduled by Placement Officer for ' . $intDate;
            $up = $conn->prepare("UPDATE applications SET status = 'Interview Scheduled', remarks = ? WHERE id = ?");
            $up->bind_param('si', $note, $appId);
            $up->execute();
            $up->close();

            log_application_history($conn, $appId, $old['status'] ?? null, 'Interview Scheduled', (int)$_SESSION['user_id'], $note);
            set_flash('success', 'Interview scheduled successfully!');
        }
        redirect('placement_officer/interviews.php');
    } elseif ($action === 'update_result') {
        $intId = (int)($_POST['interview_id'] ?? 0);
        $appId = (int)($_POST['application_id'] ?? 0);
        $resStatus = $_POST['result_status'] ?? 'Scheduled';
        $allowed = ['Scheduled', 'Completed', 'Passed', 'Failed', 'Cancelled'];

        if (in_array($resStatus, $allowed, true) && $intId > 0) {
            $stmt = $conn->prepare("UPDATE interviews SET result_status = ? WHERE id = ?");
            $stmt->bind_param('si', $resStatus, $intId);
            $stmt->execute();
            $stmt->close();

            if ($resStatus === 'Passed') {
                $old = $conn->query("SELECT status FROM applications WHERE id = " . $appId)->fetch_assoc();
                $conn->query("UPDATE applications SET status = 'Selected', remarks = 'Cleared interview round!' WHERE id = " . $appId);
                log_application_history($conn, $appId, $old['status'] ?? null, 'Selected', (int)$_SESSION['user_id'], 'Interview marked Passed by Placement Officer.');
            } elseif ($resStatus === 'Failed') {
                $old = $conn->query("SELECT status FROM applications WHERE id = " . $appId)->fetch_assoc();
                $conn->query("UPDATE applications SET status = 'Rejected', remarks = 'Did not clear interview round.' WHERE id = " . $appId);
                log_application_history($conn, $appId, $old['status'] ?? null, 'Rejected', (int)$_SESSION['user_id'], 'Interview marked Failed by Placement Officer.');
            }
            set_flash('success', 'Interview result updated.');
        }
        redirect('placement_officer/interviews.php');
    }
}

// Candidates eligible for scheduling (Applied / Shortlisted / Interview Scheduled)
$schedulableApps = $conn->query(
    "SELECT a.id, u.name AS student_name, s.roll_number, j.title AS job_title, c.company_name, a.status
     FROM applications a
     INNER JOIN students s ON a.student_id = s.id
     INNER JOIN users u ON s.user_id = u.id
     INNER JOIN jobs j ON a.job_id = j.id
     INNER JOIN companies c ON j.company_id = c.id
     WHERE a.status IN ('Applied', 'Shortlisted', 'Interview Scheduled')
     ORDER BY a.applied_at DESC"
);

$interviews = $conn->query(
    "SELECT i.*, a.status AS app_status, u.name AS student_name, s.roll_number, s.department,
            j.title AS job_title, c.company_name
     FROM interviews i
     INNER JOIN applications a ON i.application_id = a.id
     INNER JOIN students s ON a.student_id = s.id
     INNER JOIN users u ON s.user_id = u.id
     INNER JOIN jobs j ON a.job_id = j.id
     INNER JOIN companies c ON j.company_id = c.id
     ORDER BY i.interview_date ASC, i.interview_time ASC"
);

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="card mb-3">
    <div class="card-header">
        <h2 class="card-title">Schedule / Reschedule Campus Interview</h2>
    </div>
    <form method="post">
        <input type="hidden" name="action" value="create_interview">
        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="application_id">Select Candidate Application *</label>
                <select id="application_id" name="application_id" class="form-control" required>
                    <option value="">-- Choose Candidate &amp; Job --</option>
                    <?php while ($sa = $schedulableApps->fetch_assoc()): ?>
                        <option value="<?php echo (int)$sa['id']; ?>">
                            <?php echo e($sa['student_name'] . ' (' . $sa['roll_number'] . ') - ' . $sa['job_title'] . ' @ ' . $sa['company_name'] . ' [' . $sa['status'] . ']'); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="round_name">Interview Round *</label>
                <input type="text" id="round_name" name="round_name" class="form-control" required value="Technical &amp; HR Interview">
            </div>
        </div>

        <div class="grid grid-3">
            <div class="form-group">
                <label class="form-label" for="interview_date">Date *</label>
                <input type="date" id="interview_date" name="interview_date" class="form-control" required value="<?php echo date('Y-m-d', strtotime('+5 days')); ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="interview_time">Time *</label>
                <input type="time" id="interview_time" name="interview_time" class="form-control" required value="10:30">
            </div>
            <div class="form-group">
                <label class="form-label" for="mode">Mode *</label>
                <select id="mode" name="mode" class="form-control">
                    <option value="Online">Online</option>
                    <option value="Offline">Offline</option>
                </select>
            </div>
        </div>

        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="venue_or_link">Venue or Meeting Link *</label>
                <input type="text" id="venue_or_link" name="venue_or_link" class="form-control" required placeholder="Placement Seminar Hall or Google Meet URL">
            </div>
            <div class="form-group">
                <label class="form-label" for="instructions">Instructions</label>
                <input type="text" id="instructions" name="instructions" class="form-control" placeholder="Bring 2 copies of resume / formal dress code">
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Save Interview Schedule</button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">All Scheduled Interviews</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Candidate</th>
                    <th>Company &amp; Role</th>
                    <th>Schedule &amp; Venue</th>
                    <th>Result Status</th>
                    <th>Update Outcome</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($interviews && $interviews->num_rows > 0): ?>
                <?php while ($int = $interviews->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?php echo e($int['student_name']); ?></strong><br>
                            <span class="text-small text-muted"><?php echo e($int['roll_number']); ?> &bull; <?php echo e($int['department']); ?></span>
                        </td>
                        <td class="text-small">
                            <strong><?php echo e($int['job_title']); ?></strong><br>
                            <span class="text-muted"><?php echo e($int['company_name']); ?></span>
                        </td>
                        <td class="text-small">
                            <strong><?php echo e($int['round_name']); ?></strong><br>
                            <?php echo e(format_date($int['interview_date'])); ?> at <?php echo e(date('h:i A', strtotime($int['interview_time']))); ?><br>
                            <span class="text-muted"><?php echo e($int['mode']); ?>: <?php echo e($int['venue_or_link']); ?></span>
                        </td>
                        <td><span class="badge <?php echo status_badge_class($int['result_status']); ?>"><?php echo e($int['result_status']); ?></span></td>
                        <td>
                            <form method="post" style="display:flex;gap:6px;align-items:center;">
                                <input type="hidden" name="action" value="update_result">
                                <input type="hidden" name="interview_id" value="<?php echo (int)$int['id']; ?>">
                                <input type="hidden" name="application_id" value="<?php echo (int)$int['application_id']; ?>">
                                <select name="result_status" class="form-control" style="width:135px;padding:6px;">
                                    <?php foreach (['Scheduled', 'Completed', 'Passed', 'Failed', 'Cancelled'] as $rs): ?>
                                        <option value="<?php echo e($rs); ?>" <?php echo $int['result_status'] === $rs ? 'selected' : ''; ?>><?php echo e($rs); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5" class="text-muted">No interviews scheduled yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

