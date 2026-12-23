<?php
/**
 * Admin authentication configuration and helper functions.
 */

require_once __DIR__ . '/env.php';

if (!defined('ADMIN_EMAIL')) {
    define('ADMIN_EMAIL', getenv('YATRA_ADMIN_EMAIL') ?: 'admin@gmail.com');
}

if (!defined('ADMIN_PASSWORD')) {
    define('ADMIN_PASSWORD', getenv('YATRA_ADMIN_PASSWORD') ?: 'change_me');
}

if (!defined('ADMIN_NAME')) {
    define('ADMIN_NAME', 'YATRA Admin');
}

function admin_is_logged_in(): bool
{
    return !empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function admin_require_auth(): void
{
    if (!admin_is_logged_in()) {
        header('Location: ' . YATRA_BASE . '/admin/login.php');
        exit;
    }
}

function admin_mask_secret(string $value, int $visiblePrefix = 8, int $visibleSuffix = 4): string
{
    $len = strlen($value);
    if ($len === 0) {
        return 'Not configured';
    }
    if ($len <= ($visiblePrefix + $visibleSuffix)) {
        return str_repeat('*', $len);
    }
    return substr($value, 0, $visiblePrefix) . str_repeat('*', 6) . substr($value, -$visibleSuffix);
}
