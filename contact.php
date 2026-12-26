<?php
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Contact Us — ' . SITE_NAME;
$rooms = fetch_rooms();

$fullName = '';
$email = '';
$phone = '';
$inquiryType = 'Room Inquiry';
$preferredContact = 'email';
$preferredRoom = trim($_GET['room'] ?? '');
$checkIn = '';
$checkOut = '';
$subject = '';
$message = '';

$errors = [];
$submitted = false;
$savedToDb = false;

$inquiryOptions = [
    'Room Inquiry',
    'Reservation Assistance',
    'Group & Event Booking',
    'Airport Transfer & Concierge',
    'Dining & Special Requests',
    'General Feedback',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired. Please refresh and submit the form again.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $inquiryType = trim($_POST['inquiry_type'] ?? 'General Inquiry');
        $preferredContact = ($_POST['preferred_contact'] ?? 'email') === 'phone' ? 'phone' : 'email';
        $preferredRoom = trim($_POST['preferred_room'] ?? '');
        $checkIn = trim($_POST['check_in'] ?? '');
        $checkOut = trim($_POST['check_out'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($fullName === '' || mb_strlen($fullName) < 2) {
            $errors[] = 'Please enter your full name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($preferredContact === 'phone' && ($phone === '' || mb_strlen($phone) < 6)) {
            $errors[] = 'Please provide a phone number since you preferred a phone callback.';
        }
        if ($checkIn !== '' && !is_valid_date($checkIn)) {
            $errors[] = 'Please provide a valid check-in date.';
        }
        if ($checkOut !== '' && !is_valid_date($checkOut)) {
            $errors[] = 'Please provide a valid check-out date.';
        }
        if ($checkIn !== '' && $checkOut !== '' && calculate_nights($checkIn, $checkOut) <= 0) {
            $errors[] = 'Optional check-out date must be after the check-in date.';
        }
        if ($subject === '' || mb_strlen($subject) < 3) {
            $errors[] = 'Please enter a short subject for your inquiry.';
        }
        if ($message === '' || mb_strlen($message) < 10) {
            $errors[] = 'Please enter a message of at least 10 characters so our team can assist you properly.';
        }

        if (empty($errors)) {
            $pdo = get_db_connection();
            if ($pdo !== null) {
                $stmt = $pdo->prepare(
                    'INSERT INTO contact_messages (
                        full_name, email, phone, inquiry_type, preferred_contact,
                        preferred_room, check_in, check_out, subject, message, status
                     ) VALUES (
                        :full_name, :email, :phone, :inquiry_type, :preferred_contact,
                        :preferred_room, :check_in, :check_out, :subject, :message, :status
                     )'
                );
                $stmt->execute([
                    ':full_name'         => $fullName,
                    ':email'             => $email,
                    ':phone'             => $phone !== '' ? $phone : null,
                    ':inquiry_type'      => $inquiryType,
                    ':preferred_contact' => $preferredContact,
                    ':preferred_room'    => $preferredRoom !== '' ? $preferredRoom : null,
                    ':check_in'          => $checkIn !== '' ? $checkIn : null,
                    ':check_out'         => $checkOut !== '' ? $checkOut : null,
                    ':subject'           => $subject,
                    ':message'           => $message,
                    ':status'            => 'new',
                ]);
                $savedToDb = true;
            }
            $submitted = true;
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <span class="eyebrow">We Are Here to Help</span>
    <h1>Contact <?= e(SITE_NAME) ?></h1>
    <p>Share your details below and our guest relations team will reply promptly with thoughtful, personal assistance.</p>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <div class="contact-layout">
      <!-- Dedicated Contact Form -->
      <div class="card">
        <?php if ($submitted): ?>
          <div class="notice">
            <span class="notice__icon">&#10003;</span>
            <div class="notice__body">
              <strong>Thank you, <?= e($fullName) ?> — your inquiry has been received.</strong>
              <?php if ($savedToDb): ?>
                <p>Your message has been saved to our MySQL database. We will reach out via <?= e($preferredContact) ?> shortly.</p>
              <?php else: ?>
                <p>
                  Your details passed validation cleanly. To store submitted messages in MySQL, replace the placeholder credentials in
                  <code>config/database.php</code> and import <code>database/schema.sql</code>.
                </p>
              <?php endif; ?>
            </div>
          </div>

          <div class="summary-box">
            <div class="summary-row"><span>Inquiry Type</span><strong><?= e($inquiryType) ?></strong></div>
            <div class="summary-row"><span>Preferred Reply</span><strong><?= ucfirst(e($preferredContact)) ?></strong></div>
            <div class="summary-row"><span>Email</span><span><?= e($email) ?></span></div>
            <?php if ($phone !== ''): ?>
              <div class="summary-row"><span>Phone</span><span><?= e($phone) ?></span></div>
            <?php endif; ?>
            <?php if ($preferredRoom !== ''): ?>
              <div class="summary-row"><span>Room of Interest</span><span><?= e($preferredRoom) ?></span></div>
            <?php endif; ?>
            <div class="summary-row"><span>Subject</span><span><?= e($subject) ?></span></div>
          </div>

          <div style="display: flex; flex-wrap: wrap; gap: 12px;">
            <a href="contact.php" class="btn btn--outline">Send Another Message</a>
            <a href="rooms.php" class="btn btn--primary">Explore Rooms</a>
          </div>
        <?php else: ?>
          <h2 style="font-size: 1.95rem; margin-bottom: 6px;">Send Us Your Details</h2>
          <p style="font-size: 0.92rem; margin-bottom: 22px;">Fields marked with <span style="color: var(--burgundy);">*</span> are required.</p>

          <?php if (!empty($errors)): ?>
            <div class="notice notice--error">
              <span class="notice__icon">!</span>
              <div class="notice__body">
                <strong>Please check the following:</strong>
                <ul class="notice__list">
                  <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            </div>
          <?php endif; ?>

          <form action="contact.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-grid">
              <div class="form-group">
                <label for="c-name" class="form-label">Full Name <span class="req">*</span></label>
                <input id="c-name" type="text" name="full_name" class="form-control" value="<?= e($fullName) ?>" placeholder="e.g. Kavya Raman" required>
              </div>

              <div class="form-group">
                <label for="c-email" class="form-label">Email Address <span class="req">*</span></label>
                <input id="c-email" type="email" name="email" class="form-control" value="<?= e($email) ?>" placeholder="kavya@example.com" required>
              </div>

              <div class="form-group">
                <label for="c-phone" class="form-label">Phone Number</label>
                <input id="c-phone" type="tel" name="phone" class="form-control" value="<?= e($phone) ?>" placeholder="+91 98401 23456">
              </div>

              <div class="form-group">
                <label for="c-type" class="form-label">Inquiry Type</label>
                <select id="c-type" name="inquiry_type" class="form-control">
                  <?php foreach ($inquiryOptions as $opt): ?>
                    <option value="<?= e($opt) ?>" <?= $inquiryType === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group form-group--full">
                <span class="form-label">Preferred Contact Method</span>
                <div class="radio-group">
                  <label class="radio-chip">
                    <input type="radio" name="preferred_contact" value="email" <?= $preferredContact === 'email' ? 'checked' : '' ?>>
                    Email Reply
                  </label>
                  <label class="radio-chip">
                    <input type="radio" name="preferred_contact" value="phone" <?= $preferredContact === 'phone' ? 'checked' : '' ?>>
                    Phone Callback
                  </label>
                </div>
              </div>

              <div class="form-group form-group--full">
                <label for="c-room" class="form-label">Preferred Room or Suite (Optional)</label>
                <select id="c-room" name="preferred_room" class="form-control">
                  <option value="">Not decided yet</option>
                  <?php foreach ($rooms as $r): ?>
                    <option value="<?= e($r['name']) ?>" <?= strcasecmp($preferredRoom, $r['name']) === 0 ? 'selected' : '' ?>>
                      <?= e($r['name']) ?> (<?= format_price((float) $r['price_per_night']) ?>/night)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group">
                <label for="c-checkin" class="form-label">Planned Check-In (Optional)</label>
                <input id="c-checkin" type="date" name="check_in" class="form-control" value="<?= e($checkIn) ?>">
              </div>

              <div class="form-group">
                <label for="c-checkout" class="form-label">Planned Check-Out (Optional)</label>
                <input id="c-checkout" type="date" name="check_out" class="form-control" value="<?= e($checkOut) ?>">
              </div>

              <div class="form-group form-group--full">
                <label for="c-subject" class="form-label">Subject <span class="req">*</span></label>
                <input id="c-subject" type="text" name="subject" class="form-control" value="<?= e($subject) ?>" placeholder="How may we help with your stay?" required>
              </div>

              <div class="form-group form-group--full">
                <label for="c-message" class="form-label">Your Message <span class="req">*</span></label>
                <textarea id="c-message" name="message" class="form-control" placeholder="Share any details about your visit, timing, or special requests..." required><?= e($message) ?></textarea>
              </div>
            </div>

            <div style="margin-top: 22px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
              <button type="submit" class="btn btn--primary btn--lg">Send Message</button>
              <span style="font-size: 0.82rem; color: var(--charcoal-subtle);">Typical response within 2–4 hours</span>
            </div>
          </form>
        <?php endif; ?>
      </div>

      <!-- Hotel Information Sidebar -->
      <aside style="display: flex; flex-direction: column; gap: 24px;">
        <div class="card">
          <h3 style="font-size: 1.55rem; margin-bottom: 10px;">Hotel Details</h3>
          <ul class="info-list">
            <li>
              <span class="info-list__label">Address</span>
              <span class="info-list__value"><?= e(SITE_ADDRESS) ?></span>
            </li>
            <li>
              <span class="info-list__label">Reservations Desk</span>
              <a href="tel:<?= e(preg_replace('/[^+\d]/', '', SITE_PHONE)) ?>" class="info-list__value"><?= e(SITE_PHONE) ?></a>
            </li>
            <li>
              <span class="info-list__label">Email</span>
              <a href="mailto:<?= e(SITE_EMAIL) ?>" class="info-list__value"><?= e(SITE_EMAIL) ?></a>
            </li>
            <li>
              <span class="info-list__label">Front Desk Hours</span>
              <span class="info-list__value">Open 24 hours daily</span>
            </li>
            <li>
              <span class="info-list__label">Check-In / Check-Out</span>
              <span class="info-list__value">3:00 PM arrival &middot; 11:00 AM departure</span>
            </li>
          </ul>
        </div>

        <div class="card" style="background-color: var(--blush-mist); border-color: #E8D5DA;">
          <span class="eyebrow">Direct Booking Care</span>
          <h3 style="font-size: 1.45rem; margin-bottom: 8px;">Ready to reserve your dates?</h3>
          <p style="font-size: 0.88rem; margin-bottom: 16px;">Check real-time availability across our Classic, Deluxe, Suite, and Penthouse tiers.</p>
          <a href="booking.php" class="btn btn--primary btn--sm">Go to Reservations</a>
        </div>
      </aside>
    </div>
  </div>
</section>

<!-- FAQ Section -->
<section class="section section--bordered" id="faq">
  <div class="container" style="max-width: 820px;">
    <div class="section-header section-header--center">
      <div class="section-header__copy">
        <span class="eyebrow">Helpful Answers</span>
        <h2>Frequently Asked Questions</h2>
      </div>
    </div>

    <div class="faq-list">
      <div class="faq-item is-open">
        <button type="button" class="faq-question" aria-expanded="true">
          <span>Can I request early check-in or late check-out?</span>
          <span class="faq-plus" aria-hidden="true">+</span>
        </button>
        <div class="faq-answer">
          Yes — include your arrival or departure time in the form above or inside the reservation notes. We accommodate early check-in and late check-out whenever room availability permits.
        </div>
      </div>

      <div class="faq-item">
        <button type="button" class="faq-question" aria-expanded="false">
          <span>What is your cancellation policy?</span>
          <span class="faq-plus" aria-hidden="true">+</span>
        </button>
        <div class="faq-answer">
          Reservations may be modified or cancelled without charge up to 48 hours before your scheduled 3:00 PM check-in time.
        </div>
      </div>

      <div class="faq-item">
        <button type="button" class="faq-question" aria-expanded="false">
          <span>Is breakfast included in the nightly rate?</span>
          <span class="faq-plus" aria-hidden="true">+</span>
        </button>
        <div class="faq-answer">
          Artisan morning breakfast is included with our Deluxe, Suite, and Penthouse tiers. Guests in Classic Cream Queen rooms may add breakfast upon arrival.
        </div>
      </div>

      <div class="faq-item">
        <button type="button" class="faq-question" aria-expanded="false">
          <span>Do you arrange private airport transfers?</span>
          <span class="faq-plus" aria-hidden="true">+</span>
        </button>
        <div class="faq-answer">
          Absolutely. Select &ldquo;Airport Transfer &amp; Concierge&rdquo; as your inquiry type above with your flight details, and our team will confirm your driver.
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
