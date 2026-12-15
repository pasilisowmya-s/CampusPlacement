<?php
if (!isset($pageTitle)) {
    $pageTitle = APP_NAME;
}
$currentPage = basename($_SERVER['PHP_SELF']);
$user = current_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> | <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo e(url('assets/css/style.css')); ?>">
</head>
<body>
<header class="navbar">
    <div class="container navbar-inner">
        <a href="<?php echo e(url('index.php')); ?>" class="brand">
            <span class="brand-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                </svg>
            </span>
            <span>Campus Placement Portal</span>
        </a>

        <button type="button" class="mobile-toggle" id="mobileNavToggle" aria-label="Toggle Menu">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="3" y1="6" x2="21" y2="6"/>
                <line x1="3" y1="12" x2="21" y2="12"/>
                <line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
        </button>

        <div class="nav-collapse" id="navCollapse">
            <ul class="nav-links">
                <li><a href="<?php echo e(url('index.php')); ?>" class="<?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">Home</a></li>
                <li><a href="<?php echo e(url('about.php')); ?>" class="<?php echo $currentPage === 'about.php' ? 'active' : ''; ?>">About</a></li>
                <li><a href="<?php echo e(url('jobs.php')); ?>" class="<?php echo $currentPage === 'jobs.php' ? 'active' : ''; ?>">Jobs</a></li>
                <li><a href="<?php echo e(url('companies.php')); ?>" class="<?php echo $currentPage === 'companies.php' ? 'active' : ''; ?>">Companies</a></li>
                <li><a href="<?php echo e(url('announcements.php')); ?>" class="<?php echo $currentPage === 'announcements.php' ? 'active' : ''; ?>">Announcements</a></li>
            </ul>
        </div>

        <div class="nav-actions">
            <?php if ($user): ?>
                <a href="<?php echo e(url(dashboard_url_for_role($user['role']))); ?>" class="btn btn-primary btn-sm">My Dashboard</a>
                <a href="<?php echo e(url('logout.php')); ?>" class="btn btn-outline btn-sm">Logout</a>
            <?php else: ?>
                <a href="<?php echo e(url('login.php')); ?>" class="btn btn-outline btn-sm">Login</a>
                <a href="<?php echo e(url('register.php')); ?>" class="btn btn-primary btn-sm">Register</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php if ($flash): ?>
<div class="container mt-2">
    <div class="alert alert-<?php echo e($flash['type']); ?>">
        <span><?php echo e($flash['message']); ?></span>
        <button type="button" class="alert-close" aria-label="Close">&times;</button>
    </div>
</div>
<?php endif; ?>

