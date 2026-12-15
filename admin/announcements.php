<?php
require_once __DIR__ . '/../config/auth.php';
require_role('admin');

$pageTitle = 'Manage Announcements';
require_once __DIR__ . '/../includes/announcements_partial.php';
