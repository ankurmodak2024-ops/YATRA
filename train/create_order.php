<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/train_api.php';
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

$trainNo = trim((string) ($input['train_no'] ?? ''));
$trainName = trim((string) ($input['train_name'] ?? 'Indian Railways Train'));
$fromCode = strtoupper(trim((string) ($input['from'] ?? '')));
$toCode = strtoupper(trim((string) ($input['to'] ?? '')));
$date = railcore_normalize_date((string) ($input['date'] ?? date('Y-m-d')));
$coachClass = strtoupper(trim((string) ($input['class'] ?? '3A')));
$quota = strtoupper(trim((string) ($input['quota'] ?? 'GN'))) ?: 'GN';
$passengers = max(1, min(6, (int) ($input['passengers'] ?? 1)));

$passengerName = trim((string) ($input['passenger_name'] ?? ''));
$passengerEmail = trim((string) ($input['passenger_email'] ?? ''));
$passengerPhone = preg_replace('/\D+/', '', (string) ($input['passenger_phone'] ?? ''));

if ($trainNo === '' || $fromCode === '' || $toCode === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing train route details.']);
    exit;
}

if ($passengerName === '' || !filter_var($passengerEmail, FILTER_VALIDATE_EMAIL) || strlen($passengerPhone) < 10) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Enter a valid passenger name, email, and 10-digit mobile number.']);
    exit;
}

// Compute unit fare authoritatively on the server
$unitFare = null;
$availRes = railcore_get_seat_availability($trainNo, $fromCode, $toCode, $date, $coachClass, $quota);
if ($availRes['ok'] && is_array($availRes['data'])) {
    if ($availRes['source'] === 'route_summary') {
        foreach (($availRes['data']['availability_summary'] ?? []) as $item) {
            if (strtoupper((string) ($item['class_code'] ?? '')) === $coachClass && isset($item['fare'])) {
                $unitFare = (float) $item['fare'];
                break;
            }
        }
    } else {
        $rawFare = $availRes['data']['fare']['total'] ?? $availRes['data']['fare'] ?? null;
        if (is_numeric($rawFare)) {
            $unitFare = (float) $rawFare;
        }
    }
}

if ($unitFare === null || $unitFare <= 0) {
    $fallbackFares = [
        '1A' => 2230,
        'EC' => 2450,
        '2A' => 1350,
        '3A' => 965,
        '3E' => 900,
        'CC' => 890,
        'SL' => 375,
        '2S' => 230,
        'GS' => 180,
    ];
    $unitFare = (float) ($fallbackFares[$coachClass] ?? 500);
}

$totalInr = round($unitFare * $passengers, 2);
$amountPaise = (int) round($totalInr * 100);
$receipt = 'YTR_' . $trainNo . '_' . time();

$orderRes = razorpay_create_order($amountPaise, $receipt, [
    'train_no' => $trainNo,
    'route' => $fromCode . '-' . $toCode,
    'class' => $coachClass,
    'quota' => $quota,
    'journey_date' => $date,
    'passengers' => (string) $passengers,
]);

if (!$orderRes['ok'] || empty($orderRes['order']['id'])) {
    http_response_code(502);
    echo json_encode([
        'ok' => false,
        'error' => $orderRes['error'] ?: 'Failed to initialize Razorpay order.',
    ]);
    exit;
}

$orderId = (string) $orderRes['order']['id'];

yatra_save_pending_order([
    'order_id' => $orderId,
    'train_no' => $trainNo,
    'train_name' => $trainName,
    'from' => $fromCode,
    'to' => $toCode,
    'date' => $date,
    'class' => $coachClass,
    'quota' => $quota,
    'passengers' => $passengers,
    'unit_fare' => $unitFare,
    'total_amount' => $totalInr,
    'amount_paise' => $amountPaise,
    'passenger_name' => $passengerName,
    'passenger_email' => $passengerEmail,
    'passenger_phone' => $passengerPhone,
    'created_at' => date('Y-m-d H:i:s'),
]);

echo json_encode([
    'ok' => true,
    'key_id' => RAZORPAY_KEY_ID,
    'order_id' => $orderId,
    'amount' => $amountPaise,
    'currency' => 'INR',
    'name' => 'YATRA Rail Booking',
    'description' => sprintf('%s (%s) • %s → %s • %s', $trainName, $trainNo, $fromCode, $toCode, $coachClass),
    'prefill' => [
        'name' => $passengerName,
        'email' => $passengerEmail,
        'contact' => $passengerPhone,
    ],
]);
