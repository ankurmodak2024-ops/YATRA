<?php
include "../includes/header.php";
require_once dirname(__DIR__) . '/config/bookings_store.php';
require_once dirname(__DIR__) . '/config/database.php';

$ref = trim($_GET['ref'] ?? '');
$ticket = $ref !== '' ? yatra_find_booking($ref, $pdo instanceof PDO ? $pdo : null) : null;
?>

<section class="page-banner">
    <div class="container">
        <span class="hero-tag">
            <i class="bi bi-patch-check-fill"></i>
            <?= $ticket ? 'PAYMENT CONFIRMED' : 'BOOKING CONFIRMATION' ?>
        </span>
        <h1><?= $ticket ? 'Train Ticket Confirmed' : 'Ticket Not Found' ?></h1>
        <p>
            <?php if ($ticket): ?>
                Your Razorpay payment was verified and your train reservation reference is
                <strong><?= htmlspecialchars((string) $ticket['booking_ref']) ?></strong>.
            <?php else: ?>
                We could not find this booking reference in your current session.
            <?php endif; ?>
        </p>
    </div>
</section>

<div class="container py-5">
    <?php if (!$ticket): ?>
        <div class="result-card text-center py-5">
            <i class="bi bi-ticket-perforated fs-1 text-secondary mb-3 d-block"></i>
            <h4 class="fw-bold mb-2">No Confirmed Ticket Found</h4>
            <p class="text-secondary mb-4">Search for a train and complete checkout to view your confirmed e-ticket.</p>
            <a href="<?= YATRA_BASE ?>/train/search.php" class="btn btn-dark rounded-pill px-4">Search Trains</a>
        </div>
    <?php else: ?>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="result-card p-4 p-md-5">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-4 border-bottom">
                        <div>
                            <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 mb-2">
                                <i class="bi bi-check-circle-fill me-1"></i> PAID VIA RAZORPAY
                            </span>
                            <h3 class="fw-bold mb-1">
                                <?= htmlspecialchars((string) $ticket['train_name']) ?>
                                (#<?= htmlspecialchars((string) $ticket['train_no']) ?>)
                            </h3>
                            <div class="text-secondary small">
                                Booking Ref: <strong class="text-dark"><?= htmlspecialchars((string) $ticket['booking_ref']) ?></strong>
                            </div>
                        </div>
                        <div class="text-md-end">
                            <div class="small text-secondary">Amount Paid</div>
                            <div class="fs-3 fw-bold text-dark">
                                ₹<?= number_format((float) $ticket['total_amount'], 2) ?>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4 py-4 border-bottom">
                        <div class="col-sm-4">
                            <div class="small text-secondary">ROUTE</div>
                            <strong class="fs-5"><?= htmlspecialchars((string) $ticket['from']) ?> → <?= htmlspecialchars((string) $ticket['to']) ?></strong>
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-secondary">JOURNEY DATE</div>
                            <strong><?= htmlspecialchars((string) $ticket['date']) ?></strong>
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-secondary">CLASS / QUOTA</div>
                            <strong><?= htmlspecialchars((string) $ticket['class']) ?> (<?= htmlspecialchars((string) $ticket['quota']) ?>)</strong>
                        </div>
                    </div>

                    <div class="row g-4 py-4 border-bottom small">
                        <div class="col-sm-4">
                            <div class="text-secondary">PASSENGER</div>
                            <strong class="text-dark"><?= htmlspecialchars((string) $ticket['passenger_name']) ?></strong>
                            <div class="text-muted"><?= (int) $ticket['passengers'] ?> Passenger(s)</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="text-secondary">CONTACT</div>
                            <strong class="text-dark d-block"><?= htmlspecialchars((string) $ticket['passenger_email']) ?></strong>
                            <span class="text-muted"><?= htmlspecialchars((string) $ticket['passenger_phone']) ?></span>
                        </div>
                        <div class="col-sm-4">
                            <div class="text-secondary">PAYMENT IDS</div>
                            <div class="text-dark"><strong>Pay:</strong> <?= htmlspecialchars((string) $ticket['payment_id']) ?></div>
                            <div class="text-muted"><strong>Order:</strong> <?= htmlspecialchars((string) $ticket['order_id']) ?></div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-3 pt-4">
                        <button type="button" class="btn btn-dark rounded-pill px-4" onclick="window.print()">
                            <i class="bi bi-printer me-1"></i> Print E-Ticket
                        </button>
                        <a href="<?= YATRA_BASE ?>/train/search.php" class="btn btn-outline-dark rounded-pill px-4">
                            Book Another Train
                        </a>
                        <a href="<?= YATRA_BASE ?>/index.php" class="btn btn-outline-secondary rounded-pill px-4">
                            Back to Home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include "../includes/footer.php"; ?>
