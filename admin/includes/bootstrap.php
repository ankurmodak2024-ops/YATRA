<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/admin.php';

admin_require_auth();

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/config/bookings_store.php';
require_once dirname(__DIR__, 2) . '/config/train_api.php';
require_once dirname(__DIR__, 2) . '/config/razorpay.php';
require_once dirname(__DIR__, 2) . '/config/google_auth.php';
require_once dirname(__DIR__, 2) . '/config/mailer.php';

if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(16));
}
$csrfToken = $_SESSION['admin_csrf'];
$dbConnected = ($pdo instanceof PDO);

/**
 * Load registered users from yatra_db.users safely.
 */
function admin_load_users(?PDO $pdo): array
{
    if (!($pdo instanceof PDO)) {
        return ['missing' => false, 'rows' => []];
    }
    try {
        $stmt = $pdo->query("SELECT id, name, email FROM users ORDER BY id DESC LIMIT 200");
        return ['missing' => false, 'rows' => $stmt ? $stmt->fetchAll() : []];
    } catch (PDOException $e) {
        return ['missing' => true, 'rows' => []];
    }
}

/**
 * Load train bookings from yatra_db.train_bookings merged with session bookings.
 */
function admin_load_bookings(?PDO $pdo): array
{
    $missing = false;
    if ($pdo instanceof PDO) {
        try {
            $pdo->query("SELECT 1 FROM train_bookings LIMIT 1");
        } catch (PDOException $e) {
            $missing = true;
        }
    }

    return ['missing' => $missing, 'rows' => yatra_load_all_bookings($pdo)];
}

/**
 * Return configured system integrations metadata.
 */
function admin_get_integrations(): array
{
    return [
        [
            'name' => 'RailCore API v1',
            'icon' => 'bi-train-front-fill',
            'status' => (defined('RAILCORE_API_KEY') && RAILCORE_API_KEY !== '') ? 'Connected' : 'Missing Key',
            'detail' => admin_mask_secret(RAILCORE_API_KEY),
            'endpoint' => RAILCORE_BASE_URL,
            'ok' => (defined('RAILCORE_API_KEY') && RAILCORE_API_KEY !== ''),
        ],
        [
            'name' => 'Razorpay Checkout',
            'icon' => 'bi-credit-card-2-front-fill',
            'status' => (defined('RAZORPAY_KEY_ID') && RAZORPAY_KEY_ID !== '') ? 'Test Mode' : 'Not Configured',
            'detail' => admin_mask_secret(RAZORPAY_KEY_ID, 10, 4),
            'endpoint' => 'https://api.razorpay.com/v1/orders',
            'ok' => (defined('RAZORPAY_KEY_ID') && RAZORPAY_KEY_ID !== ''),
        ],
        [
            'name' => 'Gmail SMTP OTP',
            'icon' => 'bi-envelope-check-fill',
            'status' => (defined('SMTP_USERNAME') && SMTP_USERNAME !== '') ? 'Active' : 'Not Configured',
            'detail' => SMTP_USERNAME,
            'endpoint' => SMTP_HOST . ':' . SMTP_PORT . ' (STARTTLS)',
            'ok' => (defined('SMTP_USERNAME') && SMTP_USERNAME !== ''),
        ],
        [
            'name' => 'Google OAuth (GIS)',
            'icon' => 'bi-google',
            'status' => google_has_client_id() ? 'Client ID Set' : 'Not Configured',
            'detail' => admin_mask_secret(GOOGLE_CLIENT_ID, 10, 14),
            'endpoint' => google_redirect_uri(),
            'ok' => google_has_client_id(),
        ],
    ];
}

/**
 * Process shared admin POST actions (table init, user create/delete).
 */
function admin_handle_post_action(?PDO $pdo, string $dbError, string $csrfToken): array
{
    $notice = '';
    $noticeType = 'success';

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return [$notice, $noticeType];
    }

    $postedCsrf = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrfToken, $postedCsrf)) {
        return ['Invalid security token. Please refresh and try again.', 'danger'];
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'init_tables') {
        if (!($pdo instanceof PDO)) {
            return [$dbError ?: 'Database connection unavailable.', 'danger'];
        }
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS users (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(120) NOT NULL,
                    email VARCHAR(190) NOT NULL UNIQUE,
                    password VARCHAR(255) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS train_bookings (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    booking_ref VARCHAR(32) NOT NULL UNIQUE,
                    order_id VARCHAR(64) NOT NULL,
                    payment_id VARCHAR(64) NOT NULL,
                    train_no VARCHAR(16) NOT NULL,
                    train_name VARCHAR(150) NOT NULL,
                    from_code VARCHAR(16) NOT NULL,
                    to_code VARCHAR(16) NOT NULL,
                    journey_date DATE NOT NULL,
                    coach_class VARCHAR(16) NOT NULL,
                    quota VARCHAR(16) NOT NULL,
                    passengers INT NOT NULL DEFAULT 1,
                    total_amount DECIMAL(10,2) NOT NULL,
                    passenger_name VARCHAR(120) NOT NULL,
                    passenger_email VARCHAR(190) NOT NULL,
                    passenger_phone VARCHAR(20) NOT NULL,
                    payment_status VARCHAR(24) NOT NULL DEFAULT 'PAID',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            return ['Database tables (users & train_bookings) initialized successfully.', 'success'];
        } catch (PDOException $e) {
            return ['Failed to create tables: ' . $e->getMessage(), 'danger'];
        }
    }

    if ($action === 'create_user' && ($pdo instanceof PDO)) {
        $newName = trim((string) ($_POST['name'] ?? ''));
        $newEmail = trim((string) ($_POST['email'] ?? ''));
        $newPass = (string) ($_POST['password'] ?? '');

        if ($newName === '' || !filter_var($newEmail, FILTER_VALIDATE_EMAIL) || strlen($newPass) < 6) {
            return ['Provide a valid name, email, and password (at least 6 characters).', 'danger'];
        }
        try {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $check->execute([$newEmail]);
            if ($check->fetch()) {
                return ['A user with this email already exists.', 'warning'];
            }
            $ins = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $ins->execute([$newName, $newEmail, password_hash($newPass, PASSWORD_DEFAULT)]);
            return ['User "' . $newName . '" created successfully.', 'success'];
        } catch (PDOException $e) {
            return ['Unable to create user. Ensure the users table is initialized.', 'danger'];
        }
    }

    if ($action === 'delete_user' && ($pdo instanceof PDO)) {
        $delId = (int) ($_POST['user_id'] ?? 0);
        if ($delId > 0) {
            try {
                $del = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $del->execute([$delId]);
                return ['User #' . $delId . ' removed.', 'success'];
            } catch (PDOException $e) {
                return ['Unable to delete user.', 'danger'];
            }
        }
    }

    return [$notice, $noticeType];
}
