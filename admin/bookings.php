<?php
require_once __DIR__ . '/includes/bootstrap.php';

[$notice, $noticeType] = admin_handle_post_action($pdo, $dbError ?? '', $csrfToken);

$bookingsState = admin_load_bookings($pdo);
$bookingsTableMissing = $bookingsState['missing'];
$allBookings = $bookingsState['rows'];

$totalRevenue = 0.0;
$totalPassengers = 0;
foreach ($allBookings as $b) {
    $totalRevenue += (float) ($b['total_amount'] ?? 0);
    $totalPassengers += (int) ($b['passengers'] ?? 1);
}

$activeAdminPage = 'bookings';
include "../includes/header.php";
?>

<div class="container py-4 py-lg-5">
    <div class="admin-shell">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main>
            <div class="admin-topbar d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="small text-secondary mb-1">
                        YATRA / Admin Console / <span class="fw-semibold">Train Bookings</span>
                    </div>
                    <h3 class="fw-bold mb-0">Train Bookings Management</h3>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= YATRA_BASE ?>/admin/dashboard.php?export=bookings" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                        <i class="bi bi-download me-1"></i> Export CSV
                    </a>
                    <a href="<?= YATRA_BASE ?>/train/search.php" class="btn btn-cta-amber btn-sm rounded-pill px-3 py-2">
                        <i class="bi bi-plus-lg me-1"></i> New Train Booking
                    </a>
                </div>
            </div>

            <?php if ($notice !== ''): ?>
                <div class="alert alert-<?= htmlspecialchars($noticeType) ?> rounded-4 p-3 mb-4">
                    <?= htmlspecialchars($notice) ?>
                </div>
            <?php endif; ?>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="admin-kpi-card">
                        <div class="small text-secondary fw-semibold">Total Bookings</div>
                        <h3 class="fw-bold mb-0 mt-1"><?= count($allBookings) ?></h3>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="admin-kpi-card">
                        <div class="small text-secondary fw-semibold">Total Passengers</div>
                        <h3 class="fw-bold mb-0 mt-1"><?= $totalPassengers ?></h3>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="admin-kpi-card">
                        <div class="small text-secondary fw-semibold">Captured Revenue</div>
                        <h3 class="fw-bold mb-0 mt-1">₹<?= number_format($totalRevenue, 2) ?></h3>
                    </div>
                </div>
            </div>

            <?php if ($dbConnected && $bookingsTableMissing): ?>
                <div class="result-card mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h6 class="fw-bold mb-1">Initialize Bookings Table</h6>
                        <p class="small text-secondary mb-0">
                            Create <code>train_bookings</code> in <code>yatra_db</code> to store Razorpay bookings permanently.
                        </p>
                    </div>
                    <form method="POST" action="bookings.php" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="action" value="init_tables">
                        <button type="submit" class="btn btn-cta-amber btn-sm px-4">
                            <i class="bi bi-database-add me-1"></i> Create Table
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="result-card">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold mb-0">All Confirmed Bookings</h5>
                        <small class="text-secondary">Filter by booking ref, passenger, train number, or station</small>
                    </div>
                    <input type="search" class="form-control admin-search-input"
                        placeholder="Search bookings..."
                        oninput="filterAdminTable(this.value, 'bookings-page-table')">
                </div>

                <?php if (!$allBookings): ?>
                    <div class="text-center py-4 text-secondary small">
                        <i class="bi bi-ticket-perforated fs-2 d-block mb-2"></i>
                        No train bookings recorded yet.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small" id="bookings-page-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Booking Ref</th>
                                    <th>Passenger</th>
                                    <th>Train &amp; Route</th>
                                    <th>Journey</th>
                                    <th>Payment ID</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($allBookings as $b): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars((string) ($b['booking_ref'] ?? '')) ?></strong></td>
                                        <td>
                                            <strong><?= htmlspecialchars((string) ($b['passenger_name'] ?? '')) ?></strong>
                                            <div class="text-muted"><?= htmlspecialchars((string) ($b['passenger_email'] ?? '')) ?></div>
                                        </td>
                                        <td>
                                            <div><?= htmlspecialchars((string) ($b['train_name'] ?? '')) ?> (#<?= htmlspecialchars((string) ($b['train_no'] ?? '')) ?>)</div>
                                            <span class="route-badge"><?= htmlspecialchars((string) ($b['from'] ?? '')) ?> → <?= htmlspecialchars((string) ($b['to'] ?? '')) ?></span>
                                        </td>
                                        <td>
                                            <div><?= htmlspecialchars((string) ($b['date'] ?? '')) ?></div>
                                            <small class="text-secondary"><?= htmlspecialchars((string) ($b['class'] ?? '')) ?> (<?= htmlspecialchars((string) ($b['quota'] ?? 'GN')) ?>) • <?= (int) ($b['passengers'] ?? 1) ?> pax</small>
                                        </td>
                                        <td><code><?= htmlspecialchars((string) ($b['payment_id'] ?? '-')) ?></code></td>
                                        <td><strong>₹<?= number_format((float) ($b['total_amount'] ?? 0), 2) ?></strong></td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">
                                                <?= htmlspecialchars((string) ($b['payment_status'] ?? 'PAID')) ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <?php if (!empty($b['booking_ref'])): ?>
                                                <a href="<?= YATRA_BASE ?>/train/booking_success.php?ref=<?= urlencode((string) $b['booking_ref']) ?>"
                                                   class="btn btn-outline-dark btn-sm rounded-pill px-3">
                                                    E-Ticket
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<script>
    function filterAdminTable(query, tableId) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const term = (query || "").trim().toLowerCase();
        table.querySelectorAll("tbody tr").forEach(row => {
            row.style.display = (row.textContent || "").toLowerCase().includes(term) ? "" : "none";
        });
    }
</script>

<?php include "../includes/footer.php"; ?>
