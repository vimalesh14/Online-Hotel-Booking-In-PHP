<?php
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Reservations — ' . SITE_NAME;
$rooms = fetch_rooms();
[$defaultCheckIn, $defaultCheckOut] = default_stay_dates();

$activeTab = ($_GET['tab'] ?? 'book') === 'lookup' ? 'lookup' : 'book';
$errors = [];
$confirmation = null;
$lookupResult = null;
$lookupError = null;
$savedToDb = false;

// Pre-select room from URL
$requestedSlug = trim($_GET['room'] ?? '');
$selectedRoomId = $rooms[0]['id'] ?? 1;
foreach ($rooms as $r) {
    if ($r['slug'] === $requestedSlug) {
        $selectedRoomId = (int) $r['id'];
        break;
    }
}

$checkIn = isset($_GET['check_in']) && is_valid_date($_GET['check_in']) ? $_GET['check_in'] : $defaultCheckIn;
$checkOut = isset($_GET['check_out']) && is_valid_date($_GET['check_out']) ? $_GET['check_out'] : $defaultCheckOut;
$adults = max(1, min(4, (int) ($_GET['guests'] ?? 2)));
$children = 0;
$guestName = '';
$guestEmail = '';
$guestPhone = '';
$specialRequests = '';

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create_booking';

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    } elseif ($action === 'lookup_booking') {
        $activeTab = 'lookup';
        $ref = strtoupper(trim($_POST['reference_code'] ?? ''));
        $email = trim($_POST['lookup_email'] ?? '');

        if ($ref === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $lookupError = 'Please enter both your booking reference code and a valid email address.';
        } else {
            $pdo = get_db_connection();
            if ($pdo === null) {
                $lookupError = 'Reservation lookup requires a connected MySQL database. Update config/database.php with your credentials first.';
            } else {
                $stmt = $pdo->prepare(
                    'SELECT b.*, r.name AS room_name, r.tier AS room_tier
                     FROM bookings b
                     INNER JOIN rooms r ON r.id = b.room_id
                     WHERE b.reference_code = :ref AND LOWER(b.guest_email) = LOWER(:email)
                     LIMIT 1'
                );
                $stmt->execute([':ref' => $ref, ':email' => $email]);
                $lookupResult = $stmt->fetch() ?: null;
                if (!$lookupResult) {
                    $lookupError = 'No reservation was found matching that reference code and email address.';
                }
            }
        }
    } else {
        $selectedRoomId = (int) ($_POST['room_id'] ?? 0);
        $checkIn = trim($_POST['check_in'] ?? '');
        $checkOut = trim($_POST['check_out'] ?? '');
        $adults = max(1, min(6, (int) ($_POST['adults'] ?? 2)));
        $children = max(0, min(4, (int) ($_POST['children'] ?? 0)));
        $guestName = trim($_POST['guest_name'] ?? '');
        $guestEmail = trim($_POST['guest_email'] ?? '');
        $guestPhone = trim($_POST['guest_phone'] ?? '');
        $specialRequests = trim($_POST['special_requests'] ?? '');

        $selectedRoom = fetch_room(null, $selectedRoomId);
        if (!$selectedRoom) {
            $errors[] = 'Please select a valid room or suite.';
        }

        $nights = calculate_nights($checkIn, $checkOut);
        if ($nights <= 0) {
            $errors[] = 'Check-out date must be after the check-in date.';
        } elseif ($checkIn < date('Y-m-d')) {
            $errors[] = 'Check-in date cannot be in the past.';
        }

        if ($selectedRoom && ($adults + $children) > (int) $selectedRoom['max_guests']) {
            $errors[] = sprintf(
                '%s accommodates up to %d guests. Please adjust guests or choose a larger suite.',
                $selectedRoom['name'],
                (int) $selectedRoom['max_guests']
            );
        }

        if ($guestName === '' || mb_strlen($guestName) < 2) {
            $errors[] = 'Please enter your full name.';
        }
        if (!filter_var($guestEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($guestPhone === '' || mb_strlen($guestPhone) < 6) {
            $errors[] = 'Please enter a valid contact phone number.';
        }

        if (empty($errors) && $selectedRoom) {
            $totals = compute_stay_totals((float) $selectedRoom['price_per_night'], $nights);
            $reference = generate_booking_reference();
            $pdo = get_db_connection();

            if ($pdo !== null) {
                $availableUnits = get_room_available_units(
                    (int) $selectedRoom['id'],
                    (int) $selectedRoom['total_units'],
                    $checkIn,
                    $checkOut
                );

                if ($availableUnits <= 0) {
                    $errors[] = 'Sorry, this room tier is fully booked for your selected dates. Please try another suite or date range.';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO bookings (
                            reference_code, room_id, guest_name, guest_email, guest_phone,
                            check_in, check_out, nights, adults, children,
                            nightly_rate, subtotal, tax_amount, total_amount, special_requests, status
                         ) VALUES (
                            :reference_code, :room_id, :guest_name, :guest_email, :guest_phone,
                            :check_in, :check_out, :nights, :adults, :children,
                            :nightly_rate, :subtotal, :tax_amount, :total_amount, :special_requests, :status
                         )'
                    );
                    $stmt->execute([
                        ':reference_code'   => $reference,
                        ':room_id'          => (int) $selectedRoom['id'],
                        ':guest_name'       => $guestName,
                        ':guest_email'      => $guestEmail,
                        ':guest_phone'      => $guestPhone,
                        ':check_in'         => $checkIn,
                        ':check_out'        => $checkOut,
                        ':nights'           => $totals['nights'],
                        ':adults'           => $adults,
                        ':children'         => $children,
                        ':nightly_rate'     => $totals['nightly_rate'],
                        ':subtotal'         => $totals['subtotal'],
                        ':tax_amount'       => $totals['tax'],
                        ':total_amount'     => $totals['total'],
                        ':special_requests' => $specialRequests !== '' ? $specialRequests : null,
                        ':status'           => 'confirmed',
                    ]);
                    $savedToDb = true;
                }
            }

            if (empty($errors)) {
                $confirmation = [
                    'reference_code'   => $reference,
                    'room_name'        => $selectedRoom['name'],
                    'room_tier'        => $selectedRoom['tier'],
                    'guest_name'       => $guestName,
                    'guest_email'      => $guestEmail,
                    'guest_phone'      => $guestPhone,
                    'check_in'         => $checkIn,
                    'check_out'        => $checkOut,
                    'nights'           => $totals['nights'],
                    'adults'           => $adults,
                    'children'         => $children,
                    'nightly_rate'     => $totals['nightly_rate'],
                    'subtotal'         => $totals['subtotal'],
                    'tax_amount'       => $totals['tax'],
                    'total_amount'     => $totals['total'],
                    'special_requests' => $specialRequests,
                    'saved_to_db'      => $savedToDb,
                ];
            }
        }
    }
}

$activeRoom = fetch_room(null, $selectedRoomId) ?? $rooms[0];
$initialNights = max(1, calculate_nights($checkIn, $checkOut));
$initialTotals = compute_stay_totals((float) $activeRoom['price_per_night'], $initialNights);

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Direct Booking</span>
    <h1>Reservations</h1>
    <p>Select your preferred room tier, choose your dates on the calm booking calendar, and receive an instant reservation reference.</p>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <?php if ($confirmation !== null): ?>
      <div class="receipt-card">
        <span class="eyebrow">Reservation Received</span>
        <h2 style="font-size: 2.3rem; margin-bottom: 4px;">We look forward to welcoming you, <?= e($confirmation['guest_name']) ?>.</h2>
        <div class="receipt-ref">Reference: <?= e($confirmation['reference_code']) ?></div>

        <?php if ($confirmation['saved_to_db']): ?>
          <div class="notice">
            <span class="notice__icon">&#10003;</span>
            <div class="notice__body">
              <strong>Saved to MySQL Database</strong>
              <p>Your confirmed booking has been stored securely. Keep your reference code handy to review your stay anytime.</p>
            </div>
          </div>
        <?php else: ?>
          <div class="notice notice--subtle">
            <span class="notice__icon">i</span>
            <div class="notice__body">
              <strong>Preview Confirmation (Not Persisted Yet)</strong>
              <p>Database credentials in <code>config/database.php</code> are still set to placeholders. Once you configure MySQL and import <code>database/schema.sql</code>, reservations will be saved automatically.</p>
            </div>
          </div>
        <?php endif; ?>

        <dl class="receipt-grid">
          <div>
            <dt>Room / Suite</dt>
            <dd><?= e($confirmation['room_name']) ?> (<?= e($confirmation['room_tier']) ?>)</dd>
          </div>
          <div>
            <dt>Guests</dt>
            <dd><?= (int) $confirmation['adults'] ?> Adults<?= $confirmation['children'] > 0 ? ', ' . (int) $confirmation['children'] . ' Children' : '' ?></dd>
          </div>
          <div>
            <dt>Check-In</dt>
            <dd><?= e(date('l, M j, Y', strtotime($confirmation['check_in']))) ?> · 3:00 PM</dd>
          </div>
          <div>
            <dt>Check-Out</dt>
            <dd><?= e(date('l, M j, Y', strtotime($confirmation['check_out']))) ?> · 11:00 AM</dd>
          </div>
          <div>
            <dt>Email</dt>
            <dd><?= e($confirmation['guest_email']) ?></dd>
          </div>
          <div>
            <dt>Phone</dt>
            <dd><?= e($confirmation['guest_phone']) ?></dd>
          </div>
          <?php if ($confirmation['special_requests'] !== ''): ?>
            <div style="grid-column: 1 / -1;">
              <dt>Special Requests</dt>
              <dd><?= e($confirmation['special_requests']) ?></dd>
            </div>
          <?php endif; ?>
        </dl>

        <div class="summary-box" style="margin-top: 0;">
          <div class="summary-row">
            <span><?= format_price_exact($confirmation['nightly_rate']) ?> &times; <?= (int) $confirmation['nights'] ?> nights</span>
            <span><?= format_price_exact($confirmation['subtotal']) ?></span>
          </div>
          <div class="summary-row">
            <span>GST &amp; Fees (<?= (int) (TAX_RATE * 100) ?>%)</span>
            <span><?= format_price_exact($confirmation['tax_amount']) ?></span>
          </div>
          <div class="summary-row summary-row--total">
            <span>Total Due at Hotel</span>
            <strong><?= format_price_exact($confirmation['total_amount']) ?></strong>
          </div>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 12px;">
          <a href="index.php" class="btn btn--outline">Return Home</a>
          <a href="contact.php" class="btn btn--primary">Contact Concierge</a>
        </div>
      </div>

    <?php else: ?>
      <div class="tab-bar" role="tablist">
        <button type="button" class="tab-btn <?= $activeTab === 'book' ? 'is-active' : '' ?>" data-tab-target="book">New Reservation</button>
        <button type="button" class="tab-btn <?= $activeTab === 'lookup' ? 'is-active' : '' ?>" data-tab-target="lookup">Lookup Existing Booking</button>
      </div>

      <!-- New Reservation Panel -->
      <div data-tab-panel="book" <?= $activeTab !== 'book' ? 'hidden' : '' ?>>
        <?php if (!empty($errors)): ?>
          <div class="notice notice--error">
            <span class="notice__icon">!</span>
            <div class="notice__body">
              <strong>Please review the following details:</strong>
              <ul class="notice__list">
                <?php foreach ($errors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endif; ?>

        <form action="booking.php" method="POST" data-booking-form data-tax-rate="<?= e((string) TAX_RATE) ?>">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="create_booking">

          <div class="detail-layout">
            <div class="card">
              <h2 style="font-size: 1.8rem; margin-bottom: 6px;">1. Select Your Room Tier</h2>
              <p style="font-size: 0.9rem; margin-bottom: 16px;">Selected suites are softly highlighted in Pale Blush Mist.</p>

              <div class="tier-selector">
                <?php foreach ($rooms as $r): ?>
                  <?php $isSelected = (int) $r['id'] === $selectedRoomId; ?>
                  <label class="tier-option <?= $isSelected ? 'is-selected' : '' ?>">
                    <input
                      type="radio"
                      name="room_id"
                      value="<?= (int) $r['id'] ?>"
                      data-price="<?= e((string) $r['price_per_night']) ?>"
                      <?= $isSelected ? 'checked' : '' ?>
                    >
                    <img src="<?= e($r['image_path']) ?>" alt="" class="tier-option__thumb">
                    <span class="tier-option__info">
                      <span class="tier-option__name"><?= e($r['name']) ?></span>
                      <span class="tier-option__meta"><?= e($r['tier']) ?> · Max <?= (int) $r['max_guests'] ?></span>
                    </span>
                    <span class="tier-option__price"><?= format_price((float) $r['price_per_night']) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>

              <h2 style="font-size: 1.8rem; margin: 26px 0 14px;">2. Stay Dates &amp; Guest Details</h2>

              <div class="date-picker" data-date-picker style="margin-bottom: 18px;">
                <div class="form-grid">
                  <div class="form-group">
                    <label class="form-label">Check-In Date <span class="req">*</span></label>
                    <input type="hidden" name="check_in" value="<?= e($checkIn) ?>" data-cal-input="check_in">
                    <button type="button" class="form-control" data-cal-trigger="check_in" style="display: flex; justify-content: space-between; align-items: center; cursor: pointer;">
                      <span data-cal-display="check_in"><?= e(date('M j, Y', strtotime($checkIn))) ?></span>
                      <span style="color: var(--burgundy);">&#128197;</span>
                    </button>
                  </div>
                  <div class="form-group">
                    <label class="form-label">Check-Out Date <span class="req">*</span></label>
                    <input type="hidden" name="check_out" value="<?= e($checkOut) ?>" data-cal-input="check_out">
                    <button type="button" class="form-control" data-cal-trigger="check_out" style="display: flex; justify-content: space-between; align-items: center; cursor: pointer;">
                      <span data-cal-display="check_out"><?= e(date('M j, Y', strtotime($checkOut))) ?></span>
                      <span style="color: var(--burgundy);">&#128197;</span>
                    </button>
                  </div>
                </div>
                <div class="calendar-popover" data-cal-popover></div>
              </div>

              <div class="form-grid">
                <div class="form-group">
                  <label for="b-adults" class="form-label">Adults</label>
                  <select id="b-adults" name="adults" class="form-control">
                    <?php for ($a = 1; $a <= 4; $a++): ?>
                      <option value="<?= $a ?>" <?= $adults === $a ? 'selected' : '' ?>><?= $a ?></option>
                    <?php endfor; ?>
                  </select>
                </div>
                <div class="form-group">
                  <label for="b-children" class="form-label">Children</label>
                  <select id="b-children" name="children" class="form-control">
                    <?php for ($c = 0; $c <= 3; $c++): ?>
                      <option value="<?= $c ?>" <?= $children === $c ? 'selected' : '' ?>><?= $c ?></option>
                    <?php endfor; ?>
                  </select>
                </div>
                <div class="form-group form-group--full">
                  <label for="b-name" class="form-label">Full Name <span class="req">*</span></label>
                  <input id="b-name" type="text" name="guest_name" class="form-control" value="<?= e($guestName) ?>" placeholder="Your full name" required>
                </div>
                <div class="form-group">
                  <label for="b-email" class="form-label">Email Address <span class="req">*</span></label>
                  <input id="b-email" type="email" name="guest_email" class="form-control" value="<?= e($guestEmail) ?>" placeholder="you@example.com" required>
                </div>
                <div class="form-group">
                  <label for="b-phone" class="form-label">Phone Number <span class="req">*</span></label>
                  <input id="b-phone" type="tel" name="guest_phone" class="form-control" value="<?= e($guestPhone) ?>" placeholder="+91 98401 23456" required>
                </div>
                <div class="form-group form-group--full">
                  <label for="b-requests" class="form-label">Special Requests (Optional)</label>
                  <textarea id="b-requests" name="special_requests" class="form-control" placeholder="Estimated arrival time, quiet floor preference, dietary notes, or celebration details..."><?= e($specialRequests) ?></textarea>
                </div>
              </div>
            </div>

            <aside class="card card--sticky">
              <div class="card__header">
                <h3 style="font-size: 1.55rem; margin: 0;">Stay Summary</h3>
                <span class="pill">No upfront fee</span>
              </div>
              <div class="summary-box" style="margin-top: 0;">
                <div class="summary-row">
                  <span>Nightly Rate</span>
                  <span data-sum-rate><?= format_price_exact($initialTotals['nightly_rate']) ?></span>
                </div>
                <div class="summary-row">
                  <span>Length of Stay</span>
                  <span data-sum-nights><?= $initialTotals['nights'] ?> <?= $initialTotals['nights'] === 1 ? 'night' : 'nights' ?></span>
                </div>
                <div class="summary-row">
                  <span>Subtotal</span>
                  <span data-sum-subtotal><?= format_price_exact($initialTotals['subtotal']) ?></span>
                </div>
                <div class="summary-row">
                  <span>GST &amp; Fees (<?= (int) (TAX_RATE * 100) ?>%)</span>
                  <span data-sum-tax><?= format_price_exact($initialTotals['tax']) ?></span>
                </div>
                <div class="summary-row summary-row--total">
                  <span>Estimated Total</span>
                  <strong data-sum-total><?= format_price_exact($initialTotals['total']) ?></strong>
                </div>
              </div>

              <button type="submit" class="btn btn--primary btn--lg btn--full" data-booking-submit>
                Confirm Reservation &middot; <?= format_price_exact($initialTotals['total']) ?>
              </button>

              <p style="font-size: 0.8rem; color: var(--charcoal-subtle); margin: 14px 0 0; text-align: center;">
                Free cancellation up to 48 hours before check-in. Need help? <a href="contact.php" style="color: var(--burgundy); text-decoration: underline;">Contact us</a>.
              </p>
            </aside>
          </div>
        </form>
      </div>

      <!-- Lookup Reservation Panel -->
      <div data-tab-panel="lookup" <?= $activeTab !== 'lookup' ? 'hidden' : '' ?>>
        <div class="card" style="max-width: 620px;">
          <h2 style="font-size: 1.85rem; margin-bottom: 6px;">Find Your Reservation</h2>
          <p style="font-size: 0.92rem; margin-bottom: 20px;">Enter the booking reference code and email address used during checkout.</p>

          <?php if ($lookupError): ?>
            <div class="notice notice--error">
              <span class="notice__icon">!</span>
              <div class="notice__body"><p style="margin: 0;"><?= e($lookupError) ?></p></div>
            </div>
          <?php endif; ?>

          <form action="booking.php?tab=lookup" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="lookup_booking">
            <div class="form-grid">
              <div class="form-group">
                <label for="l-ref" class="form-label">Reference Code <span class="req">*</span></label>
                <input id="l-ref" type="text" name="reference_code" class="form-control" placeholder="VK-2026-XXXXX" required>
              </div>
              <div class="form-group">
                <label for="l-email" class="form-label">Email Address <span class="req">*</span></label>
                <input id="l-email" type="email" name="lookup_email" class="form-control" placeholder="you@example.com" required>
              </div>
            </div>
            <button type="submit" class="btn btn--primary" style="margin-top: 18px;">Lookup Reservation</button>
          </form>

          <?php if ($lookupResult): ?>
            <div class="summary-box" style="margin-top: 24px; background-color: var(--blush-mist);">
              <strong style="display: block; font-family: var(--font-serif); font-size: 1.4rem; margin-bottom: 6px;">
                <?= e($lookupResult['room_name']) ?> &mdash; <?= e(ucfirst($lookupResult['status'])) ?>
              </strong>
              <p style="font-size: 0.88rem; margin: 0;">
                Guest: <?= e($lookupResult['guest_name']) ?><br>
                Stay: <?= e($lookupResult['check_in']) ?> to <?= e($lookupResult['check_out']) ?> (<?= (int) $lookupResult['nights'] ?> nights)<br>
                Total: <strong><?= format_price_exact((float) $lookupResult['total_amount']) ?></strong>
              </p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
