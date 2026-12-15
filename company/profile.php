<?php
require_once __DIR__ . '/../config/auth.php';
require_role('company');

$userId = (int)$_SESSION['user_id'];
$company = get_company_by_user($conn, $userId);
if (!$company) {
    set_flash('error', 'Company profile not found.');
    redirect('logout.php');
}
$pageTitle = 'Company Profile';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $companyName = trim($_POST['company_name'] ?? '');
    $contactNumber = trim($_POST['contact_number'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $industry = trim($_POST['industry'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($contactPerson === '' || $companyName === '' || $contactNumber === '' || $description === '') {
        $errors[] = 'Contact person, company name, contact number, and description are required.';
    }

    if (empty($errors)) {
        $uStmt = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
        $uStmt->bind_param('si', $contactPerson, $userId);
        $uStmt->execute();
        $uStmt->close();
        $_SESSION['name'] = $contactPerson;

        $cStmt = $conn->prepare(
            "UPDATE companies
             SET company_name = ?, contact_number = ?, website = ?, industry = ?, location = ?, description = ?
             WHERE user_id = ?"
        );
        $cStmt->bind_param('ssssssi', $companyName, $contactNumber, $website, $industry, $location, $description, $userId);
        $cStmt->execute();
        $cStmt->close();

        set_flash('success', 'Company profile updated successfully.');
        redirect('company/profile.php');
    }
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

<div class="card" style="max-width:820px;">
    <div class="card-header">
        <h2 class="card-title">Update Company Profile</h2>
        <span class="badge <?php echo status_badge_class($company['approval_status']); ?>">
            Status: <?php echo e(ucfirst($company['approval_status'])); ?>
        </span>
    </div>

    <form method="post">
        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="contact_person">HR / Contact Person Name *</label>
                <input type="text" id="contact_person" name="contact_person" class="form-control" required value="<?php echo e($company['contact_person']); ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="email">Login Email (Read-Only)</label>
                <input type="email" id="email" class="form-control" value="<?php echo e($company['email']); ?>" disabled>
            </div>
        </div>

        <div class="grid grid-2">
            <div class="form-group">
                <label class="form-label" for="company_name">Company Name *</label>
                <input type="text" id="company_name" name="company_name" class="form-control" required value="<?php echo e($company['company_name']); ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="contact_number">Contact Number *</label>
                <input type="text" id="contact_number" name="contact_number" class="form-control" required value="<?php echo e($company['contact_number']); ?>">
            </div>
        </div>

        <div class="grid grid-3">
            <div class="form-group">
                <label class="form-label" for="industry">Industry</label>
                <input type="text" id="industry" name="industry" class="form-control" value="<?php echo e($company['industry']); ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="location">Location</label>
                <input type="text" id="location" name="location" class="form-control" value="<?php echo e($company['location']); ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="website">Website URL</label>
                <input type="url" id="website" name="website" class="form-control" value="<?php echo e($company['website']); ?>">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="description">Company Description *</label>
            <textarea id="description" name="description" class="form-control" required><?php echo e($company['description']); ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Save Company Profile</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

