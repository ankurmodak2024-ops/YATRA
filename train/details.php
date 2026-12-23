<?php
include "../includes/header.php";

$trainNo = trim($_GET['train_no'] ?? $_GET['id'] ?? '');
$fromCode = strtoupper(trim($_GET['from'] ?? ''));
$toCode = strtoupper(trim($_GET['to'] ?? ''));
$date = $_GET['date'] ?? date('Y-m-d');
$selectedClass = strtoupper(trim($_GET['class'] ?? ''));
$selectedQuota = strtoupper(trim($_GET['quota'] ?? 'GN'));
$checkLive = (($_GET['live'] ?? '') === '1');

$scheduleData = null;
$stops = [];
$classes = [];
$seatResult = null;
$seatError = '';
$liveData = null;
$liveError = '';
$infoError = '';

if ($trainNo !== '') {
    require_once "../config/train_api.php";

    $schedRes = railcore_get_train_schedule($trainNo);
    if ($schedRes['ok'] && is_array($schedRes['data'])) {
        $scheduleData = $schedRes['data'];
        $stops = is_array($scheduleData['stops'] ?? null) ? $scheduleData['stops'] : [];
        $classes = is_array($scheduleData['classes'] ?? null) ? $scheduleData['classes'] : [];

        if ($fromCode === '') {
            $fromCode = strtoupper((string)($scheduleData['source_station_code'] ?? ''));
        }
        if ($toCode === '') {
            $toCode = strtoupper((string)($scheduleData['destination_station_code'] ?? ''));
        }
    } else {
        $infoError = $schedRes['error'];
    }

    if (!$classes) {
        $classes = ['1A', '2A', '3A', 'SL', 'CC', '2S'];
    }
    if ($selectedClass === '' || !in_array($selectedClass, $classes, true)) {
        $selectedClass = in_array('3A', $classes, true) ? '3A' : (string)$classes[0];
    }

    if ($scheduleData && $fromCode !== '' && $toCode !== '') {
        $availRes = railcore_get_seat_availability($trainNo, $fromCode, $toCode, $date, $selectedClass, $selectedQuota);
        if ($availRes['ok']) {
            $seatResult = $availRes;
        } else {
            $seatError = $availRes['error'];
        }
    }

    if ($checkLive) {
        $liveRes = railcore_get_live_status($trainNo, $date);
        if ($liveRes['ok'] && is_array($liveRes['data'])) {
            $liveData = $liveRes['data'];
        } else {
            $liveError = $liveRes['error'];
        }
    }
}

$classNames = [
    '1A' => 'AC First Class',
    '2A' => 'AC 2 Tier',
    '3A' => 'AC 3 Tier',
    '3E' => 'AC 3 Economy',
    'SL' => 'Sleeper Class',
    'CC' => 'AC Chair Car',
    'EC' => 'Executive Chair Car',
    '2S' => 'Second Sitting',
    'GS' => 'General Unreserved',
];

$quotas = [
    'GN' => 'General (GN)',
    'TQ' => 'Tatkal (TQ)',
    'LD' => 'Ladies (LD)',
    'SS' => 'Senior Citizen (SS)',
];

// Extract summary for selected class when using route_summary or direct availability
$selectedFare = null;
$selectedAvailText = '';
$selectedAvailStatus = '';
$summaryByClass = [];

if ($seatResult && is_array($seatResult['data'])) {
    if ($seatResult['source'] === 'route_summary') {
        foreach (($seatResult['data']['availability_summary'] ?? []) as $item) {
            $code = strtoupper((string)($item['class_code'] ?? ''));
            if ($code !== '') {
                $summaryByClass[$code] = $item;
            }
        }
        if (isset($summaryByClass[$selectedClass])) {
            $selectedFare = $summaryByClass[$selectedClass]['fare'] ?? null;
            $selectedAvailText = (string)($summaryByClass[$selectedClass]['text'] ?? '');
            $selectedAvailStatus = (string)($summaryByClass[$selectedClass]['status'] ?? '');
        }
    } else {
        $selectedFare = $seatResult['data']['fare']['total'] ?? $seatResult['data']['fare'] ?? null;
        $selectedAvailText = (string)($seatResult['data']['availability_text'] ?? $seatResult['data']['status_text'] ?? '');
        $selectedAvailStatus = (string)($seatResult['data']['status'] ?? '');
    }
}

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
$isEstimatedFare = ($selectedFare === null || (float)$selectedFare <= 0);
$unitFare = $isEstimatedFare ? (float)($fallbackFares[$selectedClass] ?? 500) : (float)$selectedFare;
?>

<section class="page-banner">
    <div class="container">
        <span class="hero-tag">
            <i class="bi bi-train-front-fill"></i>
            TRAIN DETAILS &amp; AVAILABILITY
        </span>
        <h1>
            <?= $scheduleData ? htmlspecialchars((string)($scheduleData['train_name'] ?? 'Train Details')) : 'Train Coach Classes &amp; Schedule' ?>
        </h1>
        <p>
            <?php if ($scheduleData): ?>
                Train No. <strong><?= htmlspecialchars((string)($scheduleData['train_number'] ?? $trainNo)) ?></strong> |
                <strong><?= htmlspecialchars($fromCode) ?></strong> → <strong><?= htmlspecialchars($toCode) ?></strong> |
                Journey Date: <strong><?= htmlspecialchars($date) ?></strong>
            <?php else: ?>
                Inspect coach classes, live seat availability, fares, and full route stops.
            <?php endif; ?>
        </p>
    </div>
</section>

<div class="container py-5">
    <?php if ($trainNo === ''): ?>
        <div class="result-card text-center py-5">
            <h4 class="fw-bold mb-2">No Train Selected</h4>
            <p class="text-secondary mb-3">Search for a train route first to inspect classes, availability, and route stops.</p>
            <a href="search.php" class="btn btn-dark rounded-pill px-4">Go to Train Search</a>
        </div>
    <?php elseif ($infoError !== ''): ?>
        <div class="alert alert-danger rounded-4 p-4">
            <i class="bi bi-exclamation-octagon me-2"></i>
            <?= htmlspecialchars($infoError) ?>
            <div class="mt-3">
                <a href="search.php" class="btn btn-outline-danger btn-sm rounded-pill px-3">Back to Train Search</a>
            </div>
        </div>
    <?php elseif ($scheduleData): ?>

        <div class="row g-4">
            <!-- CLASS & QUOTA AVAILABILITY -->
            <div class="col-lg-7">
                <div class="result-card mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h5 class="fw-bold mb-0">Coach Classes &amp; Quota</h5>
                        <form method="GET" action="details.php" class="d-flex gap-2 align-items-center">
                            <input type="hidden" name="train_no" value="<?= htmlspecialchars($trainNo) ?>">
                            <input type="hidden" name="from" value="<?= htmlspecialchars($fromCode) ?>">
                            <input type="hidden" name="to" value="<?= htmlspecialchars($toCode) ?>">
                            <input type="hidden" name="date" value="<?= htmlspecialchars($date) ?>">
                            <input type="hidden" name="class" value="<?= htmlspecialchars($selectedClass) ?>">
                            <select name="quota" class="form-select form-select-sm" onchange="this.form.submit()">
                                <?php foreach ($quotas as $qCode => $qLabel): ?>
                                    <option value="<?= $qCode ?>" <?= $selectedQuota === $qCode ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($qLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>

                    <div class="row g-3">
                        <?php foreach ($classes as $clsCode):
                            $clsCodeStr = strtoupper((string)$clsCode);
                            $clsTitle = $classNames[$clsCodeStr] ?? ('Class ' . $clsCodeStr);
                            $isSelected = ($clsCodeStr === $selectedClass);
                            $clsSummary = $summaryByClass[$clsCodeStr] ?? null;
                            $clsUrl = 'details.php?' . http_build_query([
                                'train_no' => $trainNo,
                                'from' => $fromCode,
                                'to' => $toCode,
                                'date' => $date,
                                'class' => $clsCodeStr,
                                'quota' => $selectedQuota,
                            ]);
                        ?>
                            <div class="col-sm-4 col-6">
                                <a href="<?= htmlspecialchars($clsUrl) ?>"
                                   class="class-option d-block text-decoration-none text-dark <?= $isSelected ? 'selected' : '' ?>">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="route-badge"><?= htmlspecialchars($clsCodeStr) ?></span>
                                        <?php if ($clsSummary && isset($clsSummary['fare'])): ?>
                                            <strong class="small">₹<?= number_format((float)$clsSummary['fare']) ?></strong>
                                        <?php elseif ($isSelected): ?>
                                            <i class="bi bi-check-circle-fill text-success"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="fw-semibold small mt-2"><?= htmlspecialchars($clsTitle) ?></div>
                                    <?php if ($clsSummary && !empty($clsSummary['text'])): ?>
                                        <div class="text-muted mt-1" style="font-size: 11px;">
                                            <?= htmlspecialchars((string)$clsSummary['text']) ?>
                                        </div>
                                    <?php endif; ?>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <hr class="my-4">

                    <h6 class="fw-bold mb-2">
                        Availability for <?= htmlspecialchars($selectedClass) ?> (<?= htmlspecialchars($selectedQuota) ?>)
                    </h6>

                    <?php if ($seatError !== ''): ?>
                        <div class="alert alert-warning rounded-3 small mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            <?= htmlspecialchars($seatError) ?>
                        </div>
                    <?php elseif ($selectedAvailText !== '' || $selectedAvailStatus !== ''): ?>
                        <div class="p-3 border rounded-3 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="small text-secondary"><?= htmlspecialchars($date) ?> • <?= htmlspecialchars($fromCode) ?> → <?= htmlspecialchars($toCode) ?></div>
                                <strong><?= htmlspecialchars($selectedAvailText ?: $selectedAvailStatus) ?></strong>
                            </div>
                            <span class="badge bg-light border text-dark rounded-pill px-3 py-2">
                                <?= htmlspecialchars($selectedAvailStatus ?: 'STATUS') ?>
                            </span>
                        </div>
                    <?php else: ?>
                        <p class="text-secondary small mb-0">Select a coach class above or search with specific boarding/destination stations to view availability.</p>
                    <?php endif; ?>
                </div>

                <!-- LIVE RUNNING STATUS -->
                <div class="result-card mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h5 class="fw-bold mb-1">Live Running Status</h5>
                            <small class="text-secondary">Track real-time train position and delays for <?= htmlspecialchars($date) ?></small>
                        </div>
                        <a href="details.php?<?= htmlspecialchars(http_build_query([
                            'train_no' => $trainNo,
                            'from' => $fromCode,
                            'to' => $toCode,
                            'date' => $date,
                            'class' => $selectedClass,
                            'quota' => $selectedQuota,
                            'live' => '1',
                        ])) ?>" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                            <i class="bi bi-broadcast me-1"></i> Check Live Status
                        </a>
                    </div>

                    <?php if ($checkLive): ?>
                        <div class="mt-3">
                            <?php if ($liveError !== ''): ?>
                                <div class="alert alert-warning rounded-3 small mb-0">
                                    <?= htmlspecialchars($liveError) ?>
                                </div>
                            <?php elseif ($liveData): ?>
                                <div class="p-3 bg-light rounded-3 small">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <strong class="text-dark">
                                            <?= htmlspecialchars((string)($liveData['status_text'] ?? $liveData['status'] ?? 'Live status retrieved')) ?>
                                        </strong>
                                        <?php if (isset($liveData['progress_percent'])): ?>
                                            <span class="badge bg-dark rounded-pill"><?= (int)$liveData['progress_percent'] ?>% complete</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-secondary">
                                        <?php if (!empty($liveData['current_station_name'])): ?>
                                            Current: <strong><?= htmlspecialchars((string)$liveData['current_station_name']) ?></strong> (<?= htmlspecialchars((string)($liveData['current_station_code'] ?? '')) ?>)
                                        <?php endif; ?>
                                        <?php if (!empty($liveData['next_stop']['station_name'])): ?>
                                            • Next stop: <strong><?= htmlspecialchars((string)$liveData['next_stop']['station_name']) ?></strong>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($liveData['cancellation']['message'])): ?>
                                        <div class="text-muted mt-1"><?= htmlspecialchars((string)$liveData['cancellation']['message']) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- FARE & TRAIN SUMMARY + RAZORPAY CHECKOUT -->
            <div class="col-lg-5">
                <div class="result-card mb-4">
                    <h5 class="fw-bold mb-3">Fare &amp; Train Booking</h5>
                    <ul class="list-unstyled small text-secondary mb-3">
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span>Train</span>
                            <strong class="text-dark">
                                <?= htmlspecialchars((string)($scheduleData['train_number'] ?? $trainNo)) ?> •
                                <?= htmlspecialchars((string)($scheduleData['train_name'] ?? '')) ?>
                            </strong>
                        </li>
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span>Segment</span>
                            <strong class="text-dark"><?= htmlspecialchars($fromCode) ?> → <?= htmlspecialchars($toCode) ?></strong>
                        </li>
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span>Duration / Distance</span>
                            <strong class="text-dark">
                                <?= htmlspecialchars(railcore_format_duration((int)($scheduleData['total_duration_minutes'] ?? 0)) ?: '-') ?>
                                <?php if (isset($scheduleData['distance_km'])): ?>
                                    • <?= (int)$scheduleData['distance_km'] ?> km
                                <?php endif; ?>
                            </strong>
                        </li>
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span>Class &amp; Quota</span>
                            <strong class="text-dark"><?= htmlspecialchars($selectedClass) ?> (<?= htmlspecialchars($selectedQuota) ?>)</strong>
                        </li>
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span><?= $isEstimatedFare ? 'Estimated Fare / Passenger' : 'Ticket Fare / Passenger' ?></span>
                            <strong class="text-dark">₹<?= number_format($unitFare, 2) ?></strong>
                        </li>
                        <li class="d-flex justify-content-between py-2">
                            <span>Total Payable</span>
                            <strong class="text-dark fs-5" id="train-total-fare">₹<?= number_format($unitFare, 2) ?></strong>
                        </li>
                    </ul>

                    <form id="train-checkout-form" class="booking-form mt-3" onsubmit="return startTrainPayment(event)">
                        <div class="mb-2">
                            <label for="pax-name">PASSENGER NAME</label>
                            <input type="text" id="pax-name" class="form-control"
                                value="<?= htmlspecialchars((string)($_SESSION['user_name'] ?? '')) ?>"
                                placeholder="Full name as on ID" required>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-7">
                                <label for="pax-email">EMAIL</label>
                                <input type="email" id="pax-email" class="form-control"
                                    value="<?= htmlspecialchars((string)($_SESSION['user_email'] ?? '')) ?>"
                                    placeholder="you@example.com" required>
                            </div>
                            <div class="col-5">
                                <label for="pax-count">PASSENGERS</label>
                                <select id="pax-count" class="form-control" onchange="updateTrainTotalFare()">
                                    <?php for ($p = 1; $p <= 6; $p++): ?>
                                        <option value="<?= $p ?>"><?= $p ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="pax-phone">MOBILE NUMBER</label>
                            <input type="tel" id="pax-phone" class="form-control"
                                placeholder="10-digit mobile number" pattern="[0-9]{10}" maxlength="10" required>
                        </div>

                        <div id="train-pay-alert" class="alert d-none rounded-3 small mb-3"></div>

                        <button type="submit" id="train-pay-btn" class="search-btn w-100">
                            <i class="bi bi-shield-lock"></i>
                            <span id="train-pay-btn-text">Pay ₹<?= number_format($unitFare, 2) ?> with Razorpay</span>
                        </button>
                    </form>

                    <a href="search.php?source=<?= urlencode($fromCode) ?>&destination=<?= urlencode($toCode) ?>&date=<?= urlencode($date) ?>"
                       class="btn btn-outline-secondary w-100 rounded-3 mt-2">
                        <i class="bi bi-arrow-left me-1"></i> Back to Train Results
                    </a>
                </div>
            </div>
        </div>

        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <script>
            const trainUnitFare = <?= json_encode($unitFare) ?>;
            const trainBookingMeta = {
                train_no: <?= json_encode((string)($scheduleData['train_number'] ?? $trainNo)) ?>,
                train_name: <?= json_encode((string)($scheduleData['train_name'] ?? 'Train')) ?>,
                from: <?= json_encode($fromCode) ?>,
                to: <?= json_encode($toCode) ?>,
                date: <?= json_encode($date) ?>,
                class: <?= json_encode($selectedClass) ?>,
                quota: <?= json_encode($selectedQuota) ?>
            };

            function updateTrainTotalFare() {
                const count = parseInt(document.getElementById("pax-count").value || "1", 10);
                const total = (trainUnitFare * count).toFixed(2);
                document.getElementById("train-total-fare").textContent = "₹" + total;
                document.getElementById("train-pay-btn-text").textContent = "Pay ₹" + total + " with Razorpay";
            }

            function showPayAlert(type, msg) {
                const el = document.getElementById("train-pay-alert");
                el.className = "alert alert-" + type + " rounded-3 small mb-3";
                el.textContent = msg;
            }

            async function startTrainPayment(e) {
                e.preventDefault();
                const btn = document.getElementById("train-pay-btn");
                const btnText = document.getElementById("train-pay-btn-text");
                const originalText = btnText.textContent;

                btn.disabled = true;
                btnText.textContent = "Creating Order...";
                document.getElementById("train-pay-alert").className = "alert d-none";

                const payload = Object.assign({}, trainBookingMeta, {
                    passengers: parseInt(document.getElementById("pax-count").value || "1", 10),
                    passenger_name: document.getElementById("pax-name").value.trim(),
                    passenger_email: document.getElementById("pax-email").value.trim(),
                    passenger_phone: document.getElementById("pax-phone").value.trim()
                });

                try {
                    const orderResp = await fetch("create_order.php", {
                        method: "POST",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify(payload)
                    });
                    const orderData = await orderResp.json();

                    if (!orderResp.ok || !orderData.ok) {
                        showPayAlert("danger", orderData.error || "Unable to start payment.");
                        btn.disabled = false;
                        btnText.textContent = originalText;
                        return false;
                    }

                    const options = {
                        key: orderData.key_id,
                        amount: orderData.amount,
                        currency: orderData.currency,
                        name: orderData.name,
                        description: orderData.description,
                        order_id: orderData.order_id,
                        prefill: orderData.prefill,
                        theme: { color: "#101d38" },
                        modal: {
                            ondismiss: function () {
                                btn.disabled = false;
                                btnText.textContent = originalText;
                            }
                        },
                        handler: async function (response) {
                            btnText.textContent = "Verifying Payment...";
                            try {
                                const verifyResp = await fetch("verify_payment.php", {
                                    method: "POST",
                                    headers: { "Content-Type": "application/json" },
                                    body: JSON.stringify({
                                        razorpay_order_id: response.razorpay_order_id,
                                        razorpay_payment_id: response.razorpay_payment_id,
                                        razorpay_signature: response.razorpay_signature
                                    })
                                });
                                const verifyData = await verifyResp.json();
                                if (!verifyResp.ok || !verifyData.ok) {
                                    showPayAlert("danger", verifyData.error || "Payment verification failed.");
                                    btn.disabled = false;
                                    btnText.textContent = originalText;
                                    return;
                                }
                                window.location.href = verifyData.redirect;
                            } catch (_) {
                                showPayAlert("danger", "Network error while verifying payment.");
                                btn.disabled = false;
                                btnText.textContent = originalText;
                            }
                        }
                    };

                    const rzp = new Razorpay(options);
                    rzp.on("payment.failed", function (resp) {
                        showPayAlert("danger", resp.error?.description || "Payment failed. Please try again.");
                        btn.disabled = false;
                        btnText.textContent = originalText;
                    });
                    rzp.open();
                } catch (_) {
                    showPayAlert("danger", "Network error while initializing Razorpay checkout.");
                    btn.disabled = false;
                    btnText.textContent = originalText;
                }

                return false;
            }
        </script>

        <!-- FULL ROUTE SCHEDULE -->
        <?php if ($stops): ?>
            <div class="result-card mt-2">
                <h5 class="fw-bold mb-3">Route &amp; Station Stoppages (<?= count($stops) ?> Stops)</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Station</th>
                                <th>Arrival</th>
                                <th>Departure</th>
                                <th>Halt</th>
                                <th>Distance</th>
                                <th>Day</th>
                                <th>Platform</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stops as $stop): ?>
                                <tr>
                                    <td><?= (int)($stop['sequence'] ?? 0) ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars((string)($stop['station_name'] ?? '')) ?></strong>
                                        <span class="text-muted">(<?= htmlspecialchars((string)($stop['station_code'] ?? '')) ?>)</span>
                                    </td>
                                    <td><?= htmlspecialchars((string)($stop['arrival_time'] ?? 'Origin')) ?></td>
                                    <td><?= htmlspecialchars((string)($stop['departure_time'] ?? 'Destination')) ?></td>
                                    <td><?= isset($stop['halt_minutes']) && (int)$stop['halt_minutes'] > 0 ? (int)$stop['halt_minutes'] . ' min' : '-' ?></td>
                                    <td><?= isset($stop['distance_km']) ? (int)$stop['distance_km'] . ' km' : '-' ?></td>
                                    <td>Day <?= htmlspecialchars((string)($stop['day'] ?? '1')) ?></td>
                                    <td><?= htmlspecialchars((string)($stop['platform_number'] ?? '-')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="result-card text-center py-5">
            <h4 class="fw-bold mb-2">Train Not Found</h4>
            <p class="text-secondary mb-3">No schedule details were found for Train No. <?= htmlspecialchars($trainNo) ?>.</p>
            <a href="search.php" class="btn btn-dark rounded-pill px-4">Back to Train Search</a>
        </div>
    <?php endif; ?>
</div>

<?php include "../includes/footer.php"; ?>
