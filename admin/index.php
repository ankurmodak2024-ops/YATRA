<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/admin.php';

if (admin_is_logged_in()) {
    header('Location: ' . YATRA_BASE . '/admin/dashboard.php');
    exit;
}

header('Location: ' . YATRA_BASE . '/admin/login.php');
exit;
