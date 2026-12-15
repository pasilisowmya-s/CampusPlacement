<?php
require_once __DIR__ . '/../config/auth.php';
require_role('placement_officer');

$pageTitle = 'Verify Student Details';

if (isset($_GET['verify'])) {
    $sid = (int)$_GET['verify'];
    $stmt = $conn->prepare("UPDATE students SET is_verified = 1 - is_verified WHERE id = ?");
    $stmt->bind_param('i', $sid);
    $stmt->execute();
    $stmt->close();
    set_flash('success', 'Student verification status updated.');
    redirect('placement_officer/students.php');
}

$q = trim($_GET['q'] ?? '');
$verifiedFilter = $_GET['verified'] ?? '';

$where = ["1=1"];
$params = [];
$types = '';

if ($q !== '') {
    $where[] = "(u.name LIKE ? OR s.roll_number LIKE ? OR s.department LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}
if ($verifiedFilter === '0' || $verifiedFilter === '1') {
    $where[] = "s.is_verified = ?";
    $params[] = (int)$verifiedFilter;
    $types .= 'i';
}

$sql = "SELECT s.*, u.name, u.email
        FROM students s
        INNER JOIN users u ON s.user_id = u.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY s.is_verified ASC, s.roll_number ASC";
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$students = $stmt->get_result();

require_once __DIR__ . '/../includes/sidebar.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-item">
        <label class="form-label">Search Student / Roll No / Dept</label>
        <input type="text" name="q" class="form-control" value="<?php echo e($q); ?>" placeholder="Search...">
    </div>
    <div class="filter-item">
        <label class="form-label">Verification Status</label>
        <select name="verified" class="form-control">
            <option value="">All Students</option>
            <option value="0" <?php echo $verifiedFilter === '0' ? 'selected' : ''; ?>>Pending Verification</option>
            <option value="1" <?php echo $verifiedFilter === '1' ? 'selected' : ''; ?>>Verified Only</option>
        </select>
    </div>
    <div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?php echo e(url('placement_officer/students.php')); ?>" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Student Academic Records</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Roll No</th>
                    <th>Department &amp; Year</th>
                    <th>CGPA</th>
                    <th>Resume</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($students && $students->num_rows > 0): ?>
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
                                <a href="<?php echo e(url($stu['resume_path'])); ?>" target="_blank" class="badge badge-success">View PDF</a>
                            <?php else: ?>
                                <span class="badge badge-secondary">Missing</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?php echo (int)$stu['is_verified'] === 1 ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo (int)$stu['is_verified'] === 1 ? 'Verified' : 'Unverified'; ?>
                            </span>
                        </td>
                        <td>
                            <a href="<?php echo e(url('placement_officer/students.php?verify=' . (int)$stu['id'])); ?>" class="btn <?php echo (int)$stu['is_verified'] === 1 ? 'btn-outline' : 'btn-success'; ?> btn-sm">
                                <?php echo (int)$stu['is_verified'] === 1 ? 'Mark Unverified' : 'Verify Student'; ?>
                            </a>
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

