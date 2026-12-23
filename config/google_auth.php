<?php
/**
 * Google OAuth 2.0 configuration and helper functions.
 * Register the Authorized Redirect URI in Google Cloud Console as:
 *   http://localhost/YATRA/callback.php  (or your virtual host URL + /callback.php)
 */

if (!defined('GOOGLE_CLIENT_ID')) {
    define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '912134348453-3ieqcis5qbb3eq61pj4schh2cv2g3sli.apps.googleusercontent.com');
}

if (!defined('GOOGLE_CLIENT_SECRET')) {
    define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
}

/**
 * Determine whether Google OAuth Client ID is configured (supports Google Identity Services).
 */
function google_has_client_id(): bool
{
    return GOOGLE_CLIENT_ID !== '';
}

/**
 * Determine whether both Client ID and Secret are configured (for Authorization Code flow).
 */
function google_is_configured(): bool
{
    return GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== '';
}

/**
 * Build the callback redirect URI matching the current scheme, host, and YATRA_BASE.
 */
function google_redirect_uri(): string
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base = defined('YATRA_BASE') ? YATRA_BASE : '/YATRA';

    return $scheme . '://' . $host . $base . '/callback.php';
}

/**
 * Generate the Google OAuth 2.0 authorization URL with CSRF state protection.
 */
function google_auth_url(): string
{
    if (empty($_SESSION['google_oauth_state'])) {
        $_SESSION['google_oauth_state'] = bin2hex(random_bytes(16));
    }

    $params = [
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => google_redirect_uri(),
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'access_type' => 'online',
        'prompt' => 'select_account',
        'state' => $_SESSION['google_oauth_state'],
    ];

    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
}

/**
 * Perform an HTTP request to Google OAuth / UserInfo endpoints.
 */
function google_http_request(string $url, string $method = 'GET', array $postFields = [], array $headers = []): array
{
    $rawBody = false;
    $statusCode = 0;
    $transportError = '';

    $isPost = strtoupper($method) === 'POST';
    $encodedBody = $isPost ? http_build_query($postFields) : '';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => $headers,
        ];
        if ($isPost) {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = $encodedBody;
        }
        curl_setopt_array($ch, $opts);
        $rawBody = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($rawBody === false) {
            $transportError = curl_error($ch) ?: 'Unable to connect to Google OAuth.';
        }
        curl_close($ch);
    } else {
        $httpHeaders = $headers;
        if ($isPost) {
            $httpHeaders[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        $context = stream_context_create([
            'http' => [
                'method' => strtoupper($method),
                'header' => implode("\r\n", $httpHeaders) . "\r\n",
                'content' => $encodedBody,
                'timeout' => 15,
                'ignore_errors' => true,
            ],
        ]);
        $rawBody = @file_get_contents($url, false, $context);
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $statusCode = (int) $m[1];
        }
        if ($rawBody === false) {
            $transportError = 'Unable to connect to Google OAuth.';
        }
    }

    if ($rawBody === false) {
        return ['ok' => false, 'status' => $statusCode, 'data' => null, 'error' => $transportError];
    }

    $decoded = json_decode($rawBody, true);
    if (!is_array($decoded)) {
        return [
            'ok' => false,
            'status' => $statusCode,
            'data' => null,
            'error' => 'Invalid JSON response from Google (HTTP ' . $statusCode . ').',
        ];
    }

    if ($statusCode < 200 || $statusCode >= 300 || isset($decoded['error'])) {
        $errMsg = $decoded['error_description'] ?? $decoded['error'] ?? ('Google OAuth error (HTTP ' . $statusCode . ').');
        return [
            'ok' => false,
            'status' => $statusCode,
            'data' => $decoded,
            'error' => is_string($errMsg) ? $errMsg : 'Google OAuth request failed.',
        ];
    }

    return ['ok' => true, 'status' => $statusCode, 'data' => $decoded, 'error' => ''];
}

/**
 * Exchange an OAuth authorization code for an access token.
 */
function google_exchange_code(string $code): array
{
    return google_http_request(
        'https://oauth2.googleapis.com/token',
        'POST',
        [
            'code' => $code,
            'client_id' => GOOGLE_CLIENT_ID,
            'client_secret' => GOOGLE_CLIENT_SECRET,
            'redirect_uri' => google_redirect_uri(),
            'grant_type' => 'authorization_code',
        ],
        ['Accept: application/json']
    );
}

/**
 * Fetch authenticated user profile from Google OpenID UserInfo endpoint.
 */
function google_fetch_userinfo(string $accessToken): array
{
    return google_http_request(
        'https://www.googleapis.com/oauth2/v3/userinfo',
        'GET',
        [],
        [
            'Authorization: Bearer ' . $accessToken,
            'Accept: application/json',
        ]
    );
}

/**
 * Verify a Google Identity Services ID token (JWT) via Google's tokeninfo endpoint.
 */
function google_verify_id_token(string $idToken): array
{
    $res = google_http_request(
        'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode(trim($idToken)),
        'GET',
        [],
        ['Accept: application/json']
    );

    if (!$res['ok'] || !is_array($res['data'])) {
        return ['ok' => false, 'data' => null, 'error' => $res['error'] ?: 'Invalid Google ID token.'];
    }

    $claims = $res['data'];
    $aud = (string) ($claims['aud'] ?? '');
    $exp = (int) ($claims['exp'] ?? 0);
    $verified = ($claims['email_verified'] ?? false) === true || ($claims['email_verified'] ?? '') === 'true';

    if ($aud !== GOOGLE_CLIENT_ID) {
        return ['ok' => false, 'data' => null, 'error' => 'Google token audience mismatch.'];
    }
    if ($exp > 0 && $exp < time()) {
        return ['ok' => false, 'data' => null, 'error' => 'Google token has expired.'];
    }
    if (!$verified) {
        return ['ok' => false, 'data' => null, 'error' => 'Google email is not verified.'];
    }

    return ['ok' => true, 'data' => $claims, 'error' => ''];
}
