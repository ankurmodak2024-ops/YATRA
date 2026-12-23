<?php $activePage = $activeAdminPage ?? 'overview'; ?>
<aside class="admin-sidebar">
    <div class="admin-profile-box">
        <div class="admin-avatar">YA</div>
        <div class="overflow-hidden">
            <div class="fw-bold text-white small text-truncate">
                <?= htmlspecialchars((string) ($_SESSION['admin_name'] ?? ADMIN_NAME)) ?>
            </div>
            <div class="d-flex align-items-center gap-2" style="font-size: 11px; color: #94a3b8;">
                <span class="admin-dot online"></span>
                <span class="text-truncate"><?= htmlspecialchars((string) ($_SESSION['admin_email'] ?? ADMIN_EMAIL)) ?></span>
            </div>
        </div>
    </div>

    <div class="admin-nav-group">Console</div>
    <a href="<?= YATRA_BASE ?>/admin/dashboard.php" class="admin-nav-link <?= $activePage === 'overview' ? 'active' : '' ?>">
        <i class="bi bi-grid-1x2-fill"></i> Overview
    </a>
    <a href="<?= YATRA_BASE ?>/admin/bookings.php" class="admin-nav-link <?= $activePage === 'bookings' ? 'active' : '' ?>">
        <i class="bi bi-ticket-perforated-fill"></i> Train Bookings
    </a>
    <a href="<?= YATRA_BASE ?>/admin/users.php" class="admin-nav-link <?= $activePage === 'users' ? 'active' : '' ?>">
        <i class="bi bi-people-fill"></i> Registered Users
    </a>
    <a href="<?= YATRA_BASE ?>/admin/integrations.php" class="admin-nav-link <?= $activePage === 'integrations' ? 'active' : '' ?>">
        <i class="bi bi-plug-fill"></i> Integrations
    </a>
    <a href="<?= YATRA_BASE ?>/admin/integrations.php#train-lookup" class="admin-nav-link">
        <i class="bi bi-broadcast"></i> Live Train Lookup
    </a>

    <div class="admin-nav-group mt-3">Quick Links</div>
    <a href="<?= YATRA_BASE ?>/train/search.php" class="admin-nav-link">
        <i class="bi bi-search"></i> Search Trains
    </a>
    <a href="<?= YATRA_BASE ?>/index.php" class="admin-nav-link">
        <i class="bi bi-box-arrow-up-right"></i> View Live Site
    </a>
    <a href="<?= YATRA_BASE ?>/admin/logout.php" class="admin-nav-link danger">
        <i class="bi bi-box-arrow-right"></i> Sign Out
    </a>
</aside>
