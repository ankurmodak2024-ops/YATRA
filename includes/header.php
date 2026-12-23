<?php
require_once dirname(__DIR__) . '/config/app.php';

$currentPath = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');
$isTrain = str_contains($currentPath, '/train/');
$isUser = str_contains($currentPath, '/user/');
$isAdmin = str_contains($currentPath, '/admin/');
$isAbout = str_ends_with($currentPath, '/about.php');
$isServices = str_ends_with($currentPath, '/services.php');
$isLogin = str_ends_with($currentPath, '/login.php');
$isHome = !$isTrain && !$isUser && !$isAdmin && !$isAbout && !$isServices && !$isLogin && str_ends_with($currentPath, '/index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="YATRA - Reliable train ticket booking across Indian Railways routes with live schedules, fares, and instant reservations.">

    <title>YATRA - Train Ticket Booking</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= YATRA_BASE ?>/assets/css/style.css?v=<?= @filemtime(dirname(__DIR__) . '/assets/css/style.css') ?: '1' ?>">
    <script>
        window.YATRA_BASE = <?= json_encode(YATRA_BASE) ?>;
        (function () {
            try {
                if (localStorage.getItem('yatra_theme') === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (_) {}
        })();
    </script>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark yatra-nav sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="<?= YATRA_BASE ?>/index.php">
            <span class="brand-icon">Y</span>
            <span>YATRA</span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse"
            data-bs-target="#navbarMenu" aria-controls="navbarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2 mt-3 mt-lg-0">

                <li class="nav-item">
                    <a class="nav-link <?= $isHome ? 'active' : '' ?>" href="<?= YATRA_BASE ?>/index.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $isTrain ? 'active' : '' ?>" href="<?= YATRA_BASE ?>/train/search.php">
                        <i class="bi bi-train-front me-1"></i>Train
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $isServices ? 'active' : '' ?>" href="<?= YATRA_BASE ?>/services.php">Services</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $isAbout ? 'active' : '' ?>" href="<?= YATRA_BASE ?>/about.php">About</a>
                </li>

                <li class="nav-item ms-lg-1">
                    <button type="button" id="theme-toggle" class="theme-toggle-btn"
                        onclick="toggleTheme()" aria-label="Toggle dark or light theme" title="Toggle theme">
                        <i class="bi bi-moon-stars-fill" id="theme-toggle-icon"></i>
                    </button>
                </li>

                <?php if (!empty($_SESSION['admin_logged_in'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isAdmin ? 'active' : '' ?>" href="<?= YATRA_BASE ?>/admin/dashboard.php">
                            <i class="bi bi-speedometer2 me-1"></i>Admin Panel
                        </a>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <a href="<?= YATRA_BASE ?>/admin/logout.php" class="btn btn-nav-cta rounded-pill px-4">
                            Admin Logout
                        </a>
                    </li>
                <?php elseif (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isUser ? 'active' : '' ?>" href="<?= YATRA_BASE ?>/user/dashboard.php">
                            <i class="bi bi-person-circle me-1"></i>My Account
                        </a>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <a href="<?= YATRA_BASE ?>/logout.php" class="btn btn-nav-cta rounded-pill px-4">
                            Logout
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item dropdown ms-lg-2">
                        <button type="button" class="btn btn-nav-cta rounded-pill px-4 dropdown-toggle"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            Login / Register
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end yatra-dropdown mt-2">
                            <li>
                                <a class="dropdown-item d-flex align-items-center gap-2" href="<?= YATRA_BASE ?>/login.php">
                                    <i class="bi bi-person-fill"></i>
                                    <span>User Login / Register</span>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center gap-2" href="<?= YATRA_BASE ?>/admin/login.php">
                                    <i class="bi bi-shield-lock-fill"></i>
                                    <span>Admin Login</span>
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>
