<?php
require_once dirname(__DIR__) . '/config/app.php';

unset($_SESSION['admin_logged_in'], $_SESSION['admin_email'], $_SESSION['admin_name'], $_SESSION['admin_csrf']);

header('Location: ' . YATRA_BASE . '/admin/login.php');
exit;
