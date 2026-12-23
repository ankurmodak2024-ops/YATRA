<?php
require_once dirname(__DIR__) . '/config/app.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . YATRA_BASE . '/login.php');
    exit;
}

include "../includes/header.php";
require_once dirname(__DIR__) . '/config/bookings_store.php';
require_once dirname(__DIR__) . '/config/database.php';

$userName = (string)($_SESSION['user_name'] ?? 'Traveler');
$userEmail = (string)($_SESSION['user_email'] ?? '-');
$userAvatar = (string)($_SESSION['user_avatar'] ?? '');
$authProvider = (string)($_SESSION['auth_provider'] ?? 'email');

$allKnownBookings = yatra_load_all_bookings($pdo instanceof PDO ? $pdo : null);
$trainBookings = array_values(array_filter($allKnownBookings, function ($b) use ($userEmail) {
    $ref = (string)($b['booking_ref'] ?? '');
    if (isset($_SESSION['train_bookings'][$ref])) {
        return true;
    }
    return $userEmail !== '-' && strcasecmp((string)($b['passenger_email'] ?? ''), $userEmail) === 0;
}));
?>

<section class="page-banner">
    <div class="container">
        <span class="hero-tag">
            <i class="bi bi-person-circle"></i>
            MY ACCOUNT
        </span>
        <h1>Welcome, <?= htmlspecialchars($userName) ?></h1>
        <p>Manage your account details, view recent train bookings, and plan upcoming rail journeys.</p>
    </div>
</section>

<div class="container py-5">
    <div class="row g-4">
        <div class="col-md-5">
            <div class="result-card h-100">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <?php if ($userAvatar !== ''): ?>
                        <img src="<?= htmlspecialchars($userAvatar) ?>" alt="Profile avatar"
                             class="rounded-circle" width="52" height="52" referrerpolicy="no-referrer">
                    <?php endif; ?>
                    <div>
                        <h5 class="fw-bold mb-0">Profile Summary</h5>
                        <small class="text-secondary">
                            Signed in via <?= $authProvider === 'google' ? 'Google' : 'Email' ?>
                        </small>
                    </div>
                </div>
                <ul class="list-unstyled small text-secondary mb-0">
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span>Name</span>
                        <strong class="text-dark"><?= htmlspecialchars($userName) ?></strong>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span>Email</span>
                        <strong class="text-dark"><?= htmlspecialchars($userEmail) ?></strong>
                    </li>
                    <li class="d-flex justify-content-between py-2">
                        <span>Status</span>
                        <span class="badge bg-success-subtle text-success rounded-pill px-3">Active</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="col-md-7">
            <div class="result-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <h5 class="fw-bold mb-2">Plan Your Next Trip</h5>
                    <p class="text-secondary small">
                        Look up live Indian Railways train schedules, coach classes, and seat availability.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-3 mt-3">
                    <a href="<?= YATRA_BASE ?>/train/search.php" class="btn btn-cta-amber">
                        <i class="bi bi-train-front me-1"></i> Search Trains
                    </a>
                    <a href="<?= YATRA_BASE ?>/logout.php" class="btn btn-outline-danger rounded-3 px-4 py-2">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php if ($trainBookings): ?>
        <div class="result-card mt-4">
            <h5 class="fw-bold mb-3">Recent Train Bookings</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Booking Ref</th>
                            <th>Train</th>
                            <th>Route</th>
                            <th>Date</th>
                            <th>Class</th>
                            <th>Amount</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($trainBookings as $booking): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars((string)$booking['booking_ref']) ?></strong></td>
                                <td><?= htmlspecialchars((string)$booking['train_name']) ?> (#<?= htmlspecialchars((string)$booking['train_no']) ?>)</td>
                                <td><?= htmlspecialchars((string)$booking['from']) ?> → <?= htmlspecialchars((string)$booking['to']) ?></td>
                                <td><?= htmlspecialchars((string)$booking['date']) ?></td>
                                <td><?= htmlspecialchars((string)$booking['class']) ?></td>
                                <td><strong>₹<?= number_format((float)$booking['total_amount'], 2) ?></strong></td>
                                <td class="text-end">
                                    <a href="<?= YATRA_BASE ?>/train/booking_success.php?ref=<?= urlencode((string)$booking['booking_ref']) ?>"
                                       class="btn btn-outline-dark btn-sm rounded-pill px-3">
                                        View Ticket
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include "../includes/footer.php"; ?>
