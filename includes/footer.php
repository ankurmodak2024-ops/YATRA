<?php
$todayDate = date('Y-m-d');
$base = defined('YATRA_BASE') ? YATRA_BASE : '/YATRA';
?>
<footer class="site-footer">
    <div class="container">
        <div class="row g-4 pb-5 border-bottom border-light border-opacity-10">

            <div class="col-lg-4 col-md-6">
                <a class="d-inline-flex align-items-center text-decoration-none mb-3" href="<?= $base ?>/index.php">
                    <span class="brand-icon">Y</span>
                    <span class="text-white fw-bold fs-4 ms-1">YATRA</span>
                </a>
                <p class="footer-desc">
                    Your trusted companion for Indian Railways journeys. Compare train schedules, check coach classes, track live status, and book tickets in minutes.
                </p>
                <div class="footer-socials d-flex gap-2 mt-3">
                    <a href="<?= $base ?>/about.php" aria-label="About YATRA"><i class="bi bi-globe2"></i></a>
                    <a href="<?= $base ?>/train/search.php" aria-label="Train Search"><i class="bi bi-train-front"></i></a>
                    <a href="mailto:support@yatra-travel.com" aria-label="Email Support"><i class="bi bi-envelope"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h6 class="footer-title">Quick Links</h6>
                <ul class="footer-links list-unstyled">
                    <li><a href="<?= $base ?>/index.php">Home</a></li>
                    <li><a href="<?= $base ?>/services.php">Services</a></li>
                    <li><a href="<?= $base ?>/train/search.php">Train Booking</a></li>
                    <li><a href="<?= $base ?>/about.php">About Us</a></li>
                    <li><a href="<?= $base ?>/admin.php">Admin Panel</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6 col-6">
                <h6 class="footer-title">Popular Train Routes</h6>
                <ul class="footer-links list-unstyled">
                    <li><a href="<?= $base ?>/train/search.php?source=HWH&destination=NJP&date=<?= $todayDate ?>">Howrah → New Jalpaiguri</a></li>
                    <li><a href="<?= $base ?>/train/search.php?source=SDAH&destination=NJP&date=<?= $todayDate ?>">Sealdah → New Jalpaiguri</a></li>
                    <li><a href="<?= $base ?>/train/search.php?source=HWH&destination=NDLS&date=<?= $todayDate ?>">Howrah → New Delhi</a></li>
                    <li><a href="<?= $base ?>/train/search.php?source=HWH&destination=PNBE&date=<?= $todayDate ?>">Howrah → Patna</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6 class="footer-title">Support &amp; Office</h6>
                <ul class="footer-contact list-unstyled">
                    <li>
                        <i class="bi bi-geo-alt"></i>
                        <span>Sector V, Salt Lake, Kolkata, WB</span>
                    </li>
                    <li>
                        <i class="bi bi-telephone"></i>
                        <span>+91 1800-120-9876 (24/7)</span>
                    </li>
                    <li>
                        <i class="bi bi-envelope"></i>
                        <span>support@yatra-travel.com</span>
                    </li>
                    <li>
                        <i class="bi bi-shield-check"></i>
                        <span>Live Schedules &amp; Secure Payments</span>
                    </li>
                </ul>
            </div>

        </div>

        <div class="footer-bottom pt-4 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <p class="small mb-0">
                © <?= date('Y') ?> YATRA. All Rights Reserved.
            </p>
            <div class="d-flex gap-3 small footer-legal">
                <a href="<?= $base ?>/about.php">Our Mission</a>
                <a href="<?= $base ?>/train/search.php">Train Schedules</a>
                <a href="<?= $base ?>/login.php">Account</a>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $base ?>/assets/js/script.js?v=<?= @filemtime(dirname(__DIR__) . '/assets/js/script.js') ?: '1' ?>"></script>

</body>
</html>
