<?php
require_once __DIR__ . '/includes/helpers.php';

$slug = trim($_GET['slug'] ?? '');
$room = $slug !== '' ? fetch_room($slug) : null;

if ($room === null) {
    $all = fetch_rooms();
    $room = $all[0] ?? null;
}

if ($room === null) {
    http_response_code(404);
    die('Room not found.');
}

[$defaultCheckIn, $defaultCheckOut] = default_stay_dates();
$checkIn = isset($_GET['check_in']) && is_valid_date($_GET['check_in']) ? $_GET['check_in'] : $defaultCheckIn;
$checkOut = isset($_GET['check_out']) && is_valid_date($_GET['check_out']) ? $_GET['check_out'] : $defaultCheckOut;
$nights = max(1, calculate_nights($checkIn, $checkOut));
$totals = compute_stay_totals((float) $room['price_per_night'], $nights);

$pageTitle = $room['name'] . ' — ' . SITE_NAME;
include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <a href="rooms.php" class="eyebrow" style="margin-bottom: 10px;">&larr; Back to Rooms &amp; Suites</a>
    <h1><?= e($room['name']) ?></h1>
    <p><?= e($room['tagline']) ?></p>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <div class="detail-layout">
      <!-- Left Column: Imagery, Description & Amenities -->
      <div>
        <div class="detail-photo">
          <img src="<?= e($room['image_path']) ?>" alt="<?= e($room['name']) ?>">
        </div>

        <div class="detail-meta">
          <div class="detail-meta__item">
            <span class="detail-meta__label">Tier</span>
            <span class="detail-meta__value"><?= e($room['tier']) ?></span>
          </div>
          <div class="detail-meta__item">
            <span class="detail-meta__label">Size</span>
            <span class="detail-meta__value"><?= (int) $room['size_sqm'] ?> m&sup2;</span>
          </div>
          <div class="detail-meta__item">
            <span class="detail-meta__label">Occupancy</span>
            <span class="detail-meta__value">Up to <?= (int) $room['max_guests'] ?> guests</span>
          </div>
          <div class="detail-meta__item">
            <span class="detail-meta__label">Bed</span>
            <span class="detail-meta__value"><?= e($room['bed_type']) ?></span>
          </div>
        </div>

        <h2 style="font-size: 1.9rem; margin-bottom: 10px;">About this <?= strtolower(e($room['tier'])) ?> room</h2>
        <p style="font-size: 0.98rem; line-height: 1.75; margin-bottom: 30px;">
          <?= e($room['description']) ?>
        </p>

        <h3 style="font-size: 1.55rem; margin-bottom: 6px;">Included Amenities</h3>
        <div class="amenity-grid">
          <?php foreach ($room['amenities'] as $amenity): ?>
            <div class="amenity-row">
              <span class="amenity-dot" aria-hidden="true"></span>
              <span><?= e($amenity) ?></span>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="notice notice--subtle" style="margin-top: 30px;">
          <span class="notice__icon">i</span>
          <div class="notice__body">
            <strong>Need a tailored arrangement?</strong>
            <p>
              For adjoining suites, crib requests, or special celebrations, please
              <a href="contact.php?room=<?= urlencode($room['name']) ?>" style="color: var(--burgundy); text-decoration: underline;">message our concierge</a>.
            </p>
          </div>
        </div>
      </div>

      <!-- Right Column: Sticky Reservation Card -->
      <aside class="card card--sticky">
        <div class="card__header">
          <div class="price">
            <span class="price__amount"><?= format_price((float) $room['price_per_night']) ?></span>
            <span class="price__unit">/ night</span>
          </div>
          <span class="pill pill--tint"><?= e($room['view_type']) ?></span>
        </div>

        <form action="booking.php" method="POST" data-booking-form data-nightly-rate="<?= e((string) $room['price_per_night']) ?>" data-tax-rate="<?= e((string) TAX_RATE) ?>">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="create_booking">
          <input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">

          <div class="form-grid">
            <div class="form-group">
              <label for="d-checkin" class="form-label">Check-In <span class="req">*</span></label>
              <input id="d-checkin" type="date" name="check_in" class="form-control" value="<?= e($checkIn) ?>" min="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
              <label for="d-checkout" class="form-label">Check-Out <span class="req">*</span></label>
              <input id="d-checkout" type="date" name="check_out" class="form-control" value="<?= e($checkOut) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
            </div>

            <div class="form-group">
              <label for="d-adults" class="form-label">Adults</label>
              <select id="d-adults" name="adults" class="form-control">
                <?php for ($a = 1; $a <= (int) $room['max_guests']; $a++): ?>
                  <option value="<?= $a ?>" <?= $a === min(2, (int) $room['max_guests']) ? 'selected' : '' ?>><?= $a ?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="d-children" class="form-label">Children</label>
              <select id="d-children" name="children" class="form-control">
                <option value="0" selected>0</option>
                <option value="1">1</option>
                <option value="2">2</option>
              </select>
            </div>

            <div class="form-group form-group--full">
              <label for="d-name" class="form-label">Full Name <span class="req">*</span></label>
              <input id="d-name" type="text" name="guest_name" class="form-control" placeholder="e.g. Ananya Krishnan" required>
            </div>

            <div class="form-group form-group--full">
              <label for="d-email" class="form-label">Email Address <span class="req">*</span></label>
              <input id="d-email" type="email" name="guest_email" class="form-control" placeholder="ananya@example.com" required>
            </div>

            <div class="form-group form-group--full">
              <label for="d-phone" class="form-label">Phone Number <span class="req">*</span></label>
              <input id="d-phone" type="tel" name="guest_phone" class="form-control" placeholder="+91 98401 23456" required>
            </div>

            <div class="form-group form-group--full">
              <label for="d-notes" class="form-label">Special Requests</label>
              <textarea id="d-notes" name="special_requests" class="form-control" style="min-height: 76px;" placeholder="Arrival time, pillow preference, or celebrations..."></textarea>
            </div>
          </div>

          <div class="summary-box">
            <div class="summary-row">
              <span>Nightly Rate</span>
              <span data-sum-rate><?= format_price_exact($totals['nightly_rate']) ?></span>
            </div>
            <div class="summary-row">
              <span>Duration</span>
              <span data-sum-nights><?= $totals['nights'] ?> <?= $totals['nights'] === 1 ? 'night' : 'nights' ?></span>
            </div>
            <div class="summary-row">
              <span>Subtotal</span>
              <span data-sum-subtotal><?= format_price_exact($totals['subtotal']) ?></span>
            </div>
            <div class="summary-row">
              <span>GST &amp; Fees (<?= (int) (TAX_RATE * 100) ?>%)</span>
              <span data-sum-tax><?= format_price_exact($totals['tax']) ?></span>
            </div>
            <div class="summary-row summary-row--total">
              <span>Total</span>
              <strong data-sum-total><?= format_price_exact($totals['total']) ?></strong>
            </div>
          </div>

          <button type="submit" class="btn btn--primary btn--lg btn--full" data-booking-submit>
            Confirm Reservation &middot; <?= format_price_exact($totals['total']) ?>
          </button>
        </form>
      </aside>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
