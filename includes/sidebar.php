<?php
if (!isset($pageTitle)) {
    $pageTitle = 'Dashboard';
}
$user = current_user();
$role = $user['role'] ?? '';
$currentScript = basename($_SERVER['PHP_SELF']);
$flash = get_flash();

// Role-specific sidebar navigation links
$navItems = [];
if ($role === 'student') {
    $navItems = [
        ['label' => 'Dashboard', 'href' => 'student/dashboard.php', 'file' => 'dashboard.php'],
        ['label' => 'My Profile & Resume', 'href' => 'student/profile.php', 'file' => 'profile.php'],
        ['label' => 'Browse Jobs', 'href' => 'student/jobs.php', 'file' => 'jobs.php'],
        ['label' => 'My Applications', 'href' => 'student/applications.php', 'file' => 'applications.php'],
        ['label' => 'Companies', 'href' => 'companies.php', 'file' => 'companies.php'],
        ['label' => 'Announcements', 'href' => 'announcements.php', 'file' => 'announcements.php'],
    ];
} elseif ($role === 'company') {
    $navItems = [
        ['label' => 'Dashboard', 'href' => 'company/dashboard.php', 'file' => 'dashboard.php'],
        ['label' => 'Company Profile', 'href' => 'company/profile.php', 'file' => 'profile.php'],
        ['label' => 'Post / Manage Jobs', 'href' => 'company/post_job.php', 'file' => 'post_job.php'],
        ['label' => 'Applicants & Interviews', 'href' => 'company/applicants.php', 'file' => 'applicants.php'],
        ['label' => 'Announcements', 'href' => 'announcements.php', 'file' => 'announcements.php'],
    ];
} elseif ($role === 'admin') {
    $navItems = [
        ['label' => 'Dashboard', 'href' => 'admin/dashboard.php', 'file' => 'dashboard.php'],
        ['label' => 'Manage Students', 'href' => 'admin/students.php', 'file' => 'students.php'],
        ['label' => 'Manage Companies', 'href' => 'admin/companies.php', 'file' => 'companies.php'],
        ['label' => 'Manage Jobs', 'href' => 'admin/jobs.php', 'file' => 'jobs.php'],
        ['label' => 'All Applications', 'href' => 'admin/applications.php', 'file' => 'applications.php'],
        ['label' => 'User Accounts', 'href' => 'admin/users.php', 'file' => 'users.php'],
        ['label' => 'Announcements', 'href' => 'admin/announcements.php', 'file' => 'announcements.php'],
        ['label' => 'Placement Reports', 'href' => 'admin/reports.php', 'file' => 'reports.php'],
    ];
} elseif ($role === 'placement_officer') {
    $navItems = [
        ['label' => 'Dashboard', 'href' => 'placement_officer/dashboard.php', 'file' => 'dashboard.php'],
        ['label' => 'Verify Students', 'href' => 'placement_officer/students.php', 'file' => 'students.php'],
        ['label' => 'Partner Companies', 'href' => 'placement_officer/companies.php', 'file' => 'companies.php'],
        ['label' => 'Verify Jobs', 'href' => 'placement_officer/jobs.php', 'file' => 'jobs.php'],
        ['label' => 'Monitor Applications', 'href' => 'placement_officer/applications.php', 'file' => 'applications.php'],
        ['label' => 'Interview Schedules', 'href' => 'placement_officer/interviews.php', 'file' => 'interviews.php'],
        ['label' => 'Announcements', 'href' => 'placement_officer/announcements.php', 'file' => 'announcements.php'],
        ['label' => 'Placement Reports', 'href' => 'placement_officer/reports.php', 'file' => 'reports.php'],
    ];
}

$isDashboardLayout = true;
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
<div class="dashboard-layout">
    <aside class="sidebar" id="dashboardSidebar">
        <div class="sidebar-brand">
            <span class="brand-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                </svg>
            </span>
            <span>Campus Placement</span>
        </div>
        <div class="sidebar-role">
            <?php echo e(role_label($role)); ?> Panel
        </div>
        <ul class="sidebar-nav">
            <?php foreach ($navItems as $item): ?>
                <li>
                    <a href="<?php echo e(url($item['href'])); ?>" class="<?php echo $currentScript === $item['file'] ? 'active' : ''; ?>">
                        <span>&#8226;</span>
                        <span><?php echo e($item['label']); ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="sidebar-footer">
            <a href="<?php echo e(url('index.php')); ?>" class="btn btn-outline btn-sm" style="width:100%;margin-bottom:8px;">Public Portal Home</a>
            <a href="<?php echo e(url('logout.php')); ?>" class="btn btn-danger btn-sm" style="width:100%;" data-confirm="Are you sure you want to log out?">Logout</a>
        </div>
    </aside>

    <div class="dashboard-main">
        <header class="topbar">
            <div class="flex-center">
                <button type="button" class="mobile-toggle sidebar-toggle" id="sidebarToggle" aria-label="Toggle Sidebar">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <line x1="3" y1="12" x2="21" y2="12"/>
                        <line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
                <h1 class="topbar-title"><?php echo e($pageTitle); ?></h1>
            </div>
            <div class="flex-center">
                <span class="text-small text-muted">Signed in as <strong><?php echo e($user['name'] ?? ''); ?></strong></span>
                <span class="badge badge-info"><?php echo e(role_label($role)); ?></span>
            </div>
        </header>

        <main class="dashboard-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?php echo e($flash['type']); ?>">
                    <span><?php echo e($flash['message']); ?></span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            <?php endif; ?>

