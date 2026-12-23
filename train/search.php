<?php
include "../includes/header.php";

$source = trim($_GET['source'] ?? '');
$destination = trim($_GET['destination'] ?? '');
$date = $_GET['date'] ?? date('Y-m-d');
$hasSearched = ($source !== '' && $destination !== '' && $date !== '');

$trains = [];
$apiError = '';
$resolvedFrom = ['code' => '', 'name' => $source];
$resolvedTo = ['code' => '', 'name' => $destination];

if ($hasSearched) {
    require_once "../config/train_api.php";

    $result = railcore_search_trains($source, $destination, $date);
    $resolvedFrom = $result['from'];
    $resolvedTo = $result['to'];

    if ($result['ok']) {
        $trains = $result['trains'];
    } else {
        $apiError = $result['error'];
    }
}

if (!function_exists('format_railcore_days')) {
    function format_railcore_days($days): string
    {
        if (is_array($days)) {
            if (count($days) >= 7) {
                return 'Daily';
            }
            $formatted = array_map(fn($d) => ucfirst(strtolower((string) $d)), $days);
            return $formatted ? implode(', ', $formatted) : 'Check schedule';
        }
        return 'Check schedule';
    }
}
?>

<section class="page-banner">
    <div class="container">
        <span class="hero-tag">
            <i class="bi bi-train-front-fill"></i>
            LIVE TRAIN SEARCH
        </span>
        <h1>Available Trains</h1>
        <p>
            <?php if ($hasSearched): ?>
                Showing live rail connections from
                <strong><?= htmlspecialchars($resolvedFrom['name'] ?: $source) ?><?= $resolvedFrom['code'] ? ' (' . htmlspecialchars($resolvedFrom['code']) . ')' : '' ?></strong>
                to
                <strong><?= htmlspecialchars($resolvedTo['name'] ?: $destination) ?><?= $resolvedTo['code'] ? ' (' . htmlspecialchars($resolvedTo['code']) . ')' : '' ?></strong>
                on <strong><?= htmlspecialchars($date) ?></strong>
            <?php else: ?>
                Search live Indian Railways train routes, schedules, coach classes, fares, and availability.
            <?php endif; ?>
        </p>
    </div>
</section>

<div class="container pb-5">
    <div class="search-filter-card mb-4">
        <form action="search.php" method="GET" class="booking-form">
            <div class="booking-grid">
                <div>
                    <label for="train-search-source">FROM STATION (NAME OR CODE)</label>
                    <div class="input-icon-wrap">
                        <i class="bi bi-geo-alt"></i>
                        <input type="text" id="train-search-source" name="source" list="train-search-stations"
                            value="<?= htmlspecialchars($source) ?>"
                            placeholder="e.g. Howrah or HWH" class="form-control"
                            oninput="suggestTrainStations(this.value, 'train-search-stations')" required>
                    </div>
                </div>

                <div class="booking-grid-swap">
                    <button type="button" class="swap-btn" title="Swap stations" aria-label="Swap stations"
                        onclick="swapLocations('train-search-source', 'train-search-destination')">
                        <i class="bi bi-arrow-left-right"></i>
                    </button>
                </div>

                <div>
                    <label for="train-search-destination">TO STATION (NAME OR CODE)</label>
                    <div class="input-icon-wrap">
                        <i class="bi bi-pin-map"></i>
                        <input type="text" id="train-search-destination" name="destination" list="train-search-stations"
                            value="<?= htmlspecialchars($destination) ?>"
                            placeholder="e.g. New Jalpaiguri or NJP" class="form-control"
                            oninput="suggestTrainStations(this.value, 'train-search-stations')" required>
                    </div>
                </div>

                <div class="booking-grid-date">
                    <label for="train-search-date">JOURNEY DATE</label>
                    <div class="input-icon-wrap">
                        <i class="bi bi-calendar-event"></i>
                        <input type="date" id="train-search-date" name="date"
                            value="<?= htmlspecialchars($date) ?>"
                            min="<?= date('Y-m-d') ?>" class="form-control" required>
                    </div>
                </div>

                <div class="booking-grid-submit">
                    <button type="submit" class="search-btn w-100">
                        Search Trains <i class="bi bi-search"></i>
                    </button>
                </div>
            </div>

            <div class="quick-route-row">
                <span>Popular:</span>
                <button type="button" class="quick-chip"
                    onclick="fillRoute('train-search-source', 'train-search-destination', 'Howrah Junction (HWH)', 'New Jalpaiguri (NJP)')">
                    Howrah → New Jalpaiguri
                </button>
                <button type="button" class="quick-chip"
                    onclick="fillRoute('train-search-source', 'train-search-destination', 'Sealdah (SDAH)', 'New Jalpaiguri (NJP)')">
                    Sealdah → New Jalpaiguri
                </button>
                <button type="button" class="quick-chip"
                    onclick="fillRoute('train-search-source', 'train-search-destination', 'Howrah Junction (HWH)', 'New Delhi (NDLS)')">
                    Howrah → New Delhi
                </button>
            </div>

            <datalist id="train-search-stations">
                <option value="Howrah Junction (HWH)">
                <option value="New Jalpaiguri (NJP)">
                <option value="Sealdah (SDAH)">
                <option value="Kolkata (KOAA)">
                <option value="Durgapur (DGR)">
                <option value="Asansol Jn (ASN)">
                <option value="New Delhi (NDLS)">
                <option value="Patna Jn (PNBE)">
            </datalist>
        </form>
    </div>

    <?php if ($apiError !== ''): ?>
        <div class="alert alert-danger rounded-4 p-4">
            <i class="bi bi-exclamation-octagon me-2"></i>
            <?= htmlspecialchars($apiError) ?>
            <?php if (stripos($apiError, 'API key') !== false): ?>
                <div class="small mt-2">
                    Update <code>RAILCORE_API_KEY</code> in <code>config/train_api.php</code> with an active key from your RailCore dashboard.
                </div>
            <?php endif; ?>
        </div>
    <?php elseif (!$hasSearched): ?>
        <div class="result-card text-center py-5">
            <i class="bi bi-train-front fs-1 text-secondary mb-3 d-block"></i>
            <h4 class="fw-bold">Search Live Indian Railways Trains</h4>
            <p class="text-secondary mb-0">Enter station names or codes (like <strong>HWH</strong> and <strong>NJP</strong>) above to fetch live trains.</p>
        </div>
    <?php elseif (!$trains): ?>
        <div class="alert alert-warning rounded-4 p-4">
            <i class="bi bi-exclamation-triangle me-2"></i>
            No direct trains found between <?= htmlspecialchars($resolvedFrom['code']) ?> and <?= htmlspecialchars($resolvedTo['code']) ?> for <?= htmlspecialchars($date) ?>.
        </div>
    <?php endif; ?>

    <?php foreach ($trains as $train):
        $trainNo = (string)($train['train_number'] ?? '');
        $trainName = (string)($train['extended_train_name'] ?? $train['train_name'] ?? 'Train');
        $trainType = str_replace('_', ' ', (string)($train['train_type'] ?? ''));
        $fromStnCode = (string)($train['from_station_code'] ?? $resolvedFrom['code']);
        $toStnCode = (string)($train['to_station_code'] ?? $resolvedTo['code']);
        $fromStnName = (string)($train['from_station_name'] ?? $fromStnCode);
        $toStnName = (string)($train['to_station_name'] ?? $toStnCode);
        $depTime = (string)($train['departure_time'] ?? '--:--');
        $arrTime = (string)($train['arrival_time'] ?? '--:--');
        $durationText = railcore_format_duration((int)($train['duration_minutes'] ?? 0));
        $distanceKm = $train['distance_km'] ?? null;
        $runningDays = format_railcore_days($train['running_days'] ?? []);
        $availSummary = is_array($train['availability_summary'] ?? null) ? $train['availability_summary'] : [];
    ?>
        <div class="result-card mb-3">
            <div class="row align-items-center g-3">
                <div class="col-lg-4">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="route-badge">#<?= htmlspecialchars($trainNo) ?></span>
                        <?php if ($trainType !== ''): ?>
                            <span class="route-badge"><?= htmlspecialchars($trainType) ?></span>
                        <?php endif; ?>
                        <span class="route-badge"><?= htmlspecialchars($runningDays) ?></span>
                    </div>
                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($trainName) ?></h5>
                    <?php if ($distanceKm !== null): ?>
                        <small class="text-secondary"><?= (int)$distanceKm ?> km</small>
                    <?php endif; ?>
                </div>

                <div class="col-lg-3 col-6">
                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($depTime) ?></h5>
                    <small class="text-secondary">
                        <?= htmlspecialchars($fromStnName) ?> (<?= htmlspecialchars($fromStnCode) ?>)
                    </small>
                </div>

                <div class="col-lg-2 col-6">
                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($arrTime) ?></h5>
                    <small class="text-secondary d-block">
                        <?= htmlspecialchars($toStnName) ?> (<?= htmlspecialchars($toStnCode) ?>)
                    </small>
                    <?php if ($durationText !== ''): ?>
                        <small class="text-muted"><?= htmlspecialchars($durationText) ?></small>
                    <?php endif; ?>
                </div>

                <div class="col-lg-3 text-lg-end">
                    <a href="details.php?train_no=<?= urlencode($trainNo) ?>&from=<?= urlencode($fromStnCode) ?>&to=<?= urlencode($toStnCode) ?>&date=<?= urlencode($date) ?>"
                       class="btn btn-dark rounded-pill px-4">
                        View Classes &amp; Schedule
                    </a>
                </div>
            </div>

            <?php if ($availSummary): ?>
                <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top">
                    <?php foreach ($availSummary as $cls):
                        $clsCode = (string)($cls['class_code'] ?? '');
                        $clsFare = $cls['fare'] ?? null;
                        $clsText = (string)($cls['text'] ?? $cls['status'] ?? '');
                        $clsStatus = strtoupper((string)($cls['status'] ?? ''));
                        $chipClass = str_contains($clsStatus, 'AVAILABLE')
                            ? 'border-success text-success'
                            : (str_contains($clsStatus, 'WAITLIST') || str_contains($clsStatus, 'RAC')
                                ? 'border-warning text-dark'
                                : 'text-secondary');
                        $clsHref = 'details.php?' . http_build_query([
                            'train_no' => $trainNo,
                            'from' => $fromStnCode,
                            'to' => $toStnCode,
                            'date' => $date,
                            'class' => $clsCode,
                        ]);
                    ?>
                        <a href="<?= htmlspecialchars($clsHref) ?>"
                           class="badge bg-light border <?= $chipClass ?> text-decoration-none px-3 py-2 fw-semibold">
                            <?= htmlspecialchars($clsCode) ?>
                            <?php if ($clsFare !== null): ?>
                                • ₹<?= number_format((float)$clsFare) ?>
                            <?php endif; ?>
                            <?php if ($clsText !== ''): ?>
                                <span class="fw-normal ms-1">(<?= htmlspecialchars($clsText) ?>)</span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<?php include "../includes/footer.php"; ?>
