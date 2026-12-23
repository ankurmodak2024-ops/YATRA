<?php
include "includes/header.php";
?>

<section class="page-banner">
    <div class="container">
        <span class="hero-tag">
            <i class="bi bi-info-circle"></i>
            ABOUT YATRA
        </span>
        <h1>Connecting Cities, Simplifying Every Journey</h1>
        <p>
            YATRA is a train ticket booking and live rail discovery platform built to make intercity travel transparent, dependable, and effortless for everyday commuters and long-distance travelers.
        </p>
    </div>
</section>

<!-- MISSION & STORY -->
<section class="section-pad section-white">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="section-heading mb-4">
                    <span>OUR STORY</span>
                    <h2>Smart &amp; Simple Rail Travel</h2>
                    <p class="mb-3">
                        Planning an intercity rail trip often means juggling multiple pages, comparing inconsistent timings, and guessing fare breakdowns. YATRA brings live Indian Railways route discovery, coach class availability, and secure checkout together in one clean experience.
                    </p>
                    <p class="mb-0">
                        Whether you are commuting from Howrah or Sealdah toward New Jalpaiguri, New Delhi, or Patna, YATRA helps you evaluate trains, timings, stoppage schedules, and fares with clarity.
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= YATRA_BASE ?>/train/search.php" class="btn btn-cta-amber">
                        <i class="bi bi-train-front me-1"></i> Explore Train Routes
                    </a>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="feature-card">
                            <div class="feature-icon-box">
                                <i class="bi bi-map"></i>
                            </div>
                            <h4>500+ Routes</h4>
                            <p>Connecting major metropolitan hubs, industrial towns, and regional rail junctions.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="feature-card">
                            <div class="feature-icon-box">
                                <i class="bi bi-building-check"></i>
                            </div>
                            <h4>Live Rail Data</h4>
                            <p>Real-time Indian Railways train schedules, coach classes, and running status.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="feature-card">
                            <div class="feature-icon-box">
                                <i class="bi bi-clock"></i>
                            </div>
                            <h4>Accurate Schedules</h4>
                            <p>Upfront departure, arrival, and duration details so you can plan confidently.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="feature-card">
                            <div class="feature-icon-box">
                                <i class="bi bi-headset"></i>
                            </div>
                            <h4>24/7 Assistance</h4>
                            <p>Responsive traveler support whenever you need help with routes or reservations.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CORE VALUES -->
<section class="section-pad">
    <div class="container">
        <div class="section-heading text-center">
            <span>OUR PRINCIPLES</span>
            <h2>What Drives YATRA</h2>
            <p>Every feature in our platform is guided by four commitments to travelers.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="step-card bg-white">
                    <span class="step-number">01 • CLARITY</span>
                    <h5>Transparent Pricing</h5>
                    <p>Clear fares upfront with zero hidden surprises during seat or class selection.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="step-card bg-white">
                    <span class="step-number">02 • TRUST</span>
                    <h5>Verified Schedules</h5>
                    <p>Curated operator and station listings with reliable route and timing data.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="step-card bg-white">
                    <span class="step-number">03 • SPEED</span>
                    <h5>Fast Discovery</h5>
                    <p>Find available trains in seconds with smart station search and live schedules.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="step-card bg-white">
                    <span class="step-number">04 • CARE</span>
                    <h5>Traveler First</h5>
                    <p>Accessible on desktop and mobile so you can search and manage plans anywhere.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="section-pad section-white">
    <div class="container">
        <div class="cta-banner">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <h2>Plan Your Next Trip with YATRA</h2>
                    <p>
                        Start by searching your source station and destination to discover available trains today.
                    </p>
                </div>
                <div class="col-lg-4 d-flex justify-content-lg-end">
                    <a href="<?= YATRA_BASE ?>/index.php" class="btn btn-cta-amber">
                        <i class="bi bi-search me-1"></i> Go to Search
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include "includes/footer.php"; ?>
