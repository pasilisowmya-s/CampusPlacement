<?php
require_once __DIR__ . '/../config/auth.php';
require_role('admin');

$pageTitle = 'Placement Reports';
require_once __DIR__ . '/../includes/reports_partial.php';

