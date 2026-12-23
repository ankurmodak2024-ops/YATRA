<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/google_auth.php';
require_once __DIR__ . '/config/mailer.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . YATRA_BASE . '/user/dashboard.php');
    exit;
}

$mode = ($_POST['mode'] ?? $_GET['mode'] ?? 'login') === 'register' ? 'register' : 'login';
$error = (string) ($_SESSION['auth_error'] ?? '');
unset($_SESSION['auth_error']);
$success = '';

if (($_GET['reset_otp'] ?? '') === '1') {
    unset($_SESSION['login_otp']);
    header('Location: ' . YATRA_BASE . '/login.php?mode=login');
    exit;
}

if (($_GET['google_setup'] ?? '') === '1' && !google_is_configured()) {
    $error = 'Google Sign-In needs credentials. Set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in config/google_auth.php and add ' . google_redirect_uri() . ' as an Authorized Redirect URI.';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($mode === 'login' && $action === 'verify_otp') {
        $otpInput = preg_replace('/\D+/', '', (string) ($_POST['otp'] ?? ''));
        $pendingOtp = $_SESSION['login_otp'] ?? null;

        if (!is_array($pendingOtp)) {
            $error = 'OTP session expired. Please sign in again.';
        } elseif (time() > (int) ($pendingOtp['expires_at'] ?? 0)) {
            unset($_SESSION['login_otp']);
            $error = 'Your OTP has expired. Please request a new OTP.';
        } elseif ((int) ($pendingOtp['attempts'] ?? 0) >= 5) {
            unset($_SESSION['login_otp']);
            $error = 'Too many incorrect OTP attempts. Please sign in again.';
        } elseif (strlen($otpInput) !== 6 || !password_verify($otpInput, (string) ($pendingOtp['code_hash'] ?? ''))) {
            $_SESSION['login_otp']['attempts'] = (int) ($pendingOtp['attempts'] ?? 0) + 1;
            $remaining = max(0, 5 - $_SESSION['login_otp']['attempts']);
            $error = 'Invalid 6-digit OTP. ' . $remaining . ' attempt(s) remaining.';
        } else {
            $user = $pendingOtp['user'];
            unset($_SESSION['login_otp']);
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = (string) $user['name'];
            $_SESSION['user_email'] = (string) $user['email'];
            $_SESSION['auth_provider'] = 'email_otp';
            header('Location: ' . YATRA_BASE . '/user/dashboard.php');
            exit;
        }
    } elseif ($mode === 'login' && $action === 'resend_otp') {
        $pendingOtp = $_SESSION['login_otp'] ?? null;
        if (!is_array($pendingOtp) || empty($pendingOtp['user']['email'])) {
            $error = 'OTP session not found. Please enter your email and password again.';
        } elseif (time() - (int) ($pendingOtp['sent_at'] ?? 0) < 30) {
            $wait = 30 - (time() - (int) $pendingOtp['sent_at']);
            $error = 'Please wait ' . $wait . ' second(s) before requesting another OTP.';
        } else {
            $newOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $mailRes = yatra_send_login_otp(
                (string) $pendingOtp['user']['email'],
                (string) $pendingOtp['user']['name'],
                $newOtp
            );
            if ($mailRes['ok']) {
                $_SESSION['login_otp']['code_hash'] = password_hash($newOtp, PASSWORD_DEFAULT);
                $_SESSION['login_otp']['expires_at'] = time() + 300;
                $_SESSION['login_otp']['sent_at'] = time();
                $_SESSION['login_otp']['attempts'] = 0;
                $success = 'A new 6-digit OTP has been sent to ' . $pendingOtp['user']['email'] . '.';
            } else {
                $error = $mailRes['error'];
            }
        }
    } else {
        require_once "config/database.php";

        if (!($pdo instanceof PDO)) {
            $error = $dbError ?: 'Database connection failed.';
        } elseif ($mode === 'login') {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($email === '' || $password === '') {
                $error = 'Please enter your email and password.';
            } else {
                try {
                    $stmt = $pdo->prepare("SELECT id, name, email, password FROM users WHERE email = ? LIMIT 1");
                    $stmt->execute([$email]);
                    $user = $stmt->fetch();

                    if ($user && password_verify($password, (string)$user['password'])) {
                        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                        $mailRes = yatra_send_login_otp((string)$user['email'], (string)$user['name'], $otp);

                        if ($mailRes['ok']) {
                            $_SESSION['login_otp'] = [
                                'code_hash' => password_hash($otp, PASSWORD_DEFAULT),
                                'expires_at' => time() + 300,
                                'sent_at' => time(),
                                'attempts' => 0,
                                'user' => [
                                    'id' => (int) $user['id'],
                                    'name' => (string) $user['name'],
                                    'email' => (string) $user['email'],
                                ],
                            ];
                            $success = 'A 6-digit login OTP has been sent to ' . $user['email'] . '.';
                        } else {
                            $error = $mailRes['error'];
                        }
                    } else {
                        $error = 'Invalid email or password.';
                    }
                } catch (PDOException $e) {
                    $error = 'Unable to sign in right now. Please verify the users table in yatra_db.';
                }
            }
        } else {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($name === '' || $email === '' || strlen($password) < 6) {
                $error = 'Provide your full name, valid email, and a password of at least 6 characters.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                try {
                    $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                    $check->execute([$email]);
                    if ($check->fetch()) {
                        $error = 'An account with this email already exists.';
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $insert = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
                        $insert->execute([$name, $email, $hash]);
                        $success = 'Account created successfully. You can now log in.';
                        $mode = 'login';
                    }
                } catch (PDOException $e) {
                    $error = 'Unable to register right now. Please verify the users table in yatra_db.';
                }
            }
        }
    }
}

$awaitingOtp = ($mode === 'login' && isset($_SESSION['login_otp']) && is_array($_SESSION['login_otp']));

include "includes/header.php";
?>

<section class="page-banner">
    <div class="container">
        <span class="hero-tag">
            <i class="bi bi-person-check"></i>
            TRAVELER ACCOUNT
        </span>
        <h1><?= $mode === 'register' ? 'Create Your Account' : ($awaitingOtp ? 'Verify Login OTP' : 'Welcome Back') ?></h1>
        <p>Sign in with email OTP verification or register to manage your YATRA train journeys.</p>
    </div>
</section>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="result-card p-4">

                <div class="booking-tabs mb-4">
                    <a href="?mode=login" class="tab-btn text-decoration-none <?= $mode === 'login' ? 'active' : '' ?>">
                        <i class="bi bi-box-arrow-in-right"></i> User Login
                    </a>
                    <a href="?mode=register" class="tab-btn text-decoration-none <?= $mode === 'register' ? 'active' : '' ?>">
                        <i class="bi bi-person-plus"></i> Register
                    </a>
                    <a href="<?= YATRA_BASE ?>/admin/login.php" class="tab-btn text-decoration-none">
                        <i class="bi bi-shield-lock"></i> Admin
                    </a>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger rounded-3 small">
                        <i class="bi bi-exclamation-octagon me-1"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success !== ''): ?>
                    <div class="alert alert-success rounded-3 small">
                        <i class="bi bi-check-circle me-1"></i>
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <?php if ($awaitingOtp): ?>
                    <?php $otpEmail = (string) ($_SESSION['login_otp']['user']['email'] ?? ''); ?>
                    <p class="small text-secondary mb-3">
                        Enter the 6-digit OTP sent to <strong><?= htmlspecialchars($otpEmail) ?></strong>.
                    </p>

                    <form method="POST" action="login.php?mode=login" class="booking-form">
                        <input type="hidden" name="mode" value="login">
                        <input type="hidden" name="action" value="verify_otp">

                        <div class="mb-3">
                            <label for="login-otp">6-DIGIT LOGIN OTP</label>
                            <input type="text" id="login-otp" name="otp" class="form-control text-center fw-bold fs-5"
                                inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                                placeholder="••••••" autocomplete="one-time-code" required autofocus>
                        </div>

                        <button type="submit" class="search-btn w-100">
                            Verify OTP &amp; Sign In
                            <i class="bi bi-shield-check"></i>
                        </button>
                    </form>

                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <form method="POST" action="login.php?mode=login" class="m-0">
                            <input type="hidden" name="mode" value="login">
                            <input type="hidden" name="action" value="resend_otp">
                            <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold">
                                Resend OTP
                            </button>
                        </form>
                        <a href="?reset_otp=1" class="small text-secondary text-decoration-none">
                            Use another email
                        </a>
                    </div>
                <?php else: ?>
                    <form method="POST" action="login.php?mode=<?= htmlspecialchars($mode) ?>" class="booking-form">
                        <input type="hidden" name="mode" value="<?= htmlspecialchars($mode) ?>">

                        <?php if ($mode === 'register'): ?>
                            <div class="mb-3">
                                <label for="auth-name">FULL NAME</label>
                                <input type="text" id="auth-name" name="name" class="form-control"
                                    value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                                    placeholder="Your full name" required>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="auth-email">EMAIL ADDRESS</label>
                            <input type="email" id="auth-email" name="email" class="form-control"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                placeholder="you@example.com" required>
                        </div>

                        <div class="mb-4">
                            <label for="auth-password">PASSWORD</label>
                            <input type="password" id="auth-password" name="password" class="form-control"
                                placeholder="Enter password" required>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="search-btn w-100">
                                <?= $mode === 'register' ? 'Register / Create Account' : 'Sign In & Send OTP' ?>
                                <i class="bi bi-arrow-right"></i>
                            </button>

                            <?php if ($mode === 'register'): ?>
                                <?php if (google_is_configured()): ?>
                                    <a href="<?= htmlspecialchars(google_auth_url()) ?>"
                                       class="btn btn-outline-dark w-100 rounded-3 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2">
                                        <i class="bi bi-google text-danger"></i>
                                        <span>Sign in with Google</span>
                                    </a>
                                <?php elseif (google_has_client_id()): ?>
                                    <div id="google-auth-alert" class="alert alert-danger d-none rounded-3 small mb-0 mt-1"></div>
                                    <button type="button" id="google-register-btn"
                                        onclick="signInWithGoogle()"
                                        class="btn btn-outline-dark w-100 rounded-3 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2">
                                        <i class="bi bi-google text-danger"></i>
                                        <span>Sign in with Google</span>
                                    </button>
                                <?php else: ?>
                                    <a href="?mode=register&amp;google_setup=1"
                                       class="btn btn-outline-dark w-100 rounded-3 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2">
                                        <i class="bi bi-google text-danger"></i>
                                        <span>Sign in with Google</span>
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </form>
                <?php endif; ?>

                <?php if ($mode === 'register' && !google_is_configured() && google_has_client_id()): ?>
                    <script src="https://accounts.google.com/gsi/client" async defer></script>
                    <script>
                        let googleTokenClient = null;

                        function signInWithGoogle() {
                            const alertBox = document.getElementById("google-auth-alert");
                            alertBox.className = "alert d-none";

                            if (typeof google === "undefined" || !google.accounts || !google.accounts.oauth2) {
                                alertBox.className = "alert alert-warning rounded-3 small mb-0 mt-1";
                                alertBox.textContent = "Google Sign-In is still loading or blocked. Please try again in a moment.";
                                return;
                            }

                            if (!googleTokenClient) {
                                googleTokenClient = google.accounts.oauth2.initTokenClient({
                                    client_id: <?= json_encode(GOOGLE_CLIENT_ID) ?>,
                                    scope: "openid email profile",
                                    callback: handleGoogleTokenResponse
                                });
                            }
                            googleTokenClient.requestAccessToken({ prompt: "select_account" });
                        }

                        async function handleGoogleTokenResponse(tokenResponse) {
                            const alertBox = document.getElementById("google-auth-alert");
                            if (!tokenResponse || !tokenResponse.access_token) {
                                alertBox.className = "alert alert-danger rounded-3 small mb-0 mt-1";
                                alertBox.textContent = tokenResponse?.error_description || "Google sign-in was cancelled.";
                                return;
                            }

                            try {
                                const res = await fetch(<?= json_encode(YATRA_BASE . '/callback.php') ?>, {
                                    method: "POST",
                                    headers: {
                                        "Content-Type": "application/json",
                                        "Accept": "application/json"
                                    },
                                    body: JSON.stringify({ access_token: tokenResponse.access_token })
                                });
                                const data = await res.json();
                                if (!res.ok || !data.ok) {
                                    alertBox.className = "alert alert-danger rounded-3 small mb-0 mt-1";
                                    alertBox.textContent = data.error || "Google sign-in failed.";
                                    return;
                                }
                                window.location.href = data.redirect;
                            } catch (_) {
                                alertBox.className = "alert alert-danger rounded-3 small mb-0 mt-1";
                                alertBox.textContent = "Network error while verifying Google account.";
                            }
                        }
                    </script>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<?php include "includes/footer.php"; ?>
