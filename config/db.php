<?php
/**
 * Database Connection & Common Helper Functions
 * Campus Placement Management System
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Compute BASE_URL dynamically so the project works in /CampusPlacement or any subfolder
if (!defined('BASE_URL')) {
    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    if ($docRoot && strpos($projectRoot, $docRoot) === 0) {
        $relative = substr($projectRoot, strlen($docRoot));
        define('BASE_URL', rtrim($relative, '/'));
    } else {
        define('BASE_URL', '/CampusPlacement');
    }
}

define('APP_NAME', 'Campus Placement Portal');
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'campus_placement');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Connection Error</title>';
    echo '<style>body{font-family:system-ui,sans-serif;background:#f4f7fb;color:#1e293b;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px;}';
    echo '.box{max-width:560px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;box-shadow:0 8px 24px rgba(15,23,42,.08);}';
    echo 'h2{margin-top:0;color:#1e3a8a;}code{background:#f1f5f9;padding:2px 6px;border-radius:4px;}</style></head><body>';
    echo '<div class="box"><h2>Database Connection Required</h2>';
    echo '<p>Unable to connect to the <code>campus_placement</code> MySQL database.</p>';
    echo '<ol><li>Start <strong>Apache</strong> and <strong>MySQL</strong> in the XAMPP Control Panel.</li>';
    echo '<li>Open <code>http://localhost/phpmyadmin</code> and import <code>database/campus_placement.sql</code>.</li>';
    echo '<li>Verify settings in <code>config/db.php</code> (default: host <code>localhost</code>, user <code>root</code>, empty password).</li></ol></div></body></html>';
    exit;
}

/**
 * Escape HTML output safely to prevent XSS
 */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Build a URL relative to BASE_URL
 */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_URL . ($path !== '' ? '/' . $path : '/');
}

/**
 * Redirect to a path inside the application and exit
 */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Store a one-time flash notification in session
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'error', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Retrieve and clear the flash notification
 */
function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Format a MySQL date or datetime nicely
 */
function format_date(?string $dateStr, bool $withTime = false): string
{
    if (empty($dateStr)) {
        return 'N/A';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return e($dateStr);
    }
    return $withTime ? date('d M Y, h:i A', $ts) : date('d M Y', $ts);
}

/**
 * Return CSS badge class for statuses across the portal
 */
function status_badge_class(string $status): string
{
    $s = strtolower(trim($status));
    if (in_array($s, ['selected', 'approved', 'active', 'passed', 'verified', 'eligible'], true)) {
        return 'badge-success';
    }
    if (in_array($s, ['shortlisted', 'interview scheduled', 'scheduled', 'completed'], true)) {
        return 'badge-info';
    }
    if (in_array($s, ['pending', 'applied', 'unverified'], true)) {
        return 'badge-warning';
    }
    if (in_array($s, ['rejected', 'inactive', 'failed', 'cancelled', 'closed', 'not eligible'], true)) {
        return 'badge-danger';
    }
    return 'badge-secondary';
}

/**
 * Standard list of academic departments for consistent dropdowns
 */
function get_departments(): array
{
    return [
        'CSE (AI & ML)',
        'Computer Science (CSE)',
        'Information Technology (IT)',
        'Electronics (ECE)',
        'Electrical (EEE)',
        'Mechanical Engineering',
        'Civil Engineering'
    ];
}

/**
 * Record application status change in application_history table
 */
function log_application_history(mysqli $conn, int $applicationId, ?string $oldStatus, string $newStatus, ?int $changedBy, string $note = ''): void
{
    $stmt = $conn->prepare(
        "INSERT INTO application_history (application_id, old_status, new_status, changed_by, note) VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('issis', $applicationId, $oldStatus, $newStatus, $changedBy, $note);
    $stmt->execute();
    $stmt->close();
}

/**
 * Validate and store an uploaded PDF resume safely.
 * Returns ['ok' => true, 'path' => 'uploads/resumes/...'] or ['ok' => false, 'error' => '...']
 */
function handle_resume_upload(array $file, int $studentId): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Please choose a PDF file to upload.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed (Error code: ' . (int)$file['error'] . ').'];
    }

    $maxSize = 2 * 1024 * 1024; // 2 MB
    if ($file['size'] > $maxSize) {
        return ['ok' => false, 'error' => 'Resume file size must be 2 MB or less.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        return ['ok' => false, 'error' => 'Only PDF (.pdf) resume files are allowed.'];
    }

    // Check MIME type and PDF magic bytes (%PDF-)
    $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : null;
    if ($finfo) {
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
            return ['ok' => false, 'error' => 'Invalid file format. Please upload a valid PDF document.'];
        }
    }

    $handle = fopen($file['tmp_name'], 'rb');
    $header = $handle ? fread($handle, 5) : '';
    if ($handle) {
        fclose($handle);
    }
    if ($header !== '%PDF-') {
        return ['ok' => false, 'error' => 'The uploaded file does not appear to be a valid PDF document.'];
    }

    $uploadDir = __DIR__ . '/../uploads/resumes';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'resume_stu_' . $studentId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';
    $destPath = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Unable to save uploaded resume on server.'];
    }

    return ['ok' => true, 'path' => 'uploads/resumes/' . $filename];
}

/**
 * Fetch student profile joined with user account by user_id
 */
function get_student_by_user(mysqli $conn, int $userId): ?array
{
    $stmt = $conn->prepare(
        "SELECT s.*, u.name, u.email
         FROM students s
         INNER JOIN users u ON s.user_id = u.id
         WHERE s.user_id = ?
         LIMIT 1"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/**
 * Fetch company profile joined with user account by user_id
 */
function get_company_by_user(mysqli $conn, int $userId): ?array
{
    $stmt = $conn->prepare(
        "SELECT c.*, u.name AS contact_person, u.email
         FROM companies c
         INNER JOIN users u ON c.user_id = u.id
         WHERE c.user_id = ?
         LIMIT 1"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/**
 * Evaluate whether a student meets a job's CGPA, department, and deadline requirements
 * Returns ['eligible' => bool, 'reasons' => string[]]
 */
function check_job_eligibility(array $student, array $job): array
{
    $reasons = [];
    if ((float)$student['cgpa'] < (float)$job['min_cgpa']) {
        $reasons[] = 'Required CGPA is ' . number_format((float)$job['min_cgpa'], 2) . ' (Your CGPA: ' . number_format((float)$student['cgpa'], 2) . ').';
    }

    $eligibleDepts = trim((string)($job['eligible_departments'] ?? 'All Departments'));
    if ($eligibleDepts !== '' && stripos($eligibleDepts, 'All') === false) {
        $allowedList = array_map('trim', explode(',', $eligibleDepts));
        $matched = false;
        foreach ($allowedList as $deptItem) {
            if ($deptItem !== '' && (stripos($student['department'], $deptItem) !== false || stripos($deptItem, $student['department']) !== false)) {
                $matched = true;
                break;
            }
        }
        if (!$matched) {
            $reasons[] = 'Open only to: ' . $eligibleDepts . '.';
        }
    }

    if (strtotime($job['deadline']) < strtotime(date('Y-m-d'))) {
        $reasons[] = 'Application deadline (' . format_date($job['deadline']) . ') has passed.';
    }
    if ((int)$job['is_active'] !== 1 || ($job['verification_status'] ?? '') !== 'approved') {
        $reasons[] = 'This job drive is currently closed.';
    }

    return [
        'eligible' => empty($reasons),
        'reasons' => $reasons
    ];
}
