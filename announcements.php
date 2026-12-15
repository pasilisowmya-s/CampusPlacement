<?php
require_once __DIR__ . '/config/auth.php';
$pageTitle = 'Placement Announcements';

$q = trim($_GET['q'] ?? '');
$audienceFilter = trim($_GET['audience'] ?? '');

$where = ["a.is_active = 1"];
$params = [];
$types = '';

// If logged in as student or company, default to relevant notices unless explicitly filtered
$user = current_user();
if ($audienceFilter !== '') {
    $where[] = "a.audience = ?";
    $params[] = $audienceFilter;
    $types .= 's';
} elseif ($user && $user['role'] === 'student') {
    $where[] = "a.audience IN ('all', 'students')";
} elseif ($user && $user['role'] === 'company') {
    $where[] = "a.audience IN ('all', 'companies')";
}

if ($q !== '') {
    $where[] = "(a.title LIKE ? OR a.message LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}

$sql = "SELECT a.*, u.name AS author_name, u.role AS author_role
        FROM announcements a
        LEFT JOIN users u ON a.posted_by = u.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY a.created_at DESC";

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$announcements = $stmt->get_result();

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="flex-between mb-2">
            <div>
                <h1 class="section-title">Placement Announcements &amp; Notices</h1>
                <p class="section-subtitle">Official updates from Administrators and the Training &amp; Placement Officer.</p>
            </div>
            <?php if ($user): ?>
                <a href="<?php echo e(url(dashboard_url_for_role($user['role']))); ?>" class="btn btn-outline">Back to Dashboard</a>
            <?php endif; ?>
        </div>

        <form method="get" class="filter-bar">
            <div class="filter-item">
                <label class="form-label" for="q">Search Announcements</label>
                <input type="text" id="q" name="q" class="form-control" value="<?php echo e($q); ?>" placeholder="Search keyword...">
            </div>
            <div class="filter-item">
                <label class="form-label" for="audience">Audience</label>
                <select id="audience" name="audience" class="form-control">
                    <option value="">Relevant / All</option>
                    <option value="all" <?php echo $audienceFilter === 'all' ? 'selected' : ''; ?>>All Users</option>
                    <option value="students" <?php echo $audienceFilter === 'students' ? 'selected' : ''; ?>>Students Only</option>
                    <option value="companies" <?php echo $audienceFilter === 'companies' ? 'selected' : ''; ?>>Companies Only</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="<?php echo e(url('announcements.php')); ?>" class="btn btn-outline">Reset</a>
            </div>
        </form>

        <div class="grid grid-2">
            <?php if ($announcements && $announcements->num_rows > 0): ?>
                <?php while ($ann = $announcements->fetch_assoc()): ?>
                    <div class="card">
                        <div class="flex-between mb-1">
                            <span class="badge badge-info">For: <?php echo e(ucfirst($ann['audience'])); ?></span>
                            <span class="text-small text-muted"><?php echo e(format_date($ann['created_at'], true)); ?></span>
                        </div>
                        <h3 style="margin:10px 0 8px;color:var(--primary-dark);"><?php echo e($ann['title']); ?></h3>
                        <p style="white-space:pre-line;color:var(--text-secondary);margin-bottom:12px;"><?php echo e($ann['message']); ?></p>
                        <div class="text-small text-muted">
                            Posted by: <strong><?php echo e($ann['author_name'] ?: 'Placement Cell'); ?></strong>
                            <?php if (!empty($ann['author_role'])): ?>
                                (<?php echo e(role_label($ann['author_role'])); ?>)
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card"><p class="text-muted">No announcements found.</p></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

