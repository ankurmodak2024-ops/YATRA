<?php
require_once __DIR__ . '/includes/bootstrap.php';

$integrations = admin_get_integrations();
$activeIntegrationCount = count(array_filter($integrations, fn($i) => $i['ok']));

$lookupTrainNo = trim((string) ($_GET['train_no'] ?? ''));
$lookupDate = railcore_normalize_date((string) ($_GET['date'] ?? date('Y-m-d')));
$lookupSchedule = null;
$lookupLive = null;
$lookupError = '';

if ($lookupTrainNo !== '') {
    $schedRes = railcore_get_train_schedule($lookupTrainNo);
    if ($schedRes['ok'] && is_array($schedRes['data'])) {
        $lookupSchedule = $schedRes['data'];
    } else {
        $lookupError = $schedRes['error'] ?: 'Unable to fetch train schedule.';
    }

    $liveRes = railcore_get_live_status($lookupTrainNo, $lookupDate);
    if ($liveRes['ok'] && is_array($liveRes['data'])) {
        $lookupLive = $liveRes['data'];
    }
}

$activeAdminPage = 'integrations';
include "../includes/header.php";
?>

<div class="container py-4 py-lg-5">
    <div class="admin-shell">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <main>
            <div class="admin-topbar d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="small text-secondary mb-1">
                        YATRA / Admin Console / <span class="fw-semibold">Integrations</span>
                    </div>
                    <h3 class="fw-bold mb-0">System Integrations &amp; Live Lookup</h3>
                </div>
                <span class="route-badge px-3 py-2">
                    <?= $activeIntegrationCount ?> / <?= count($integrations) ?> Active
                </span>
            </div>

            <!-- INTEGRATIONS CARDS -->
            <div class="row g-3 mb-4">
                <?php foreach ($integrations as $item): ?>
                    <div class="col-md-6">
                        <div class="result-card h-100">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="admin-kpi-icon admin-kpi-amber" style="width:40px;height:40px;font-size:17px;">
                                        <i class="bi <?= htmlspecialchars($item['icon']) ?>"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0"><?= htmlspecialchars($item['name']) ?></h6>
                                        <small class="text-secondary"><?= htmlspecialchars($item['status']) ?></small>
                                    </div>
                                </div>
                                <span class="admin-dot <?= $item['ok'] ? 'online' : 'offline' ?>"></span>
                            </div>
                            <div class="small text-secondary mt-3">
                                <div><strong>Credential / ID:</strong> <code><?= htmlspecialchars($item['detail']) ?></code></div>
                                <div class="mt-1 text-truncate"><strong>Endpoint:</strong> <code><?= htmlspecialchars($item['endpoint']) ?></code></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- LIVE TRAIN LOOKUP -->
            <div class="result-card" id="train-lookup">
                <h5 class="fw-bold mb-2">Live Train Inspector (RailCore v1)</h5>
                <p class="small text-secondary mb-3">
                    Run a direct admin lookup by train number (e.g., <strong>12343</strong> or <strong>22301</strong>) to inspect schedule metadata and live status.
                </p>

                <form method="GET" action="integrations.php#train-lookup" class="booking-form mb-4">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="int-train-no">TRAIN NUMBER</label>
                            <input type="text" id="int-train-no" name="train_no" class="form-control"
                                value="<?= htmlspecialchars($lookupTrainNo) ?>"
                                placeholder="e.g. 12343" pattern="[0-9]{4,5}" maxlength="5" required>
                        </div>
                        <div class="col-md-4">
                            <label for="int-train-date">JOURNEY DATE</label>
                            <input type="date" id="int-train-date" name="date" class="form-control"
                                value="<?= htmlspecialchars($lookupDate) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="search-btn w-100">
                                Run Diagnostic Lookup <i class="bi bi-broadcast"></i>
                            </button>
                        </div>
                    </div>
                </form>

                <?php if ($lookupError !== ''): ?>
                    <div class="alert alert-danger rounded-3 small mb-0">
                        <?= htmlspecialchars($lookupError) ?>
                    </div>
                <?php elseif ($lookupSchedule): ?>
                    <div class="admin-integration-card">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <h6 class="fw-bold mb-0">
                                #<?= htmlspecialchars((string) ($lookupSchedule['train_number'] ?? $lookupTrainNo)) ?> —
                                <?= htmlspecialchars((string) ($lookupSchedule['train_name'] ?? 'Train')) ?>
                            </h6>
                            <a href="<?= YATRA_BASE ?>/train/details.php?train_no=<?= urlencode($lookupTrainNo) ?>&date=<?= urlencode($lookupDate) ?>&live=1"
                               class="btn btn-outline-dark btn-sm rounded-pill px-3">
                                Open Full Details
                            </a>
                        </div>
                        <div class="small text-secondary mb-2">
                            Route: <strong><?= htmlspecialchars((string) ($lookupSchedule['source_station_code'] ?? '')) ?> → <?= htmlspecialchars((string) ($lookupSchedule['destination_station_code'] ?? '')) ?></strong>
                            • Stops: <strong><?= count($lookupSchedule['stops'] ?? []) ?></strong>
                            • Classes: <strong><?= htmlspecialchars(implode(', ', $lookupSchedule['classes'] ?? [])) ?></strong>
                        </div>
                        <?php if ($lookupLive): ?>
                            <div class="small border-top pt-2 mt-2">
                                <strong>Live Status:</strong>
                                <?= htmlspecialchars((string) ($lookupLive['status_text'] ?? $lookupLive['status'] ?? 'Unknown')) ?>
                                <?php if (!empty($lookupLive['current_station_name'])): ?>
                                    • Current: <strong><?= htmlspecialchars((string) $lookupLive['current_station_name']) ?></strong>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
