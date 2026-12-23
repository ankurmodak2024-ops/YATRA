<?php
/**
 * Persistent booking storage across MySQL (yatra_db.train_bookings), JSON file store, and session.
 */

function yatra_storage_path(string $filename): string
{
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir . DIRECTORY_SEPARATOR . $filename;
}

function yatra_read_json_map(string $filename): array
{
    $path = yatra_storage_path($filename);
    if (!is_file($path)) {
        return [];
    }
    $raw = @file_get_contents($path);
    $decoded = json_decode($raw ?: '', true);
    return is_array($decoded) ? $decoded : [];
}

function yatra_write_json_map(string $filename, array $map): void
{
    $path = yatra_storage_path($filename);
    @file_put_contents($path, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

/**
 * Save a pending order by order_id so verification survives session drops.
 */
function yatra_save_pending_order(array $pending): void
{
    $orderId = (string) ($pending['order_id'] ?? '');
    if ($orderId === '') {
        return;
    }

    $_SESSION['pending_train_booking'] = $pending;

    $allPending = yatra_read_json_map('pending_orders.json');
    $allPending[$orderId] = $pending;
    // Keep file tidy (last 100 pending orders)
    if (count($allPending) > 100) {
        $allPending = array_slice($allPending, -100, null, true);
    }
    yatra_write_json_map('pending_orders.json', $allPending);
}

/**
 * Retrieve and consume a pending order by order_id.
 */
function yatra_find_pending_order(string $orderId): ?array
{
    $sess = $_SESSION['pending_train_booking'] ?? null;
    if (is_array($sess) && ($sess['order_id'] ?? '') === $orderId) {
        return $sess;
    }

    $allPending = yatra_read_json_map('pending_orders.json');
    if (isset($allPending[$orderId]) && is_array($allPending[$orderId])) {
        return $allPending[$orderId];
    }

    return null;
}

function yatra_clear_pending_order(string $orderId): void
{
    if (isset($_SESSION['pending_train_booking']) && ($_SESSION['pending_train_booking']['order_id'] ?? '') === $orderId) {
        unset($_SESSION['pending_train_booking']);
    }

    $allPending = yatra_read_json_map('pending_orders.json');
    if (isset($allPending[$orderId])) {
        unset($allPending[$orderId]);
        yatra_write_json_map('pending_orders.json', $allPending);
    }
}

/**
 * Save a confirmed booking across Session, storage/bookings.json, and MySQL train_bookings.
 */
function yatra_save_booking(array $confirmed, ?PDO $pdo = null): void
{
    $ref = (string) ($confirmed['booking_ref'] ?? '');
    if ($ref === '') {
        return;
    }

    if (!isset($_SESSION['train_bookings']) || !is_array($_SESSION['train_bookings'])) {
        $_SESSION['train_bookings'] = [];
    }
    $_SESSION['train_bookings'][$ref] = $confirmed;

    $fileBookings = yatra_read_json_map('bookings.json');
    $fileBookings[$ref] = $confirmed;
    yatra_write_json_map('bookings.json', $fileBookings);

    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO train_bookings (
                    booking_ref, order_id, payment_id, train_no, train_name,
                    from_code, to_code, journey_date, coach_class, quota,
                    passengers, total_amount, passenger_name, passenger_email, passenger_phone, payment_status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    payment_id = VALUES(payment_id),
                    payment_status = VALUES(payment_status)
            ");
            $stmt->execute([
                $ref,
                (string) ($confirmed['order_id'] ?? ''),
                (string) ($confirmed['payment_id'] ?? ''),
                (string) ($confirmed['train_no'] ?? ''),
                (string) ($confirmed['train_name'] ?? ''),
                (string) ($confirmed['from'] ?? ''),
                (string) ($confirmed['to'] ?? ''),
                (string) ($confirmed['date'] ?? date('Y-m-d')),
                (string) ($confirmed['class'] ?? '3A'),
                (string) ($confirmed['quota'] ?? 'GN'),
                (int) ($confirmed['passengers'] ?? 1),
                (float) ($confirmed['total_amount'] ?? 0),
                (string) ($confirmed['passenger_name'] ?? ''),
                (string) ($confirmed['passenger_email'] ?? ''),
                (string) ($confirmed['passenger_phone'] ?? ''),
                (string) ($confirmed['payment_status'] ?? 'PAID'),
            ]);
        } catch (PDOException $e) {
            // File store and session already persisted the booking
        }
    }
}

/**
 * Load all confirmed bookings (newest first), merging MySQL, storage/bookings.json, and session.
 */
function yatra_load_all_bookings(?PDO $pdo = null): array
{
    $byRef = [];

    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->query("
                SELECT booking_ref, order_id, payment_id, train_no, train_name,
                       from_code AS `from`, to_code AS `to`, journey_date AS `date`,
                       coach_class AS `class`, quota, passengers, total_amount,
                       passenger_name, passenger_email, passenger_phone, payment_status,
                       created_at AS paid_at
                FROM train_bookings
                ORDER BY id DESC
                LIMIT 250
            ");
            if ($stmt) {
                foreach ($stmt->fetchAll() as $row) {
                    $ref = (string) ($row['booking_ref'] ?? '');
                    if ($ref !== '') {
                        $byRef[$ref] = $row;
                    }
                }
            }
        } catch (PDOException $e) {
            // Fall back cleanly to JSON file + session
        }
    }

    $fileBookings = array_reverse(yatra_read_json_map('bookings.json'), true);
    foreach ($fileBookings as $ref => $row) {
        if (is_array($row) && !isset($byRef[$ref])) {
            $byRef[$ref] = $row;
        }
    }

    $sessBookings = array_reverse($_SESSION['train_bookings'] ?? [], true);
    foreach ($sessBookings as $ref => $row) {
        if (is_array($row) && !isset($byRef[$ref])) {
            $byRef[$ref] = $row;
        }
    }

    return array_values($byRef);
}

/**
 * Find a single confirmed booking by booking_ref across all stores.
 */
function yatra_find_booking(string $ref, ?PDO $pdo = null): ?array
{
    $cleanRef = trim($ref);
    if ($cleanRef === '') {
        return null;
    }

    if (isset($_SESSION['train_bookings'][$cleanRef]) && is_array($_SESSION['train_bookings'][$cleanRef])) {
        return $_SESSION['train_bookings'][$cleanRef];
    }

    $fileBookings = yatra_read_json_map('bookings.json');
    if (isset($fileBookings[$cleanRef]) && is_array($fileBookings[$cleanRef])) {
        return $fileBookings[$cleanRef];
    }

    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("
                SELECT booking_ref, order_id, payment_id, train_no, train_name,
                       from_code AS `from`, to_code AS `to`, journey_date AS `date`,
                       coach_class AS `class`, quota, passengers, total_amount,
                       passenger_name, passenger_email, passenger_phone, payment_status,
                       created_at AS paid_at
                FROM train_bookings
                WHERE booking_ref = ?
                LIMIT 1
            ");
            $stmt->execute([$cleanRef]);
            $row = $stmt->fetch();
            if (is_array($row)) {
                return $row;
            }
        } catch (PDOException $e) {
            // Ignore
        }
    }

    return null;
}
