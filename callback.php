<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/google_auth.php';

function callback_fail(string $message, bool $wantsJson = false): void
{
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => $message]);
        exit;
    }

    $_SESSION['auth_error'] = $message;
    header('Location: ' . YATRA_BASE . '/login.php');
    exit;
}

function complete_google_login(array $profile, bool $wantsJson = false): void
{
    $googleSub = trim((string) ($profile['sub'] ?? ''));
    $email = trim((string) ($profile['email'] ?? ''));
    $emailVerified = ($profile['email_verified'] ?? false) === true || ($profile['email_verified'] ?? '') === 'true';
    $name = trim((string) ($profile['name'] ?? 'Google User'));
    $picture = trim((string) ($profile['picture'] ?? ''));

    if ($email === '' || !$emailVerified) {
        callback_fail('Your Google account does not have a verified email address.', $wantsJson);
    }

    $userId = 'google_' . ($googleSub !== '' ? $googleSub : md5($email));

    require_once __DIR__ . '/config/database.php';
    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $existing = $stmt->fetch();

            if ($existing) {
                $userId = (int) $existing['id'];
                $name = (string) ($existing['name'] ?: $name);
            } else {
                $randomPassword = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
                $insert = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
                $insert->execute([$name, $email, $randomPassword]);
                $userId = (int) $pdo->lastInsertId();
            }
        } catch (PDOException $e) {
            // Proceed with verified Google session even if users table is not initialized yet
        }
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_avatar'] = $picture;
    $_SESSION['auth_provider'] = 'google';

    $redirectUrl = YATRA_BASE . '/user/dashboard.php';
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true, 'redirect' => $redirectUrl]);
        exit;
    }

    header('Location: ' . $redirectUrl);
    exit;
}

// 1) Google Identity Services (GIS) ID Token or OAuth2 Access Token flow (POST)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $raw = file_get_contents('php://input');
    $jsonBody = json_decode($raw ?: '', true);
    $wantsJson = is_array($jsonBody) || str_contains(($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    $credential = trim((string) (($jsonBody['credential'] ?? null) ?? ($_POST['credential'] ?? '')));
    $accessToken = trim((string) (($jsonBody['access_token'] ?? null) ?? ($_POST['access_token'] ?? '')));

    if (!google_has_client_id()) {
        callback_fail('Google Client ID is not configured.', $wantsJson);
    }

    if ($accessToken !== '') {
        $profileRes = google_fetch_userinfo($accessToken);
        if (!$profileRes['ok'] || !is_array($profileRes['data'])) {
            callback_fail($profileRes['error'] ?: 'Failed to verify Google access token.', $wantsJson);
        }
        complete_google_login($profileRes['data'], $wantsJson);
    }

    if ($credential === '') {
        callback_fail('Missing Google sign-in token.', $wantsJson);
    }

    // Verify GIS double-submit CSRF cookie if submitted via standard GIS form POST
    if (isset($_POST['g_csrf_token'], $_COOKIE['g_csrf_token'])) {
        if (!hash_equals((string) $_COOKIE['g_csrf_token'], (string) $_POST['g_csrf_token'])) {
            callback_fail('Invalid Google CSRF token.', $wantsJson);
        }
    }

    $verified = google_verify_id_token($credential);
    if (!$verified['ok'] || !is_array($verified['data'])) {
        callback_fail($verified['error'] ?: 'Google credential verification failed.', $wantsJson);
    }

    complete_google_login($verified['data'], $wantsJson);
}

// 2) OAuth 2.0 Authorization Code flow (GET ?code=...&state=...)
if (!google_is_configured()) {
    callback_fail('Google OAuth secret is not configured for authorization code flow. Add GOOGLE_CLIENT_SECRET in config/google_auth.php.');
}

if (!empty($_GET['error'])) {
    $errDesc = trim((string) ($_GET['error_description'] ?? $_GET['error']));
    callback_fail('Google sign-in cancelled or failed: ' . $errDesc);
}

$code = trim((string) ($_GET['code'] ?? ''));
$state = trim((string) ($_GET['state'] ?? ''));
$expectedState = (string) ($_SESSION['google_oauth_state'] ?? '');
unset($_SESSION['google_oauth_state']);

if ($code === '') {
    callback_fail('Missing authorization code from Google.');
}

if ($expectedState === '' || $state === '' || !hash_equals($expectedState, $state)) {
    callback_fail('Invalid OAuth state token. Please try signing in with Google again.');
}

$tokenRes = google_exchange_code($code);
if (!$tokenRes['ok'] || empty($tokenRes['data']['access_token'])) {
    callback_fail('Google token exchange failed: ' . ($tokenRes['error'] ?: 'Unknown error.'));
}

$profileRes = google_fetch_userinfo((string) $tokenRes['data']['access_token']);
if (!$profileRes['ok'] || !is_array($profileRes['data'])) {
    callback_fail('Failed to fetch Google user profile: ' . ($profileRes['error'] ?: 'Unknown error.'));
}

complete_google_login($profileRes['data'], false);
