<?php
require_once __DIR__ . '/../config/auth.php';
require_role('admin');

$pageTitle = 'Manage Students';
$errors = [];

// Delete student (cascades via users table)
if (isset($_GET['delete'])) {
    $uid = (int)$_GET['delete'];
    $del = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
    $del->bind_param('i', $uid);
    $del->execute();
    $del->close();
    set_flash('success', 'Student record deleted successfully.');
    redirect('admin/students.php');
}

// Toggle verification
if (isset($_GET['verify'])) {
    $sid = (int)$_GET['verify'];
    $v = $conn->prepare("UPDATE students SET is_verified = 1 - is_verified WHERE id = ?");
    $v->bind_param('i', $sid);
    $v->execute();
    $v->close();
    set_flash('success', 'Student verification status updated.');
    redirect('admin/students.php');
}

// Fetch student for edit if requested
$editStudent = null;
if (isset($_GET['edit'])) {
    $sid = (int)$_GET['edit'];
    $eStmt = $conn->prepare(
        "SELECT s.*, u.name, u.email FROM students s INNER JOIN users u ON s.user_id = u.id WHERE s.id = ? LIMIT 1"
    );
    $eStmt->bind_param('i', $sid);
    $eStmt->execute();
    $editStudent = $eStmt->get_result()->fetch_assoc();
    $eStmt->close();
}

// Handle Add / Edit POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $rollNumber = strtoupper(trim($_POST['roll_number'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $yearOfStudy = trim($_POST['year_of_study'] ?? '');
    $cgpa = (float)($_POST['cgpa'] ?? 0);
    $gradYear = (int)($_POST['graduation_year'] ?? 2027);
    $isVerified = isset($_POST['is_verified']) ? 1 : 0;

    if ($name === '' || $rollNumber === '' || $phone === '' || $department === '') {
        $errors[] = 'Name, roll number, phone, and department are required.';
    }
    if ($cgpa < 0 || $cgpa > 10) {
        $errors[] = 'CGPA must be between 0.00 and 10.00.';
    }

    if (empty($errors)) {
        if ($studentId > 0) {
            $uGet = $conn->prepare("SELECT user_id FROM students WHERE id = ? LIMIT 1");
            $uGet->bind_param('i', $studentId);
            $uGet->execute();
            $sRow = $uGet->get_result()->fetch_assoc();
            $uGet->close();

            if ($sRow) {
                $uUp = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
                $uUp->bind_param('si', $name, $sRow['user_id']);
                $uUp->execute();
                $uUp->close();

                $sUp = $conn->prepare(
                    "UPDATE students SET roll_number = ?, phone = ?, department = ?, year_of_study = ?, cgpa = ?, graduation_year = ?, is_verified = ? WHERE id = ?"
                );
                $sUp->bind_param('ssssdiii', $rollNumber, $phone, $department, $yearOfStudy, $cgpa, $gradYear, $isVerified, $studentId);
                $sUp->execute();
                $sUp->close();
                set_flash('success', 'Student record updated successfully.');
                redirect('admin/students.php');
            }
        } else {
            $password = $_POST['password'] ?? 'Student@123';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Valid email is required for new student.';
            } else {
                $dup = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $dup->bind_param('s', $email);
                $dup->execute();
                if ($dup->get_result()->num_rows > 0) {
                    $errors[] = 'Email already exists.';
                }
                $dup->close();
            }

            if (empty($errors)) {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $conn->begin_transaction();
                try {
                    $uIns = $conn->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'student', 'active')");
                    $uIns->bind_param('sss', $name, $email, $hashed);
                    $uIns->execute();
                    $newUid = $uIns->insert_id;
                    $uIns->close();

                    $sIns = $conn->prepare(
                        "INSERT INTO students (user_id, roll_number, phone, department, year_of_study, cgpa, graduation_year, is_verified)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    $sIns->bind_param('issssdii', $newUid, $rollNumber, $phone, $department, $yearOfStudy, $cgpa, $gradYear, $isVerified);
                    $sIns->execute();
                    $sIns->close();
                    $conn->commit();
                    set_flash('success', 'New student added successfully.');
                    redirect('admin/students.php');
                } catch (Throwable $ex) {
                    $conn->rollback();
                    $errors[] = 'Could not add student (check if Roll Number already exists).';
                }
            }
        }
    }
}

$q = trim($_GET['q'] ?? '');
$deptFilter = trim($_GET['dept'] ?? '');
$where = ["1=1"];
$params = [];
$types = '';

if ($q !== '') {
    $where[] = "(u.name LIKE ? OR u.email LIKE ? OR s.roll_number LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}
if ($deptFilter !== '') {
    $where[] = "s.department = ?";
    $params[] = $deptFilter;
    $types .= 's';
}

$sql = "SELECT s.*, u.name, u.email, u.status AS user_status
        FROM students s
        INNER JOIN users u ON s.user_id = u.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY s.id DESC";
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$students = $stmt->get_result();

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
        <h2 class="card-title"><?php echo $editStudent ? 'Edit Student Record' : 'Add New Student'; ?></h2>
        <?php if ($editStudent): ?>
            <a href="<?php echo e(url('admin/students.php')); ?>" class="btn btn-outline btn-sm">Cancel Edit</a>
        <?php endif; ?>
    </div>
    <form method="post">
        <input type="hidden" name="student_id" value="<?php echo (int)($editStudent['id'] ?? 0); ?>">
        <div class="grid grid-3">
            <div class="form-group">
                <label class="form-label">Full Name *</label>
                <input type="text" name="name" class="form-control" required value="<?php echo e($editStudent['name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Email <?php echo $editStudent ? '(Read-Only)' : '*'; ?></label>
                <input type="email" name="email" class="form-control" <?php echo $editStudent ? 'disabled' : 'required'; ?> value="<?php echo e($editStudent['email'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Roll Number *</label>
                <input type="text" name="roll_number" class="form-control" required value="<?php echo e($editStudent['roll_number'] ?? ''); ?>">
            </div>
        </div>
        <div class="grid grid-4">
            <div class="form-group">
                <label class="form-label">Phone *</label>
                <input type="text" name="phone" class="form-control" required value="<?php echo e($editStudent['phone'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Department *</label>
                <select name="department" class="form-control" required>
                    <?php foreach (get_departments() as $dept): ?>
                        <option value="<?php echo e($dept); ?>" <?php echo ($editStudent['department'] ?? '') === $dept ? 'selected' : ''; ?>>
                            <?php echo e($dept); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Year *</label>
                <select name="year_of_study" class="form-control" required>
                    <?php foreach (['2nd Year', '3rd Year', '4th Year'] as $yr): ?>
                        <option value="<?php echo e($yr); ?>" <?php echo ($editStudent['year_of_study'] ?? '4th Year') === $yr ? 'selected' : ''; ?>>
                            <?php echo e($yr); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">CGPA *</label>
                <input type="number" step="0.01" min="0" max="10" name="cgpa" class="form-control" required value="<?php echo e($editStudent['cgpa'] ?? '7.50'); ?>">
            </div>
        </div>
        <div class="grid grid-3" style="align-items:end;">
            <div class="form-group">
                <label class="form-label">Graduation Year *</label>
                <input type="number" name="graduation_year" class="form-control" required value="<?php echo (int)($editStudent['graduation_year'] ?? 2027); ?>">
            </div>
            <?php if (!$editStudent): ?>
            <div class="form-group">
                <label class="form-label">Initial Password</label>
                <input type="text" name="password" class="form-control" value="Student@123">
            </div>
            <?php endif; ?>
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:600;">
                    <input type="checkbox" name="is_verified" value="1" <?php echo !isset($editStudent) || (int)$editStudent['is_verified'] === 1 ? 'checked' : ''; ?>>
                    Academic Profile Verified
                </label>
            </div>
        </div>
        <button type="submit" class="btn btn-primary"><?php echo $editStudent ? 'Update Student' : 'Add Student'; ?></button>
    </form>
</div>

<form method="get" class="filter-bar">
    <div class="filter-item">
        <label class="form-label">Search Name, Email or Roll No</label>
        <input type="text" name="q" class="form-control" value="<?php echo e($q); ?>" placeholder="Search student...">
    </div>
    <div class="filter-item">
        <label class="form-label">Department</label>
        <select name="dept" class="form-control">
            <option value="">All Departments</option>
            <?php foreach (get_departments() as $dept): ?>
                <option value="<?php echo e($dept); ?>" <?php echo $deptFilter === $dept ? 'selected' : ''; ?>><?php echo e($dept); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?php echo e(url('admin/students.php')); ?>" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Registered Students (<?php echo (int)$students->num_rows; ?>)</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Roll No</th>
                    <th>Department</th>
                    <th>CGPA</th>
                    <th>Resume</th>
                    <th>Verification</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($students->num_rows > 0): ?>
                <?php while ($stu = $students->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?php echo e($stu['name']); ?></strong><br>
                            <span class="text-small text-muted"><?php echo e($stu['email']); ?> &bull; <?php echo e($stu['phone']); ?></span>
                        </td>
                        <td><?php echo e($stu['roll_number']); ?></td>
                        <td class="text-small"><?php echo e($stu['department']); ?> (<?php echo e($stu['year_of_study']); ?>)</td>
                        <td><strong><?php echo e(number_format((float)$stu['cgpa'], 2)); ?></strong></td>
                        <td>
                            <?php if (!empty($stu['resume_path'])): ?>
                                <a href="<?php echo e(url($stu['resume_path'])); ?>" target="_blank" class="badge badge-success">PDF</a>
                            <?php else: ?>
                                <span class="badge badge-secondary">None</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?php echo e(url('admin/students.php?verify=' . (int)$stu['id'])); ?>" class="badge <?php echo (int)$stu['is_verified'] === 1 ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo (int)$stu['is_verified'] === 1 ? 'Verified' : 'Unverified'; ?>
                            </a>
                        </td>
                        <td>
                            <a href="<?php echo e(url('admin/students.php?edit=' . (int)$stu['id'])); ?>" class="btn btn-outline btn-sm">Edit</a>
                            <a href="<?php echo e(url('admin/students.php?delete=' . (int)$stu['user_id'])); ?>" class="btn btn-danger btn-sm" data-confirm="Delete this student and all their applications?">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" class="text-muted">No students found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

