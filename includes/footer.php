  </main>
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-col">
          <a href="index.php" class="brand" style="margin-bottom: 14px;">
            <span class="brand__mark" aria-hidden="true">V</span>
            <span class="brand__text">
              <span class="brand__name"><?= e(SITE_NAME) ?></span>
              <span class="brand__sub">Tamil Nadu</span>
            </span>
          </a>
          <p style="font-size: 0.88rem; max-width: 310px; margin-bottom: 0;">
            Soft warm interiors, organic linens, and thoughtful hospitality designed for quiet, restorative stays.
          </p>
        </div>

        <div class="footer-col">
          <h4>Explore</h4>
          <ul class="footer-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="rooms.php">Rooms &amp; Suites</a></li>
            <li><a href="rooms.php#compare">Compare Room Tiers</a></li>
            <li><a href="booking.php">Make a Reservation</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4>Guest Care</h4>
          <ul class="footer-links">
            <li><a href="contact.php">Contact Concierge</a></li>
            <li><a href="booking.php?tab=lookup">Manage Reservation</a></li>
            <li><a href="contact.php#faq">Frequently Asked Questions</a></li>
            <li><a href="contact.php">Private Events &amp; Groups</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4>Visit &amp; Reach Us</h4>
          <ul class="footer-links">
            <li style="font-size: 0.88rem; color: var(--charcoal-muted);"><?= e(SITE_ADDRESS) ?></li>
            <li><a href="tel:<?= e(preg_replace('/[^+\d]/', '', SITE_PHONE)) ?>"><?= e(SITE_PHONE) ?></a></li>
            <li><a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a></li>
            <li style="font-size: 0.82rem; color: var(--charcoal-subtle);">Check-in 3:00 PM · Check-out 11:00 AM</li>
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <span>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. Crafted with HTML, CSS, JavaScript, PHP &amp; MySQL.</span>
        <span>
          <?php if (get_db_connection() !== null): ?>
            Connected to MySQL Reservations
          <?php elseif (db_uses_placeholders()): ?>
            Preview mode — add MySQL credentials in <code>config/database.php</code>
          <?php else: ?>
            MySQL offline — start MySQL in XAMPP &amp; import <code>database/schema.sql</code>
          <?php endif; ?>
        </span>
      </div>
    </div>
  </footer>

  <script src="assets/js/calendar.js"></script>
  <script src="assets/js/main.js"></script>
</body>
</html>
