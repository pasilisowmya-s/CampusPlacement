<?php
require_once __DIR__ . '/config/auth.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_role($_SESSION['role']));
}

$pageTitle = 'Portal Login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email address and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, password, role, status FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Invalid email address or password.';
        } elseif ($user['status'] === 'pending') {
            $error = 'Your account is currently pending administrator approval. Please check back later.';
        } elseif ($user['status'] === 'rejected' || $user['status'] === 'inactive') {
            $error = 'Your account has been deactivated or rejected. Contact the Placement Cell for assistance.';
        } else {
            // If company role, also verify approval_status in companies table
            if ($user['role'] === 'company') {
                $cStmt = $conn->prepare("SELECT approval_status FROM companies WHERE user_id = ? LIMIT 1");
                $cStmt->bind_param('i', $user['id']);
                $cStmt->execute();
                $compRow = $cStmt->get_result()->fetch_assoc();
                $cStmt->close();

                if ($compRow && $compRow['approval_status'] === 'pending') {
                    $error = 'Your company registration is awaiting Admin approval.';
                } elseif ($compRow && $compRow['approval_status'] === 'rejected') {
                    $error = 'Your company registration was rejected by the Admin.';
                }
            }

            if ($error === '') {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                set_flash('success', 'Welcome back, ' . $user['name'] . '!');
                redirect(dashboard_url_for_role($user['role']));
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-wrapper">
    <div style="width:100%;max-width:520px;">
        <div class="auth-card mb-2" style="max-width:none;">
            <h1 class="section-title text-center" style="margin-bottom:4px;">Portal Login</h1>
            <p class="text-small text-muted text-center mb-3">Sign in as Student, Company, Placement Officer, or Admin</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error">
                    <span><?php echo e($error); ?></span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            <?php endif; ?>

            <form method="post">
                <div class="form-group">
                    <label class="form-label" for="login_email">Email Address</label>
                    <input type="email" id="login_email" name="email" class="form-control" required value="<?php echo e($_POST['email'] ?? ''); ?>" placeholder="Enter your registered email">
                </div>

                <div class="form-group">
                    <label class="form-label" for="login_password">Password</label>
                    <div style="display:flex;gap:8px;">
                        <input type="password" id="login_password" name="password" class="form-control" required placeholder="Enter your password">
                        <button type="button" class="btn btn-outline btn-sm" data-toggle-password="login_password">Show</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Sign In</button>
            </form>

            <p class="text-small text-muted text-center mt-2" style="margin-bottom:0;">
                Don't have an account? <a href="<?php echo e(url('register.php')); ?>">Register as Student or Company</a>
            </p>
        </div>

        <div class="card">
            <h3 class="card-title mb-1" style="font-size:0.95rem;">Demo Login Accounts (For Project Testing)</h3>
            <p class="text-small text-muted mb-2">Click any role below to auto-fill credentials:</p>
            <div class="grid grid-2" style="gap:8px;">
                <button type="button" class="btn btn-outline btn-sm" data-fill-login data-email="student@campusplacement.edu" data-pass="Student@123">Fill Student Demo</button>
                <button type="button" class="btn btn-outline btn-sm" data-fill-login data-email="company@techvista.com" data-pass="Company@123">Fill Company Demo</button>
                <button type="button" class="btn btn-outline btn-sm" data-fill-login data-email="officer@campusplacement.edu" data-pass="Officer@123">Fill Officer Demo</button>
                <button type="button" class="btn btn-outline btn-sm" data-fill-login data-email="admin@campusplacement.edu" data-pass="Admin@123">Fill Admin Demo</button>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

