<?php
require_once __DIR__ . '/includes/bootstrap.php';

[$notice, $noticeType] = admin_handle_post_action($pdo, $dbError ?? '', $csrfToken);

$usersState = admin_load_users($pdo);
$bookingsState = admin_load_bookings($pdo);

$usersTableMissing = $usersState['missing'];
$bookingsTableMissing = $bookingsState['missing'];
$usersList = $usersState['rows'];
$allBookings = $bookingsState['rows'];

// CSV Export for Bookings
if (($_GET['export'] ?? '') === 'bookings') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="yatra-bookings-' . date('Ymd-His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Booking Ref', 'Passenger Name', 'Email', 'Train No', 'Train Name', 'From', 'To', 'Date', 'Class', 'Quota', 'Passengers', 'Amount INR', 'Status', 'Payment ID']);
    foreach ($allBookings as $b) {
        fputcsv($out, [
            $b['booking_ref'] ?? '',
            $b['passenger_name'] ?? '',
            $b['passenger_email'] ?? '',
            $b['train_no'] ?? '',
            $b['train_name'] ?? '',
            $b['from'] ?? '',
            $b['to'] ?? '',
            $b['date'] ?? '',
            $b['class'] ?? '',
            $b['quota'] ?? '',
            $b['passengers'] ?? 1,
            $b['total_amount'] ?? 0,
            $b['payment_status'] ?? 'PAID',
            $b['payment_id'] ?? '',
        ]);
    }
    fclose($out);
    exit;
}

$totalRevenue = 0.0;
$totalPassengers = 0;
foreach ($allBookings as $b) {
    $totalRevenue += (float) ($b['total_amount'] ?? 0);
    $totalPassengers += (int) ($b['passengers'] ?? 1);
}

$integrations = admin_get_integrations();
$activeIntegrationCount = count(array_filter($integrations, fn($i) => $i['ok']));

$activeAdminPage = 'overview';
include "../includes/header.php";
?>

<div class="container py-4 py-lg-5">
    <div class="admin-shell">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main id="overview">
            <div class="admin-topbar d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="small text-secondary mb-1">
                        YATRA / Admin Console / <span class="fw-semibold">Overview</span>
                    </div>
                    <h3 class="fw-bold mb-0">Operations Dashboard</h3>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="dashboard.php" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                        <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                    </a>
                    <a href="dashboard.php?export=bookings" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                        <i class="bi bi-download me-1"></i> Export CSV
                    </a>
                    <?php if ($dbConnected && !$usersTableMissing): ?>
                        <button type="button" class="btn btn-cta-amber btn-sm rounded-pill px-3 py-2"
                            data-bs-toggle="collapse" data-bs-target="#createUserCollapse">
                            <i class="bi bi-person-plus-fill me-1"></i> Add User
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($notice !== ''): ?>
                <div class="alert alert-<?= htmlspecialchars($noticeType) ?> rounded-4 p-3 mb-4">
                    <?= htmlspecialchars($notice) ?>
                </div>
            <?php endif; ?>

            <?php if ($dbConnected && ($usersTableMissing || $bookingsTableMissing)): ?>
                <div class="result-card mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h6 class="fw-bold mb-1">Initialize MySQL Tables</h6>
                        <p class="small text-secondary mb-0">
                            Connected to <code>yatra_db</code>. Create the missing <code>users</code> / <code>train_bookings</code> tables in one click.
                        </p>
                    </div>
                    <form method="POST" action="dashboard.php" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="action" value="init_tables">
                        <button type="submit" class="btn btn-cta-amber btn-sm px-4">
                            <i class="bi bi-database-add me-1"></i> Initialize Tables
                        </button>
                    </form>
                </div>
            <?php elseif (!$dbConnected): ?>
                <div class="alert alert-warning rounded-4 p-3 mb-4 small">
                    <i class="bi bi-database-exclamation me-2"></i>
                    <?= htmlspecialchars($dbError ?: 'MySQL database yatra_db is not connected. Start MySQL to persist users and bookings.') ?>
                </div>
            <?php endif; ?>

            <!-- KPI CARDS -->
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-sm-6">
                    <a href="users.php" class="text-decoration-none text-reset d-block h-100">
                        <div class="admin-kpi-card">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="admin-kpi-icon admin-kpi-blue"><i class="bi bi-people-fill"></i></div>
                                <span class="route-badge"><?= $dbConnected ? 'MySQL' : 'Offline' ?></span>
                            </div>
                            <div class="small text-secondary fw-semibold">Registered Users</div>
                            <h3 class="fw-bold mb-0 mt-1"><?= $dbConnected && !$usersTableMissing ? count($usersList) : 0 ?></h3>
                        </div>
                    </a>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <a href="bookings.php" class="text-decoration-none text-reset d-block h-100">
                        <div class="admin-kpi-card">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="admin-kpi-icon admin-kpi-amber"><i class="bi bi-ticket-perforated-fill"></i></div>
                                <span class="route-badge"><?= $totalPassengers ?> Pax</span>
                            </div>
                            <div class="small text-secondary fw-semibold">Train Bookings</div>
                            <h3 class="fw-bold mb-0 mt-1"><?= count($allBookings) ?></h3>
                        </div>
                    </a>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <a href="bookings.php" class="text-decoration-none text-reset d-block h-100">
                        <div class="admin-kpi-card">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="admin-kpi-icon admin-kpi-green"><i class="bi bi-currency-rupee"></i></div>
                                <span class="route-badge">Razorpay</span>
                            </div>
                            <div class="small text-secondary fw-semibold">Total Revenue</div>
                            <h3 class="fw-bold mb-0 mt-1">₹<?= number_format($totalRevenue, 2) ?></h3>
                        </div>
                    </a>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <a href="integrations.php" class="text-decoration-none text-reset d-block h-100">
                        <div class="admin-kpi-card">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="admin-kpi-icon admin-kpi-purple"><i class="bi bi-plug-fill"></i></div>
                                <span class="route-badge">Healthy</span>
                            </div>
                            <div class="small text-secondary fw-semibold">Active Integrations</div>
                            <h3 class="fw-bold mb-0 mt-1"><?= $activeIntegrationCount ?> / <?= count($integrations) ?></h3>
                        </div>
                    </a>
                </div>
            </div>

            <?php if ($dbConnected && !$usersTableMissing): ?>
                <div class="collapse mb-4" id="createUserCollapse">
                    <div class="result-card">
                        <h6 class="fw-bold mb-3">Create New Traveler Account</h6>
                        <form method="POST" action="dashboard.php" class="booking-form">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="action" value="create_user">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-3">
                                    <label for="new-user-name">FULL NAME</label>
                                    <input type="text" id="new-user-name" name="name" class="form-control" placeholder="Traveler name" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="new-user-email">EMAIL</label>
                                    <input type="email" id="new-user-email" name="email" class="form-control" placeholder="traveler@example.com" required>
                                </div>
                                <div class="col-md-3">
                                    <label for="new-user-pass">PASSWORD</label>
                                    <input type="password" id="new-user-pass" name="password" class="form-control" placeholder="Min 6 chars" minlength="6" required>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="search-btn w-100">Create</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-4 mb-4">
                <div class="col-lg-7">
                    <div class="result-card h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0">System Integrations</h5>
                            <a href="integrations.php" class="btn btn-outline-dark btn-sm rounded-pill px-3">Manage</a>
                        </div>
                        <div class="row g-3">
                            <?php foreach ($integrations as $item): ?>
                                <div class="col-sm-6">
                                    <div class="admin-integration-card">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="fw-bold small d-flex align-items-center gap-2">
                                                <i class="bi <?= htmlspecialchars($item['icon']) ?>"></i>
                                                <?= htmlspecialchars($item['name']) ?>
                                            </span>
                                            <span class="admin-dot <?= $item['ok'] ? 'online' : 'offline' ?>"></span>
                                        </div>
                                        <div class="small text-secondary mb-1"><?= htmlspecialchars($item['status']) ?></div>
                                        <code class="small d-block text-truncate"><?= htmlspecialchars($item['detail']) ?></code>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="result-card h-100">
                        <h5 class="fw-bold mb-2">Live Train Inspector</h5>
                        <p class="small text-secondary mb-3">
                            Query any train's schedule, stops, and live running status via RailCore.
                        </p>
                        <form action="integrations.php#train-lookup" method="GET" class="booking-form">
                            <div class="mb-3">
                                <label for="adm-train-no">TRAIN NUMBER</label>
                                <input type="text" id="adm-train-no" name="train_no" class="form-control"
                                    placeholder="e.g. 12343 or 22301" pattern="[0-9]{4,5}" maxlength="5" required>
                            </div>
                            <div class="mb-3">
                                <label for="adm-train-date">JOURNEY DATE</label>
                                <input type="date" id="adm-train-date" name="date" class="form-control"
                                    value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <button type="submit" class="search-btn w-100">
                                Inspect Live Train <i class="bi bi-arrow-right"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="result-card mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Recent Train Bookings</h5>
                    <a href="bookings.php" class="btn btn-outline-dark btn-sm rounded-pill px-3">View All</a>
                </div>
                <?php if (!$allBookings): ?>
                    <p class="small text-secondary mb-0">No train bookings recorded yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Ref</th>
                                    <th>Passenger</th>
                                    <th>Route</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($allBookings, 0, 5) as $b): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars((string) ($b['booking_ref'] ?? '')) ?></strong></td>
                                        <td><?= htmlspecialchars((string) ($b['passenger_name'] ?? '')) ?></td>
                                        <td><span class="route-badge"><?= htmlspecialchars((string) ($b['from'] ?? '')) ?> → <?= htmlspecialchars((string) ($b['to'] ?? '')) ?></span></td>
                                        <td><strong>₹<?= number_format((float) ($b['total_amount'] ?? 0), 2) ?></strong></td>
                                        <td><span class="badge bg-success-subtle text-success rounded-pill px-2"><?= htmlspecialchars((string) ($b['payment_status'] ?? 'PAID')) ?></span></td>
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

<?php include "../includes/footer.php"; ?>
