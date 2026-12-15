<?php
require_once __DIR__ . '/../config/auth.php';
require_role('student');

$userId = (int)$_SESSION['user_id'];
$student = get_student_by_user($conn, $userId);
if (!$student) {
    set_flash('error', 'Student profile not found.');
    redirect('logout.php');
}
$pageTitle = 'My Profile & Resume';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $yearOfStudy = trim($_POST['year_of_study'] ?? '');
        $cgpa = (float)($_POST['cgpa'] ?? -1);
        $graduationYear = (int)($_POST['graduation_year'] ?? 0);
        $skills = trim($_POST['skills'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($name === '' || $phone === '' || $department === '' || $yearOfStudy === '') {
            $errors[] = 'Name, phone, department, and year of study are required.';
        }
        if ($cgpa < 0 || $cgpa > 10) {
            $errors[] = 'CGPA must be between 0.00 and 10.00.';
        }

        if (empty($errors)) {
            $uStmt = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
            $uStmt->bind_param('si', $name, $userId);
            $uStmt->execute();
            $uStmt->close();
            $_SESSION['name'] = $name;

            $sStmt = $conn->prepare(
                "UPDATE students
                 SET phone = ?, department = ?, year_of_study = ?, cgpa = ?, graduation_year = ?, skills = ?, address = ?
                 WHERE user_id = ?"
            );
            $sStmt->bind_param('sssdissi', $phone, $department, $yearOfStudy, $cgpa, $graduationYear, $skills, $address, $userId);
            $sStmt->execute();
            $sStmt->close();

            set_flash('success', 'Your academic profile has been updated successfully.');
            redirect('student/profile.php');
        }
    } elseif ($action === 'upload_resume') {
        $upload = handle_resume_upload($_FILES['resume'] ?? [], (int)$student['id']);
        if (!$upload['ok']) {
            $errors[] = $upload['error'];
        } else {
            // Remove old resume file if present
            if (!empty($student['resume_path'])) {
                $oldFile = __DIR__ . '/../' . $student['resume_path'];
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }
            $rStmt = $conn->prepare("UPDATE students SET resume_path = ? WHERE id = ?");
            $rStmt->bind_param('si', $upload['path'], $student['id']);
            $rStmt->execute();
            $rStmt->close();

            set_flash('success', 'Resume PDF uploaded and saved to your profile!');
            redirect('student/profile.php');
        }
    }
    $student = get_student_by_user($conn, $userId);
}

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

<div class="grid grid-3">
    <div class="card" style="grid-column: span 2;">
        <div class="card-header">
            <h2 class="card-title">Personal &amp; Academic Details</h2>
            <?php if ((int)$student['is_verified'] === 1): ?>
                <span class="badge badge-success">Verified by Placement Cell</span>
            <?php else: ?>
                <span class="badge badge-warning">Pending Verification</span>
            <?php endif; ?>
        </div>

        <form method="post">
            <input type="hidden" name="action" value="update_profile">
            <div class="grid grid-2">
                <div class="form-group">
                    <label class="form-label" for="name">Full Name *</label>
                    <input type="text" id="name" name="name" class="form-control" required value="<?php echo e($student['name']); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">Email (Read-Only)</label>
                    <input type="email" id="email" class="form-control" value="<?php echo e($student['email']); ?>" disabled>
                </div>
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label class="form-label" for="roll_number">Roll Number (Read-Only)</label>
                    <input type="text" id="roll_number" class="form-control" value="<?php echo e($student['roll_number']); ?>" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label" for="phone">Phone Number *</label>
                    <input type="text" id="phone" name="phone" class="form-control" required value="<?php echo e($student['phone']); ?>">
                </div>
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label class="form-label" for="department">Department *</label>
                    <select id="department" name="department" class="form-control" required>
                        <?php foreach (get_departments() as $dept): ?>
                            <option value="<?php echo e($dept); ?>" <?php echo $student['department'] === $dept ? 'selected' : ''; ?>>
                                <?php echo e($dept); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="year_of_study">Current Year *</label>
                    <select id="year_of_study" name="year_of_study" class="form-control" required>
                        <?php foreach (['2nd Year', '3rd Year', '4th Year'] as $yr): ?>
                            <option value="<?php echo e($yr); ?>" <?php echo $student['year_of_study'] === $yr ? 'selected' : ''; ?>>
                                <?php echo e($yr); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label class="form-label" for="cgpa">Current CGPA (0 - 10) *</label>
                    <input type="number" step="0.01" min="0" max="10" id="cgpa" name="cgpa" class="form-control" required value="<?php echo e($student['cgpa']); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="graduation_year">Graduation Year *</label>
                    <input type="number" min="2024" max="2035" id="graduation_year" name="graduation_year" class="form-control" required value="<?php echo (int)$student['graduation_year']; ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="skills">Technical Skills (Comma-separated)</label>
                <input type="text" id="skills" name="skills" class="form-control" value="<?php echo e($student['skills']); ?>" placeholder="e.g., Python, Machine Learning, PHP, MySQL, JavaScript">
            </div>

            <div class="form-group">
                <label class="form-label" for="address">Address</label>
                <textarea id="address" name="address" class="form-control"><?php echo e($student['address']); ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Save Profile Changes</button>
        </form>
    </div>

    <div>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Resume Upload (PDF)</h2>
            </div>

            <?php if (!empty($student['resume_path'])): ?>
                <div class="alert alert-success" style="margin-bottom:14px;">
                    <span>Resume uploaded and active.</span>
                </div>
                <p class="mb-2">
                    <a href="<?php echo e(url($student['resume_path'])); ?>" target="_blank" class="btn btn-outline btn-sm" style="width:100%;">View / Download Current Resume PDF</a>
                </p>
            <?php else: ?>
                <div class="alert alert-warning" style="margin-bottom:14px;">
                    <span>No resume uploaded yet.</span>
                </div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_resume">
                <div class="form-group">
                    <label class="form-label" for="resume">Upload New Resume (.pdf, Max 2MB)</label>
                    <input type="file" id="resume" name="resume" class="form-control" accept=".pdf,application/pdf" data-pdf-only required>
                    <div class="form-hint">Only PDF documents up to 2 MB are permitted.</div>
                </div>
                <button type="submit" class="btn btn-navy" style="width:100%;">Upload PDF Resume</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

