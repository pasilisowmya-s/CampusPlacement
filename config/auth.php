<?php
/**
 * Session-Based Authentication & Role-Based Access Control (RBAC)
 */

require_once __DIR__ . '/db.php';

/**
 * Check if a user is currently logged in
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
}

/**
 * Return logged-in user summary from session
 */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id' => (int)$_SESSION['user_id'],
        'name' => $_SESSION['name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'role' => $_SESSION['role'] ?? ''
    ];
}

/**
 * Return dashboard path for a given user role
 */
function dashboard_url_for_role(string $role): string
{
    switch ($role) {
        case 'student':
            return 'student/dashboard.php';
        case 'company':
            return 'company/dashboard.php';
        case 'admin':
            return 'admin/dashboard.php';
        case 'placement_officer':
            return 'placement_officer/dashboard.php';
        default:
            return 'index.php';
    }
}

/**
 * Human-readable role label
 */
function role_label(string $role): string
{
    switch ($role) {
        case 'student':
            return 'Student';
        case 'company':
            return 'Company Recruiter';
        case 'admin':
            return 'Administrator';
        case 'placement_officer':
            return 'Placement Officer';
        default:
            return ucfirst($role);
    }
}

/**
 * Ensure user is logged in; otherwise redirect to login
 */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to access that page.');
        redirect('login.php');
    }
}

/**
 * Enforce role-based access control on protected dashboard pages
 * @param string|array $allowedRoles
 */
function require_role($allowedRoles): void
{
    require_login();
    $allowed = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    $userRole = $_SESSION['role'] ?? '';

    if (!in_array($userRole, $allowed, true)) {
        set_flash('error', 'Unauthorized access! You do not have permission to view that section.');
        redirect(dashboard_url_for_role($userRole));
    }
}

