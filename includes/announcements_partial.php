<?php
/**
 * Shared Announcements Management Partial (used by Admin and Placement Officer)
 */
if (!defined('BASE_URL')) {
    exit('Direct access not allowed.');
}

$selfPath = ($_SESSION['role'] === 'admin') ? 'admin/announcements.php' : 'placement_officer/announcements.php';

if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ?");
    $stmt->bind_param('i', $delId);
    $stmt->execute();
    $stmt->close();
    set_flash('success', 'Announcement deleted.');
    redirect($selfPath);
}

if (isset($_GET['toggle'])) {
    $togId = (int)$_GET['toggle'];
    $stmt = $conn->prepare("UPDATE announcements SET is_active = 1 - is_active WHERE id = ?");
    $stmt->bind_param('i', $togId);
    $stmt->execute();
    $stmt->close();
    set_flash('info', 'Announcement visibility updated.');
    redirect($selfPath);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $audience = $_POST['audience'] ?? 'all';
    if (!in_array($audience, ['all', 'students', 'companies'], true)) {
        $audience = 'all';
    }

    if ($title === '' || $message === '') {
        set_flash('error', 'Title and message are required.');
    } else {
        $postedBy = (int)$_SESSION['user_id'];
        $ins = $conn->prepare("INSERT INTO announcements (title, message, audience, posted_by, is_active) VALUES (?, ?, ?, ?, 1)");
        $ins->bind_param('sssi', $title, $message, $audience, $postedBy);
        $ins->execute();
        $ins->close();
        set_flash('success', 'Announcement published successfully!');
    }
    redirect($selfPath);
}

$announcements = $conn->query(
    "SELECT a.*, u.name AS author_name
     FROM announcements a
     LEFT JOIN users u ON a.posted_by = u.id
     ORDER BY a.created_at DESC"
);

require_once __DIR__ . '/sidebar.php';
?>

<div class="card mb-3">
    <div class="card-header">
        <h2 class="card-title">Publish New Announcement</h2>
    </div>
    <form method="post">
        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="title">Announcement Title *</label>
                <input type="text" id="title" name="title" class="form-control" required placeholder="e.g., Pre-Placement Talk Schedule">
            </div>
            <div class="form-group">
                <label class="form-label" for="audience">Target Audience *</label>
                <select id="audience" name="audience" class="form-control">
                    <option value="all">All Users (Students &amp; Companies)</option>
                    <option value="students">Students Only</option>
                    <option value="companies">Companies Only</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="message">Announcement Details *</label>
            <textarea id="message" name="message" class="form-control" required placeholder="Enter notice details, dates, and instructions..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Publish Announcement</button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Published Announcements</h2>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Title &amp; Message</th>
                    <th>Audience</th>
                    <th>Posted By</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($announcements && $announcements->num_rows > 0): ?>
                <?php while ($ann = $announcements->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?php echo e($ann['title']); ?></strong><br>
                            <span class="text-small text-muted"><?php echo e($ann['message']); ?></span>
                        </td>
                        <td><span class="badge badge-info"><?php echo e(ucfirst($ann['audience'])); ?></span></td>
                        <td class="text-small">
                            <?php echo e($ann['author_name'] ?: 'System'); ?><br>
                            <span class="text-muted"><?php echo e(format_date($ann['created_at'])); ?></span>
                        </td>
                        <td>
                            <a href="<?php echo e(url($selfPath . '?toggle=' . (int)$ann['id'])); ?>" class="badge <?php echo (int)$ann['is_active'] === 1 ? 'badge-success' : 'badge-secondary'; ?>">
                                <?php echo (int)$ann['is_active'] === 1 ? 'Active' : 'Hidden'; ?>
                            </a>
                        </td>
                        <td>
                            <a href="<?php echo e(url($selfPath . '?delete=' . (int)$ann['id'])); ?>" class="btn btn-danger btn-sm" data-confirm="Delete this announcement?">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5" class="text-muted">No announcements found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
