<?php
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = SITE_NAME . ' — Quiet Boutique Hotel & Online Booking';
$rooms = fetch_rooms();
$featuredRooms = array_values(array_filter($rooms, fn($r) => !empty($r['is_featured'])));
if (empty($featuredRooms)) {
    $featuredRooms = array_slice($rooms, 0, 3);
}
[$defaultCheckIn, $defaultCheckOut] = default_stay_dates();

include __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container">
    <div class="hero__media">
      <img
        src="assets/images/hero-hotel.jpg"
        alt="Sunlit boutique hotel lounge with warm cream walls and muted burgundy accent chair"
        class="hero__img"
      >
      <div class="hero__scrim" aria-hidden="true"></div>
      <div class="hero__content">
        <span class="eyebrow">Boutique Hospitality · Direct Reservations</span>
        <h1 class="hero__title">A soft, quiet place to pause and stay.</h1>
        <p class="hero__lead">
          Warm limewashed suites, organic cotton linens, and calm morning light — thoughtfully designed for restful nights and effortless booking.
        </p>
        <div class="hero__actions">
          <a href="rooms.php" class="btn btn--primary btn--lg">Explore Rooms</a>
          <a href="contact.php" class="btn btn--outline btn--lg">Contact Concierge</a>
        </div>
      </div>
    </div>

    <!-- Floating Pure White Search Bar with Interactive Calendar -->
    <div class="search-bar-wrap">
      <form action="rooms.php" method="GET" class="search-bar date-picker" data-date-picker>
        <div class="search-field">
          <span class="search-field__label">Check-In</span>
          <input type="hidden" name="check_in" value="<?= e($defaultCheckIn) ?>" data-cal-input="check_in">
          <button type="button" class="search-field__trigger" data-cal-trigger="check_in">
            <span data-cal-display="check_in"><?= e(date('M j, Y', strtotime($defaultCheckIn))) ?></span>
            <span class="search-field__icon" aria-hidden="true">&#128197;</span>
          </button>
        </div>

        <div class="search-field">
          <span class="search-field__label">Check-Out</span>
          <input type="hidden" name="check_out" value="<?= e($defaultCheckOut) ?>" data-cal-input="check_out">
          <button type="button" class="search-field__trigger" data-cal-trigger="check_out">
            <span data-cal-display="check_out"><?= e(date('M j, Y', strtotime($defaultCheckOut))) ?></span>
            <span class="search-field__icon" aria-hidden="true">&#128197;</span>
          </button>
        </div>

        <div class="search-field">
          <label for="hero-guests" class="search-field__label">Guests</label>
          <select id="hero-guests" name="guests" class="search-field__input">
            <option value="1">1 Guest</option>
            <option value="2" selected>2 Guests</option>
            <option value="3">3 Guests</option>
            <option value="4">4 Guests</option>
          </select>
        </div>

        <div class="search-field">
          <label for="hero-tier" class="search-field__label">Room Tier</label>
          <select id="hero-tier" name="tier" class="search-field__input">
            <option value="">All Suites</option>
            <option value="Classic">Classic</option>
            <option value="Deluxe">Deluxe</option>
            <option value="Suite">Suite</option>
            <option value="Penthouse">Penthouse</option>
          </select>
        </div>

        <button type="submit" class="btn btn--primary btn--lg">Check Availability</button>

        <div class="calendar-popover" data-cal-popover aria-label="Choose check-in and check-out dates"></div>
      </form>
    </div>
  </div>
</section>

<!-- Subtle Preview Mode Notice if DB credentials are still placeholders -->
<?php if (db_uses_placeholders()): ?>
  <section class="container" style="margin-top: 4px;">
    <div class="notice notice--subtle">
      <span class="notice__icon">i</span>
      <div class="notice__body">
        <strong>Preview Mode Active</strong>
        <p>
          You are viewing sample room data. Add your MySQL credentials in <code>config/database.php</code> and import <code>database/schema.sql</code> to enable live bookings and contact message storage.
        </p>
      </div>
    </div>
  </section>
<?php endif; ?>

<!-- Featured Rooms & Suites -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <div class="section-header__copy">
        <span class="eyebrow">Signature Accommodations</span>
        <h2>Featured Rooms &amp; Suites</h2>
        <p>Every room is dressed in soft warm cream plaster, crisp white organic bedding, and quiet accents of muted wine.</p>
      </div>
      <a href="rooms.php" class="btn btn--outline">View All <?= count($rooms) ?> Rooms</a>
    </div>

    <div class="rooms-grid rooms-grid--two">
      <?php foreach ($featuredRooms as $room): ?>
        <article class="room-card">
          <div class="room-card__media">
            <img src="<?= e($room['image_path']) ?>" alt="<?= e($room['name']) ?>">
            <span class="room-card__badge"><?= e($room['tier']) ?></span>
          </div>
          <div class="room-card__body">
            <h3 class="room-card__title"><?= e($room['name']) ?></h3>
            <p class="room-card__tagline"><?= e($room['tagline']) ?></p>
            <div class="room-card__specs">
              <span><?= (int) $room['size_sqm'] ?> m&sup2;</span>
              <span>&middot;</span>
              <span>Up to <?= (int) $room['max_guests'] ?> guests</span>
              <span>&middot;</span>
              <span><?= e($room['bed_type']) ?></span>
            </div>
            <div class="room-card__amenities">
              <?php foreach (array_slice($room['amenities'], 0, 3) as $amenity): ?>
                <span class="pill"><?= e($amenity) ?></span>
              <?php endforeach; ?>
            </div>
            <div class="room-card__footer">
              <div class="price">
                <span class="price__amount"><?= format_price((float) $room['price_per_night']) ?></span>
                <span class="price__unit">/ night</span>
              </div>
              <div class="room-card__actions">
                <a href="room.php?slug=<?= urlencode($room['slug']) ?>" class="btn btn--outline btn--sm">Details</a>
                <a href="booking.php?room=<?= urlencode($room['slug']) ?>&amp;check_in=<?= urlencode($defaultCheckIn) ?>&amp;check_out=<?= urlencode($defaultCheckOut) ?>" class="btn btn--primary btn--sm">Book Now</a>
              </div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Hospitality Highlights Strip -->
<section class="section section--tight">
  <div class="container">
    <div class="features-grid">
      <div class="feature-item">
        <div class="feature-item__icon" aria-hidden="true">&#9749;</div>
        <h3>Artisan Mornings</h3>
        <p>Seasonal breakfast, fresh sourdough, and loose-leaf teas served quietly in our sunlit courtyard parlor.</p>
      </div>
      <div class="feature-item">
        <div class="feature-item__icon" aria-hidden="true">&#10023;</div>
        <h3>Calm Interiors</h3>
        <p>Soft warm cream plaster, acoustic glazing, and organic cotton linens designed for effortless rest.</p>
      </div>
      <div class="feature-item">
        <div class="feature-item__icon" aria-hidden="true">&#128274;</div>
        <h3>Direct Confirmation</h3>
        <p>Instant reservation reference codes, transparent nightly pricing, and flexible pre-arrival support.</p>
      </div>
      <div class="feature-item">
        <div class="feature-item__icon" aria-hidden="true">&#9993;</div>
        <h3>Dedicated Concierge</h3>
        <p>Reach out anytime through our separate contact page for late check-ins, transfers, or tailored stays.</p>
      </div>
    </div>
  </div>
</section>

<!-- Editorial Split Story -->
<section class="section section--bordered">
  <div class="container">
    <div class="story-split">
      <div class="story-split__media">
        <img src="assets/images/room-garden-king.jpg" alt="Garden Courtyard King opening onto olive trees">
      </div>
      <div>
        <span class="eyebrow">The Villa Kaveri Standard</span>
        <h2 style="font-size: clamp(2rem, 3.2vw, 2.7rem); margin-bottom: 14px;">Thoughtful details, never overwhelming.</h2>
        <p>
          Whether you are booking a quiet weekend escape or a week-long creative residency, our spaces remove visual noise so you can settle in the moment you close the door.
        </p>
        <ul class="story-list">
          <li><strong>Check-In / Check-Out</strong><span>3:00 PM &middot; 11:00 AM</span></li>
          <li><strong>Breakfast Service</strong><span>Daily, 7:30 AM – 10:30 AM</span></li>
          <li><strong>Cancellation Policy</strong><span>Free up to 48 hours prior</span></li>
          <li><strong>High-Speed Wi-Fi</strong><span>Complimentary in every suite</span></li>
        </ul>
        <div style="display: flex; flex-wrap: wrap; gap: 12px;">
          <a href="rooms.php#compare" class="btn btn--outline">Compare Room Tiers</a>
          <a href="booking.php" class="btn btn--primary">Book Your Stay</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Guest Impressions -->
<section class="section section--bordered">
  <div class="container">
    <div class="section-header section-header--center">
      <div class="section-header__copy">
        <span class="eyebrow">Guest Notes</span>
        <h2>Quietly remembered stays</h2>
        <p>Reflections from recent guests who visited Villa Kaveri in Thanjavur.</p>
      </div>
    </div>

    <div class="quotes-grid">
      <article class="quote-card">
        <p class="quote-card__text">&ldquo;The soft cream palette and morning courtyard light felt instantly soothing after a long flight.&rdquo;</p>
        <div class="quote-card__author">
          <strong>Ananya Krishnan</strong>
          Stayed in Garden Courtyard King
        </div>
      </article>
      <article class="quote-card">
        <p class="quote-card__text">&ldquo;Booking online took less than a minute, and the concierge answered our transfer note the same afternoon.&rdquo;</p>
        <div class="quote-card__author">
          <strong>Karthik Subramanian</strong>
          Stayed in Terrace Junior Suite
        </div>
      </article>
      <article class="quote-card">
        <p class="quote-card__text">&ldquo;Restrained, airy, and wonderfully comfortable — the Burgundy Salon Suite is our new favorite retreat.&rdquo;</p>
        <div class="quote-card__author">
          <strong>Meera Nair</strong>
          Stayed in Burgundy Salon Suite
        </div>
      </article>
    </div>
  </div>
</section>

<!-- Subtle Call to Action -->
<section class="section section--tight">
  <div class="container">
    <div class="cta-band">
      <div>
        <span class="eyebrow">Planning a Visit?</span>
        <h2>Speak with us or reserve directly</h2>
        <p>Have questions about group blocks, dietary preferences, or early arrivals? Send us your details via our contact page.</p>
      </div>
      <div style="display: flex; flex-wrap: wrap; gap: 12px;">
        <a href="contact.php" class="btn btn--outline btn--lg">Go to Contact Page</a>
        <a href="booking.php" class="btn btn--primary btn--lg">Book Now</a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
