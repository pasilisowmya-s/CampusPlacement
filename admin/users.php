<?php
require_once __DIR__ . '/../config/auth.php';
require_role('admin');

$pageTitle = 'Manage User Accounts';
$currentUserId = (int)$_SESSION['user_id'];
$errors = [];

if (isset($_GET['toggle']) && (int)$_GET['toggle'] !== $currentUserId) {
    $uid = (int)$_GET['toggle'];
    $u = $conn->query("SELECT status FROM users WHERE id = " . $uid)->fetch_assoc();
    if ($u) {
        $newStatus = ($u['status'] === 'active') ? 'inactive' : 'active';
        $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->bind_param('si', $newStatus, $uid);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'User account status updated to ' . $newStatus . '.');
    }
    redirect('admin/users.php');
}

if (isset($_GET['delete']) && (int)$_GET['delete'] !== $currentUserId) {
    $uid = (int)$_GET['delete'];
    $del = $conn->prepare("DELETE FROM users WHERE id = ?");
    $del->bind_param('i', $uid);
    $del->execute();
    $del->close();
    set_flash('success', 'User account deleted.');
    redirect('admin/users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $role = $_POST['role'] ?? 'placement_officer';
    $password = $_POST['password'] ?? '';
    $empId = strtoupper(trim($_POST['employee_id'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $errors[] = 'Valid name, email, and password (min 6 chars) are required.';
    }
    if (!in_array($role, ['admin', 'placement_officer'], true)) {
        $errors[] = 'Invalid staff role.';
    }

    if (empty($errors)) {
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
            $uIns = $conn->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, 'active')");
            $uIns->bind_param('ssss', $name, $email, $hashed, $role);
            $uIns->execute();
            $newUid = $uIns->insert_id;
            $uIns->close();

            if ($role === 'placement_officer') {
                if ($empId === '') {
                    $empId = 'TPO-' . date('Y') . '-' . $newUid;
                }
                $oIns = $conn->prepare("INSERT INTO placement_officers (user_id, employee_id, phone) VALUES (?, ?, ?)");
                $oIns->bind_param('iss', $newUid, $empId, $phone);
                $oIns->execute();
                $oIns->close();
            }

            $conn->commit();
            set_flash('success', role_label($role) . ' account created successfully.');
            redirect('admin/users.php');
        } catch (Throwable $ex) {
            $conn->rollback();
            $errors[] = 'Could not create user account (check duplicate Employee ID).';
        }
    }
}

$users = $conn->query("SELECT id, name, email, role, status, created_at FROM users ORDER BY created_at DESC");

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
        <h2 class="card-title">Create Placement Officer or Admin Account</h2>
    </div>
    <form method="post">
        <div class="grid grid-3">
            <div class="form-group">
                <label class="form-label">Full Name *</label>
                <input type="text" name="name" class="form-control" required placeholder="e.g., Prof. Suresh Kulkarni">
            </div>
            <div class="form-group">
                <label class="form-label">Email *</label>
                <input type="email" name="email" class="form-control" required placeholder="officer2@campusplacement.edu">
            </div>
            <div class="form-group">
                <label class="form-label">Role *</label>
                <select name="role" class="form-control">
                    <option value="placement_officer">Placement Officer</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>
        </div>
        <div class="grid grid-3">
            <div class="form-group">
                <label class="form-label">Employee ID (For Officer)</label>
                <input type="text" name="employee_id" class="form-control" placeholder="e.g., TPO-2026-02">
            </div>
            <div class="form-group">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" placeholder="9876543210">
            </div>
            <div class="form-group">
                <label class="form-label">Password (min 6 chars) *</label>
                <input type="password" name="password" class="form-control" required value="Officer@123">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Create Staff Account</button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">All System User Accounts</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($u = $users->fetch_assoc()): ?>
                <tr>
                    <td><strong><?php echo e($u['name']); ?></strong></td>
                    <td><?php echo e($u['email']); ?></td>
                    <td><span class="badge badge-info"><?php echo e(role_label($u['role'])); ?></span></td>
                    <td><span class="badge <?php echo status_badge_class($u['status']); ?>"><?php echo e(ucfirst($u['status'])); ?></span></td>
                    <td class="text-small"><?php echo e(format_date($u['created_at'])); ?></td>
                    <td>
                        <?php if ((int)$u['id'] !== $currentUserId): ?>
                            <a href="<?php echo e(url('admin/users.php?toggle=' . (int)$u['id'])); ?>" class="btn btn-outline btn-sm">
                                <?php echo $u['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                            </a>
                            <a href="<?php echo e(url('admin/users.php?delete=' . (int)$u['id'])); ?>" class="btn btn-danger btn-sm" data-confirm="Delete this user account permanently?">Delete</a>
                        <?php else: ?>
                            <span class="text-small text-muted">Current Admin</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

