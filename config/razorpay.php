<?php
/**
 * Razorpay Payment Gateway configuration and helpers (Test Mode).
 */

require_once __DIR__ . '/env.php';

if (!defined('RAZORPAY_KEY_ID')) {
    define('RAZORPAY_KEY_ID', getenv('RAZORPAY_KEY_ID') ?: '');
}

if (!defined('RAZORPAY_KEY_SECRET')) {
    define('RAZORPAY_KEY_SECRET', getenv('RAZORPAY_KEY_SECRET') ?: '');
}

/**
 * Create a Razorpay order via POST https://api.razorpay.com/v1/orders.
 */
function razorpay_create_order(int $amountPaise, string $receipt, array $notes = []): array
{
    if ($amountPaise < 100) {
        return [
            'ok' => false,
            'order' => null,
            'error' => 'Minimum payable amount is ₹1.00.',
        ];
    }

    $payload = json_encode([
        'amount' => $amountPaise,
        'currency' => 'INR',
        'receipt' => substr($receipt, 0, 40),
        'payment_capture' => 1,
        'notes' => $notes,
    ]);

    $url = 'https://api.razorpay.com/v1/orders';
    $rawBody = false;
    $statusCode = 0;
    $transportError = '';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_USERPWD => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        $rawBody = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($rawBody === false) {
            $transportError = curl_error($ch) ?: 'Unable to connect to Razorpay.';
        }
        curl_close($ch);
    } else {
        $authHeader = 'Basic ' . base64_encode(RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Authorization: {$authHeader}\r\nContent-Type: application/json\r\nAccept: application/json\r\n",
                'content' => $payload,
                'timeout' => 20,
                'ignore_errors' => true,
            ],
        ]);
        $rawBody = @file_get_contents($url, false, $context);
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $statusCode = (int) $m[1];
        }
        if ($rawBody === false) {
            $transportError = 'Unable to connect to Razorpay.';
        }
    }

    if ($rawBody === false) {
        return [
            'ok' => false,
            'order' => null,
            'error' => $transportError,
        ];
    }

    $decoded = json_decode($rawBody, true);
    if (!is_array($decoded)) {
        return [
            'ok' => false,
            'order' => null,
            'error' => 'Invalid response from Razorpay (HTTP ' . $statusCode . ').',
        ];
    }

    if ($statusCode < 200 || $statusCode >= 300 || empty($decoded['id'])) {
        $errMsg = $decoded['error']['description'] ?? $decoded['error']['reason'] ?? ('Razorpay error (HTTP ' . $statusCode . ').');
        return [
            'ok' => false,
            'order' => null,
            'error' => (string) $errMsg,
        ];
    }

    return [
        'ok' => true,
        'order' => $decoded,
        'error' => '',
    ];
}

/**
 * Verify Razorpay Checkout payment signature using HMAC-SHA256.
 */
function razorpay_verify_signature(string $orderId, string $paymentId, string $signature): bool
{
    if ($orderId === '' || $paymentId === '' || $signature === '') {
        return false;
    }

    $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, RAZORPAY_KEY_SECRET);
    return hash_equals($expected, $signature);
}
