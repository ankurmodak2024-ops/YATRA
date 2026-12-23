<?php
require_once __DIR__ . '/env.php';

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

if (!defined('YATRA_BASE')) {
    $base = '/YATRA';
    $docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/\\'));
    $appRoot = str_replace('\\', '/', dirname(__DIR__));
    if ($docRoot !== '' && str_starts_with(strtolower($appRoot), strtolower($docRoot))) {
        $rel = substr($appRoot, strlen($docRoot));
        $base = $rel === '' ? '' : '/' . ltrim($rel, '/');
    }
    define('YATRA_BASE', rtrim($base, '/'));
}
