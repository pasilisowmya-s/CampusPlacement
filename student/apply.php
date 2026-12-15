<?php
require_once __DIR__ . '/../config/auth.php';
require_role('student');

$student = get_student_by_user($conn, (int)$_SESSION['user_id']);
$studentId = (int)$student['id'];

$jobId = (int)($_POST['job_id'] ?? $_GET['job_id'] ?? 0);
if ($jobId <= 0) {
    set_flash('error', 'No job selected for application.');
    redirect('student/jobs.php');
}

$stmt = $conn->prepare(
    "SELECT j.*, c.company_name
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
    set_flash('error', 'Job not found or not available.');
    redirect('student/jobs.php');
}

// Check duplicate application
$dup = $conn->prepare("SELECT id FROM applications WHERE job_id = ? AND student_id = ? LIMIT 1");
$dup->bind_param('ii', $jobId, $studentId);
$dup->execute();
if ($dup->get_result()->num_rows > 0) {
    $dup->close();
    set_flash('info', 'You have already applied for this job.');
    redirect('student/applications.php');
}
$dup->close();

// Check eligibility
$elig = check_job_eligibility($student, $job);
if (!$elig['eligible']) {
    set_flash('error', 'You are not eligible to apply: ' . implode(' ', $elig['reasons']));
    redirect('student/job_details.php?id=' . $jobId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $coverNote = trim($_POST['cover_note'] ?? '');
    $resumeToUse = $student['resume_path'] ?? '';

    if (isset($_FILES['resume']) && $_FILES['resume']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = handle_resume_upload($_FILES['resume'], $studentId);
        if (!$upload['ok']) {
            set_flash('error', $upload['error']);
            redirect('student/job_details.php?id=' . $jobId);
        }
        $resumeToUse = $upload['path'];

        // Also update profile resume if student had none
        if (empty($student['resume_path'])) {
            $upStmt = $conn->prepare("UPDATE students SET resume_path = ? WHERE id = ?");
            $upStmt->bind_param('si', $resumeToUse, $studentId);
            $upStmt->execute();
            $upStmt->close();
        }
    }

    if (empty($resumeToUse)) {
        set_flash('error', 'Please upload a PDF resume to complete your job application.');
        redirect('student/job_details.php?id=' . $jobId);
    }

    $ins = $conn->prepare(
        "INSERT INTO applications (job_id, student_id, cover_note, resume_path, status, remarks)
         VALUES (?, ?, ?, ?, 'Applied', 'Application submitted by student.')"
    );
    $ins->bind_param('iiss', $jobId, $studentId, $coverNote, $resumeToUse);
    $ins->execute();
    $appId = $ins->insert_id;
    $ins->close();

    log_application_history($conn, $appId, null, 'Applied', (int)$_SESSION['user_id'], 'Student applied for ' . $job['title']);

    set_flash('success', 'Application submitted successfully for ' . $job['title'] . '!');
    redirect('student/applications.php');
}

// If accessed via GET directly, redirect to job details form
redirect('student/job_details.php?id=' . $jobId);

