<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/razorpay.php';
require_once dirname(__DIR__) . '/config/bookings_store.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (!is_array($input)) {
    $input = $_POST;
}

$orderId = trim((string) ($input['razorpay_order_id'] ?? ''));
$paymentId = trim((string) ($input['razorpay_payment_id'] ?? ''));
$signature = trim((string) ($input['razorpay_signature'] ?? ''));

$pending = yatra_find_pending_order($orderId);
if (!is_array($pending) || ($pending['order_id'] ?? '') !== $orderId) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Pending booking session not found or order mismatch.']);
    exit;
}

if (!razorpay_verify_signature($orderId, $paymentId, $signature)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Payment signature verification failed.']);
    exit;
}

$bookingRef = 'YTR-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

$confirmed = array_merge($pending, [
    'booking_ref' => $bookingRef,
    'payment_id' => $paymentId,
    'payment_status' => 'PAID',
    'paid_at' => date('Y-m-d H:i:s'),
]);

require_once dirname(__DIR__) . '/config/database.php';
yatra_save_booking($confirmed, $pdo instanceof PDO ? $pdo : null);
yatra_clear_pending_order($orderId);

echo json_encode([
    'ok' => true,
    'booking_ref' => $bookingRef,
    'redirect' => YATRA_BASE . '/train/booking_success.php?ref=' . urlencode($bookingRef),
]);
