<?php
include "includes/header.php";

$today = date('Y-m-d');
?>

<section class="hero-section">
    <div class="container">

        <div class="hero-content">
            <span class="hero-tag">
                <i class="bi bi-compass"></i>
                TRAVEL SMART. TRAVEL BETTER.
            </span>

            <h1>
                Your Journey,<br>
                <span>Our Priority.</span>
            </h1>

            <p>
                Book your Indian Railways tickets with live schedules,
                coach class availability, transparent fares, and instant Razorpay checkout.
            </p>

            <div class="hero-badges">
                <span><i class="bi bi-check-circle-fill"></i> Live RailCore Schedules</span>
                <span><i class="bi bi-shield-check"></i> Razorpay Secure Checkout</span>
                <span><i class="bi bi-ticket-perforated-fill"></i> Instant E-Tickets</span>
            </div>
        </div>

        <div class="booking-card">

            <div class="booking-tabs">
                <span class="tab-btn active">
                    <i class="bi bi-train-front-fill"></i>
                    <span>Train Booking</span>
                </span>
            </div>

            <!-- TRAIN SEARCH -->
            <form action="train/search.php" method="GET" id="train" class="booking-form">
                <div class="booking-grid">

                    <div>
                        <label for="train-source">FROM STATION</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-geo-alt"></i>
                            <input type="text" id="train-source" name="source" list="train-stations"
                                placeholder="e.g. Howrah or HWH"
                                oninput="suggestTrainStations(this.value, 'train-stations')"
                                class="form-control" required>
                        </div>
                    </div>

                    <div class="booking-grid-swap">
                        <button type="button" class="swap-btn" title="Swap stations" aria-label="Swap source and destination stations"
                            onclick="swapLocations('train-source', 'train-destination')">
                            <i class="bi bi-arrow-left-right"></i>
                        </button>
                    </div>

                    <div>
                        <label for="train-destination">TO STATION</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-pin-map"></i>
                            <input type="text" id="train-destination" name="destination" list="train-stations"
                                placeholder="e.g. New Jalpaiguri or NJP"
                                oninput="suggestTrainStations(this.value, 'train-stations')"
                                class="form-control" required>
                        </div>
                    </div>

                    <div class="booking-grid-date">
                        <label for="train-date">JOURNEY DATE</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-calendar-event"></i>
                            <input type="date" id="train-date" name="date"
                                value="<?= $today ?>" min="<?= $today ?>"
                                class="form-control" required>
                        </div>
                    </div>

                    <div class="booking-grid-submit">
                        <button type="submit" class="search-btn w-100">
                            Search Trains <i class="bi bi-arrow-right"></i>
                        </button>
                    </div>

                </div>

                <div class="quick-route-row">
                    <span>Popular:</span>
                    <button type="button" class="quick-chip"
                        onclick="fillRoute('train-source', 'train-destination', 'Howrah Junction (HWH)', 'New Jalpaiguri (NJP)')">
                        Howrah → New Jalpaiguri
                    </button>
                    <button type="button" class="quick-chip"
                        onclick="fillRoute('train-source', 'train-destination', 'Sealdah (SDAH)', 'New Jalpaiguri (NJP)')">
                        Sealdah → New Jalpaiguri
                    </button>
                    <button type="button" class="quick-chip"
                        onclick="fillRoute('train-source', 'train-destination', 'Howrah Junction (HWH)', 'New Delhi (NDLS)')">
                        Howrah → New Delhi
                    </button>
                </div>

                <datalist id="train-stations">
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
    </div>
</section>

<!-- TRUST STATS STRIP -->
<section class="stats-strip">
    <div class="container">
        <div class="row g-3">
            <div class="col-lg-3 col-sm-6">
                <div class="stat-item">
                    <div class="stat-icon"><i class="bi bi-signpost-split"></i></div>
                    <div>
                        <h4>500+</h4>
                        <p>Active Train Corridors</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="stat-item">
                    <div class="stat-icon"><i class="bi bi-patch-check"></i></div>
                    <div>
                        <h4>Live</h4>
                        <p>RailCore Schedule Data</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="stat-item">
                    <div class="stat-icon"><i class="bi bi-lightning-charge"></i></div>
                    <div>
                        <h4>Instant</h4>
                        <p>Razorpay E-Ticket Checkout</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="stat-item">
                    <div class="stat-icon"><i class="bi bi-headset"></i></div>
                    <div>
                        <h4>24 / 7</h4>
                        <p>Dedicated Travel Support</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- WHY CHOOSE YATRA -->
<section class="section-pad">
    <div class="container">

        <div class="section-heading text-center">
            <span>WHY CHOOSE YATRA</span>
            <h2>Rail Travel Made Simple</h2>
            <p>Everything you need to search trains, compare coach classes, and book your journey with confidence.</p>
        </div>

        <div class="row g-4">

            <div class="col-md-4">
                <div class="feature-card d-flex flex-column justify-content-between">
                    <div>
                        <div class="feature-icon-box">
                            <i class="bi bi-train-front"></i>
                        </div>
                        <h4>Train Reservations</h4>
                        <p>Discover express, superfast, and Vande Bharat train routes, departure timings, durations, and coach classes effortlessly.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/train/search.php" class="text-decoration-none fw-semibold mt-3 d-inline-flex align-items-center gap-1" style="color: var(--yatra-amber-dark);">
                        Book Train Tickets <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card d-flex flex-column justify-content-between">
                    <div>
                        <div class="feature-icon-box">
                            <i class="bi bi-broadcast"></i>
                        </div>
                        <h4>Live Running Status</h4>
                        <p>Track current station position, approaching stops, and real-time running progress for your train journey.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/train/search.php" class="text-decoration-none fw-semibold mt-3 d-inline-flex align-items-center gap-1" style="color: var(--yatra-amber-dark);">
                        Check Live Status <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card d-flex flex-column justify-content-between">
                    <div>
                        <div class="feature-icon-box">
                            <i class="bi bi-ticket-perforated"></i>
                        </div>
                        <h4>Easy Ticket Management</h4>
                        <p>Review schedules, choose your preferred coach class and quota, and keep all your e-tickets organized in one place.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/about.php" class="text-decoration-none fw-semibold mt-3 d-inline-flex align-items-center gap-1" style="color: var(--yatra-navy);">
                        Learn How It Works <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- OUR SERVICES -->
<section id="services" class="section-pad">
    <div class="container">
        <div class="section-heading text-center">
            <span>OUR SERVICES</span>
            <h2>Complete Rail &amp; Booking Services</h2>
            <p>From station discovery to live train tracking and instant digital checkout, YATRA covers every step of your trip.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="service-card">
                    <div>
                        <div class="service-header">
                            <div class="service-icon"><i class="bi bi-train-front-fill"></i></div>
                            <span class="service-tag">Rail Network</span>
                        </div>
                        <h4>Live Train Search &amp; Classes</h4>
                        <p>Search Indian Railways connections between stations, inspect 1A, 2A, 3A, SL, and CC availability, and compare fares.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/train/search.php" class="service-link">
                        Search Train Routes <i class="bi bi-arrow-right"></i>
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
                        <h4>Route &amp; Stoppage Schedules</h4>
                        <p>Inspect complete station-by-station timetables, arrival and departure times, halt minutes, distances, and platforms.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/train/search.php" class="service-link">
                        View Schedules <i class="bi bi-arrow-right"></i>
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
                        <p>Track current station position, upcoming halts, completion progress, and schedule updates for active train runs.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/train/search.php" class="service-link">
                        Check Train Status <i class="bi bi-arrow-right"></i>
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
                        <h4>Instant Razorpay Checkout</h4>
                        <p>Pay securely for train reservations via UPI, cards, or netbanking with cryptographic signature verification.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/train/search.php" class="service-link">
                        Book &amp; Pay Online <i class="bi bi-arrow-right"></i>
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
                        <p>Receive an instant YTR booking reference and a clean printable e-ticket summary immediately after payment confirmation.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/user/dashboard.php" class="service-link">
                        View Account <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="service-card">
                    <div>
                        <div class="service-header">
                            <div class="service-icon"><i class="bi bi-headset"></i></div>
                            <span class="service-tag">24/7 Care</span>
                        </div>
                        <h4>Dedicated Traveler Support</h4>
                        <p>Round-the-clock assistance for route queries, schedule guidance, and booking help whenever you are on the move.</p>
                    </div>
                    <a href="<?= YATRA_BASE ?>/about.php" class="service-link">
                        About Our Support <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<section class="section-pad section-white">
    <div class="container">
        <div class="section-heading text-center">
            <span>SIMPLE WORKFLOW</span>
            <h2>Book Your Train Ticket in 3 Easy Steps</h2>
            <p>Designed to take you from station search to confirmed e-ticket without unnecessary clutter.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="step-card">
                    <span class="step-number">STEP 01</span>
                    <h5>Search Your Route</h5>
                    <p>Enter your source and destination stations, pick your travel date, and view all matching trains.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="step-card">
                    <span class="step-number">STEP 02</span>
                    <h5>Compare &amp; Select</h5>
                    <p>View departure times, full route stops, coach class availability, and clear fares side by side.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="step-card">
                    <span class="step-number">STEP 03</span>
                    <h5>Pay &amp; Travel</h5>
                    <p>Complete checkout securely with Razorpay, download or print your e-ticket, and enjoy a smooth journey.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- POPULAR ROUTES -->
<section class="section-pad">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4">
            <div class="section-heading mb-0">
                <span>POPULAR JOURNEYS</span>
                <h2>Explore Popular Train Routes</h2>
                <p class="mb-0">Click any popular rail corridor below to search available trains for today.</p>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="<?= YATRA_BASE ?>/train/search.php" class="btn btn-outline-dark rounded-pill px-4 fw-semibold">
                    Browse All Trains <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>

        <div class="row g-3 mt-2">
            <?php
            $routes = [
                ["Howrah", "New Jalpaiguri", "Vande Bharat & Mail", "HWH", "NJP"],
                ["Sealdah", "New Jalpaiguri", "Darjeeling & Padatik Exp", "SDAH", "NJP"],
                ["Howrah", "New Delhi", "Rajdhani & Duronto", "HWH", "NDLS"],
                ["Howrah", "Patna", "Superfast & Express", "HWH", "PNBE"]
            ];

            foreach ($routes as $route):
                $routeUrl = "train/search.php"
                    . "?source=" . urlencode($route[3])
                    . "&destination=" . urlencode($route[4])
                    . "&date=" . urlencode($today);
            ?>
                <div class="col-lg-3 col-sm-6">
                    <a href="<?= $routeUrl ?>" class="route-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="route-badge">Train • <?= htmlspecialchars($route[3]) ?> → <?= htmlspecialchars($route[4]) ?></span>
                            <i class="bi bi-arrow-up-right text-secondary"></i>
                        </div>
                        <h5><?= htmlspecialchars($route[0]) ?></h5>
                        <div class="route-arrow"><i class="bi bi-arrow-down"></i></div>
                        <h5><?= htmlspecialchars($route[1]) ?></h5>
                        <small class="d-block mt-2"><?= htmlspecialchars($route[2]) ?></small>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- TRAVEL COMFORT & AMENITIES -->
<section class="section-pad section-white">
    <div class="container">
        <div class="section-heading text-center">
            <span>TRAVEL STANDARDS</span>
            <h2>Built for Comfort &amp; Reliability</h2>
            <p>Every train listing on YATRA focuses on schedule clarity, coach options, and transparent fares.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="amenity-card">
                    <div class="amenity-icon"><i class="bi bi-snow2"></i></div>
                    <div>
                        <h5>All Rail Coach Classes</h5>
                        <p>Compare AC First Class (1A), 2 Tier (2A), 3 Tier (3A), Sleeper (SL), and Chair Car (CC / EC) options in one view.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="amenity-card">
                    <div class="amenity-icon"><i class="bi bi-clock-history"></i></div>
                    <div>
                        <h5>Clear Departure &amp; Arrival Timings</h5>
                        <p>Check exact station timings, halt durations, and total travel duration before booking your seat.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="amenity-card">
                    <div class="amenity-icon"><i class="bi bi-currency-rupee"></i></div>
                    <div>
                        <h5>Transparent Fare Breakdown</h5>
                        <p>See ticket prices upfront across coach classes and quotas (General, Tatkal, Ladies, Senior Citizen).</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="amenity-card">
                    <div class="amenity-icon"><i class="bi bi-shield-lock"></i></div>
                    <div>
                        <h5>Trusted Booking &amp; Verification</h5>
                        <p>Email OTP sign-in, Google registration, and server-verified Razorpay checkout for peace of mind.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- TESTIMONIALS -->
<section class="section-pad">
    <div class="container">
        <div class="section-heading text-center">
            <span>TRAVELER STORIES</span>
            <h2>Trusted by Daily Commuters &amp; Explorers</h2>
            <p>Here is what passengers appreciate most about planning their rail trips with YATRA.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div>
                        <div class="stars">
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                        </div>
                        <p class="testimonial-text">
                            “Checking Darjeeling Mail and Vande Bharat timings from Howrah to New Jalpaiguri took less than a minute. Class fares were crystal clear.”
                        </p>
                    </div>
                    <div class="testimonial-author">
                        <strong>Anirban Chatterjee</strong>
                        <span>Howrah → New Jalpaiguri</span>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="testimonial-card">
                    <div>
                        <div class="stars">
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                        </div>
                        <p class="testimonial-text">
                            “Seeing all route stops, platform numbers, and live running status on the same page saves so much time when traveling.”
                        </p>
                    </div>
                    <div class="testimonial-author">
                        <strong>Priyanka Sen</strong>
                        <span>Sealdah → New Jalpaiguri</span>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="testimonial-card">
                    <div>
                        <div class="stars">
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-half"></i>
                        </div>
                        <p class="testimonial-text">
                            “Clean interface, fast station autocomplete, and instant Razorpay e-ticket confirmation. Very smooth experience.”
                        </p>
                    </div>
                    <div class="testimonial-author">
                        <strong>Rohit Mukherjee</strong>
                        <span>Howrah → New Delhi</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ SECTION -->
<section class="section-pad section-white">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="section-heading text-center">
                    <span>QUESTIONS &amp; ANSWERS</span>
                    <h2>Frequently Asked Questions</h2>
                    <p>Quick answers about searching trains, checking live status, and booking with YATRA.</p>
                </div>

                <div class="accordion yatra-accordion" id="yatraFaq">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faqOne">
                                How do I search for trains on YATRA?
                            </button>
                        </h2>
                        <div id="faqOne" class="accordion-collapse collapse show" data-bs-parent="#yatraFaq">
                            <div class="accordion-body">
                                Enter your source and destination station names or codes (such as <strong>HWH</strong> and <strong>NJP</strong>) and travel date in the search card above, or click <strong>Train</strong> in the navigation bar.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqTwo">
                                Can I check coach classes, availability, and full route stops before booking?
                            </button>
                        </h2>
                        <div id="faqTwo" class="accordion-collapse collapse" data-bs-parent="#yatraFaq">
                            <div class="accordion-body">
                                Yes. After searching a route, click <strong>View Classes &amp; Schedule</strong> on any train listing to inspect available coach classes, quotas, live running status, and all intermediate station stops.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqThree">
                                What payment methods are supported for train reservations?
                            </button>
                        </h2>
                        <div id="faqThree" class="accordion-collapse collapse" data-bs-parent="#yatraFaq">
                            <div class="accordion-body">
                                YATRA uses Razorpay checkout supporting UPI, debit/credit cards, and netbanking with instant digital e-ticket confirmation.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqFour">
                                How can I reach YATRA support if I need assistance?
                            </button>
                        </h2>
                        <div id="faqFour" class="accordion-collapse collapse" data-bs-parent="#yatraFaq">
                            <div class="accordion-body">
                                Our support desk is available 24/7 via email at <strong>support@yatra-travel.com</strong> or helpline <strong>+91 1800-120-9876</strong>. You can also learn more on our <a href="<?= YATRA_BASE ?>/about.php">About page</a>.
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>

<!-- CTA BANNER -->
<section class="section-pad">
    <div class="container">
        <div class="cta-banner">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <h2>Ready for Your Next Rail Journey?</h2>
                    <p>
                        Find the right train for your schedule and book your tickets comfortably with YATRA.
                    </p>
                </div>
                <div class="col-lg-5 d-flex flex-wrap gap-3 justify-content-lg-end">
                    <a href="<?= YATRA_BASE ?>/train/search.php" class="btn btn-cta-amber">
                        <i class="bi bi-train-front me-1"></i> Search Trains
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include "includes/footer.php"; ?>
