<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/admin.php';

if (admin_is_logged_in()) {
    header('Location: ' . YATRA_BASE . '/admin/dashboard.php');
    exit;
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter your admin email and password.';
    } elseif (hash_equals(strtolower(ADMIN_EMAIL), strtolower($email)) && hash_equals(ADMIN_PASSWORD, $password)) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_email'] = ADMIN_EMAIL;
        $_SESSION['admin_name'] = ADMIN_NAME;
        header('Location: ' . YATRA_BASE . '/admin/dashboard.php');
        exit;
    } else {
        $error = 'Invalid admin credentials.';
    }
}

include "../includes/header.php";
?>

<section class="page-banner">
    <div class="container">
        <span class="hero-tag">
            <i class="bi bi-shield-lock-fill"></i>
            ADMIN PORTAL
        </span>
        <h1>YATRA Admin Console</h1>
        <p>Restricted access for managing rail bookings, user accounts, and system integrations.</p>
    </div>
</section>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="result-card p-4 p-md-5">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="admin-login-shield">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-1">Administrator Sign In</h4>
                        <span class="route-badge">Role: Super Admin</span>
                    </div>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger rounded-3 small">
                        <i class="bi bi-exclamation-octagon me-1"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" class="booking-form">
                    <div class="mb-3">
                        <label for="admin-email">ADMIN EMAIL</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-envelope"></i>
                            <input type="email" id="admin-email" name="email" class="form-control"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                placeholder="admin@gmail.com" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="admin-password">PASSWORD</label>
                        <div class="input-group">
                            <div class="input-icon-wrap flex-grow-1">
                                <i class="bi bi-key"></i>
                                <input type="password" id="admin-password" name="password" class="form-control"
                                    style="border-top-right-radius: 0; border-bottom-right-radius: 0;"
                                    placeholder="Enter admin password" required>
                            </div>
                            <button type="button" class="btn btn-outline-secondary px-3"
                                onclick="toggleAdminPass()" title="Show or hide password"
                                style="border-top-right-radius: 10px; border-bottom-right-radius: 10px;">
                                <i class="bi bi-eye" id="admin-pass-icon"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="search-btn w-100">
                        Access Admin Console <i class="bi bi-arrow-right"></i>
                    </button>
                </form>

                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top small text-secondary">
                    <span><i class="bi bi-lock-fill me-1"></i> Session Encrypted</span>
                    <a href="<?= YATRA_BASE ?>/login.php" class="text-decoration-none fw-semibold">
                        User Login →
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleAdminPass() {
        const input = document.getElementById("admin-password");
        const icon = document.getElementById("admin-pass-icon");
        if (!input || !icon) {
            return;
        }
        const isHidden = input.type === "password";
        input.type = isHidden ? "text" : "password";
        icon.className = isHidden ? "bi bi-eye-slash" : "bi bi-eye";
    }
</script>

<?php include "../includes/footer.php"; ?>
