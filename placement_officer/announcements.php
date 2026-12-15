<?php
require_once __DIR__ . '/../config/auth.php';
require_role('placement_officer');

$pageTitle = 'Placement Announcements';
require_once __DIR__ . '/../includes/announcements_partial.php';

