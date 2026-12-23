<?php
include "includes/header.php";

$today = date('Y-m-d');
?>

<section class="page-banner">
    <div class="container">
        <span class="hero-tag">
            <i class="bi bi-grid-1x2-fill"></i>
            OUR SERVICES
        </span>
        <h1>Complete Rail Travel Services</h1>
        <p>
            From live Indian Railways train search and stoppage timetables to real-time running status and secure Razorpay e-ticket checkout — explore everything YATRA offers.
        </p>
    </div>
</section>

<!-- QUICK RAIL UTILITIES -->
<section class="section-pad section-white">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="result-card h-100">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="route-badge">Live Lookup</span>
                    </div>
                    <h4 class="fw-bold mb-2">Check Train Schedule &amp; Live Status</h4>
                    <p class="text-secondary small mb-3">
                        Enter any 5-digit Indian Railways train number (such as <strong>12343</strong> or <strong>22301</strong>) to inspect full route stops, classes, and live position.
                    </p>
                    <form action="<?= YATRA_BASE ?>/train/details.php" method="GET" class="booking-form">
                        <input type="hidden" name="live" value="1">
                        <div class="row g-2 align-items-end">
                            <div class="col-sm-5">
                                <label for="svc-train-no">TRAIN NUMBER</label>
                                <input type="text" id="svc-train-no" name="train_no"
                                    placeholder="e.g. 12343" pattern="[0-9]{4,5}" maxlength="5"
                                    class="form-control" required>
                            </div>
                            <div class="col-sm-4">
                                <label for="svc-train-date">DATE</label>
                                <input type="date" id="svc-train-date" name="date"
                                    value="<?= $today ?>" class="form-control" required>
                            </div>
                            <div class="col-sm-3">
                                <button type="submit" class="search-btn w-100">
                                    Check <i class="bi bi-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="result-card h-100">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="route-badge">Route Finder</span>
                    </div>
                    <h4 class="fw-bold mb-2">Find Trains Between Stations</h4>
                    <p class="text-secondary small mb-3">
                        Search live train connections by station code or city name (such as <strong>HWH</strong> → <strong>NJP</strong> or <strong>NDLS</strong>).
                    </p>
                    <form action="<?= YATRA_BASE ?>/train/search.php" method="GET" class="booking-form">
                        <input type="hidden" name="date" value="<?= $today ?>">
                        <div class="row g-2 align-items-end">
                            <div class="col-sm-4">
                                <label for="svc-from">FROM</label>
                                <input type="text" id="svc-from" name="source" list="svc-stations"
                                    placeholder="e.g. HWH" class="form-control" required>
                            </div>
                            <div class="col-sm-4">
                                <label for="svc-to">TO</label>
                                <input type="text" id="svc-to" name="destination" list="svc-stations"
                                    placeholder="e.g. NJP" class="form-control" required>
                            </div>
                            <div class="col-sm-4">
                                <button type="submit" class="search-btn w-100">
                                    Find Trains <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                        <datalist id="svc-stations">
                            <option value="Howrah Junction (HWH)">
                            <option value="New Jalpaiguri (NJP)">
                            <option value="Sealdah (SDAH)">
                            <option value="New Delhi (NDLS)">
                            <option value="Patna Jn (PNBE)">
                        </datalist>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CORE SERVICES GRID -->
<section class="section-pad">
    <div class="container">
        <div class="section-heading text-center">
            <span>WHAT WE OFFER</span>
            <h2>Designed for Every Step of Your Journey</h2>
            <p>Explore the full suite of rail discovery, verification, and ticket booking services built into YATRA.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="service-card">
                    <div>
                        <div class="service-header">
                            <div class="service-icon"><i class="bi bi-train-front-fill"></i></div>
                            <span class="service-tag">Rail Search</span>
                        </div>
                        <h4>Trains Between Stations</h4>
                        <p>Query live Indian Railways routes across Express, Superfast, Rajdhani, and Vande Bharat trains with running-day badges.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/train/search.php" class="service-link">
                        Search Trains <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="service-card">
                    <div>
                        <div class="service-header">
                            <div class="service-icon"><i class="bi bi-signpost-2-fill"></i></div>
                            <span class="service-tag">Timetables</span>
                        </div>
                        <h4>Stoppage &amp; Platform Schedules</h4>
                        <p>Inspect every intermediate halt, arrival/departure time, halt duration, cumulative distance, and platform number.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/train/details.php?train_no=12343" class="service-link">
                        View Sample Schedule <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="service-card">
                    <div>
                        <div class="service-header">
                            <div class="service-icon"><i class="bi bi-broadcast"></i></div>
                            <span class="service-tag">Real-Time</span>
                        </div>
                        <h4>Live Train Running Status</h4>
                        <p>Track active train runs with current station location, approaching stops, delay metrics, and journey completion percentage.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/train/details.php?train_no=12343&live=1" class="service-link">
                        Track Live Run <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="service-card">
                    <div>
                        <div class="service-header">
                            <div class="service-icon"><i class="bi bi-layers-fill"></i></div>
                            <span class="service-tag">Classes &amp; Quotas</span>
                        </div>
                        <h4>Coach &amp; Fare Comparison</h4>
                        <p>Compare 1A, 2A, 3A, 3E, SL, CC, and EC classes across General, Tatkal, Ladies, and Senior Citizen quotas.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/train/search.php?source=HWH&destination=NJP&date=<?= $today ?>" class="service-link">
                        Compare Fares <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="service-card">
                    <div>
                        <div class="service-header">
                            <div class="service-icon"><i class="bi bi-shield-lock-fill"></i></div>
                            <span class="service-tag">Payments</span>
                        </div>
                        <h4>Razorpay Secure Checkout</h4>
                        <p>Complete ticket bookings through Razorpay supporting UPI, cards, and netbanking with cryptographic signature verification.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/train/search.php" class="service-link">
                        Book &amp; Pay <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="service-card">
                    <div>
                        <div class="service-header">
                            <div class="service-icon"><i class="bi bi-printer-fill"></i></div>
                            <span class="service-tag">E-Tickets</span>
                        </div>
                        <h4>Printable Digital E-Tickets</h4>
                        <p>Generate instant YTR booking references, access confirmed tickets in your dashboard, and print clean itineraries anytime.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/user/dashboard.php" class="service-link">
                        My Account <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- COACH CLASSES OVERVIEW -->
<section class="section-pad section-white">
    <div class="container">
        <div class="section-heading text-center">
            <span>TRAVEL CLASSES</span>
            <h2>Supported Indian Railways Classes</h2>
            <p>Choose the right level of comfort for overnight and day journeys.</p>
        </div>

        <div class="row g-3">
            <?php
            $travelClasses = [
                ["1A", "AC First Class", "Private lockable cabins and coupes with premium bedding and meals on select trains."],
                ["2A", "AC 2 Tier", "Spacious air-conditioned two-tier berths with privacy curtains and reading lamps."],
                ["3A", "AC 3 Tier", "Budget-friendly air-conditioned sleeper coaches ideal for long overnight routes."],
                ["CC / EC", "Chair Car & Executive", "Ergonomic reclining seating for fast daytime intercity and Vande Bharat routes."],
                ["SL", "Sleeper Class", "Economical open-window sleeper coaches connecting every major rail junction."],
                ["TQ / LD", "Special Quotas", "Switch effortlessly between General (GN), Tatkal (TQ), Ladies (LD), and Senior Citizen (SS)."],
            ];

            foreach ($travelClasses as $tc):
            ?>
                <div class="col-lg-4 col-md-6">
                    <div class="step-card">
                        <span class="step-number"><?= htmlspecialchars($tc[0]) ?></span>
                        <h5><?= htmlspecialchars($tc[1]) ?></h5>
                        <p><?= htmlspecialchars($tc[2]) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="section-pad">
    <div class="container">
        <div class="cta-banner">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <h2>Ready to Plan Your Train Journey?</h2>
                    <p>Search live trains, compare coach classes, and confirm your e-ticket in minutes.</p>
                </div>
                <div class="col-lg-5 d-flex flex-wrap gap-3 justify-content-lg-end">
                    <a href="<?= YATRA_BASE ?>/train/search.php" class="btn btn-cta-amber">
                        <i class="bi bi-train-front me-1"></i> Search Trains
                    </a>
                    <a href="<?= YATRA_BASE ?>/login.php" class="btn btn-cta-outline">
                        Sign In / Register
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include "includes/footer.php"; ?>
