<?php
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Rooms & Suites — ' . SITE_NAME;

[$defaultCheckIn, $defaultCheckOut] = default_stay_dates();
$checkIn = isset($_GET['check_in']) && is_valid_date($_GET['check_in']) ? $_GET['check_in'] : $defaultCheckIn;
$checkOut = isset($_GET['check_out']) && is_valid_date($_GET['check_out']) ? $_GET['check_out'] : $defaultCheckOut;
$nights = calculate_nights($checkIn, $checkOut);
if ($nights <= 0) {
    $checkIn = $defaultCheckIn;
    $checkOut = $defaultCheckOut;
    $nights = calculate_nights($checkIn, $checkOut);
}

$guests = max(1, min(6, (int) ($_GET['guests'] ?? 2)));
$selectedTier = trim($_GET['tier'] ?? '');
$maxPrice = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float) $_GET['max_price'] : null;

$allRooms = fetch_rooms($checkIn, $checkOut);

$filteredRooms = array_values(array_filter($allRooms, function ($room) use ($guests, $selectedTier, $maxPrice) {
    if ($room['max_guests'] < $guests) {
        return false;
    }
    if ($selectedTier !== '' && strcasecmp($room['tier'], $selectedTier) !== 0) {
        return false;
    }
    if ($maxPrice !== null && (float) $room['price_per_night'] > $maxPrice) {
        return false;
    }
    return true;
}));

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Accommodations</span>
    <h1>Rooms &amp; Suites</h1>
    <p>
      Showing availability for <strong><?= (int) $nights ?> <?= $nights === 1 ? 'night' : 'nights' ?></strong>
      (<?= e(date('M j', strtotime($checkIn))) ?> – <?= e(date('M j, Y', strtotime($checkOut))) ?>)
      for up to <strong><?= (int) $guests ?> <?= $guests === 1 ? 'guest' : 'guests' ?></strong>.
    </p>
  </div>
</section>

<section class="section section--tight">
  <div class="container">
    <!-- Filter Bar -->
    <form action="rooms.php" method="GET" class="filter-panel">
      <div class="form-group">
        <label for="f-checkin" class="form-label">Check-In</label>
        <input id="f-checkin" type="date" name="check_in" class="form-control" value="<?= e($checkIn) ?>">
      </div>
      <div class="form-group">
        <label for="f-checkout" class="form-label">Check-Out</label>
        <input id="f-checkout" type="date" name="check_out" class="form-control" value="<?= e($checkOut) ?>">
      </div>
      <div class="form-group">
        <label for="f-guests" class="form-label">Guests</label>
        <select id="f-guests" name="guests" class="form-control">
          <?php for ($g = 1; $g <= 4; $g++): ?>
            <option value="<?= $g ?>" <?= $guests === $g ? 'selected' : '' ?>><?= $g ?> <?= $g === 1 ? 'Guest' : 'Guests' ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="f-tier" class="form-label">Room Tier</label>
        <select id="f-tier" name="tier" class="form-control">
          <option value="">All Tiers</option>
          <?php foreach (['Classic', 'Deluxe', 'Suite', 'Penthouse'] as $tier): ?>
            <option value="<?= e($tier) ?>" <?= strcasecmp($selectedTier, $tier) === 0 ? 'selected' : '' ?>><?= e($tier) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display: flex; gap: 8px;">
        <button type="submit" class="btn btn--primary">Filter</button>
        <a href="rooms.php" class="btn btn--outline">Reset</a>
      </div>
    </form>

    <?php if (empty($filteredRooms)): ?>
      <div class="notice">
        <span class="notice__icon">i</span>
        <div class="notice__body">
          <strong>No rooms match these filters.</strong>
          <p>Try lowering the guest count or selecting &ldquo;All Tiers&rdquo; to view every available suite.</p>
        </div>
      </div>
    <?php else: ?>
      <div class="rooms-grid">
        <?php foreach ($filteredRooms as $room): ?>
          <?php $available = (int) ($room['available_units'] ?? $room['total_units']); ?>
          <article class="room-card">
            <div class="room-card__media">
              <img src="<?= e($room['image_path']) ?>" alt="<?= e($room['name']) ?>">
              <span class="room-card__badge"><?= e($room['tier']) ?></span>
            </div>
            <div class="room-card__body">
              <h2 class="room-card__title"><?= e($room['name']) ?></h2>
              <p class="room-card__tagline"><?= e($room['tagline']) ?></p>

              <div class="room-card__specs">
                <span><?= (int) $room['size_sqm'] ?> m&sup2;</span>
                <span>&middot;</span>
                <span>Max <?= (int) $room['max_guests'] ?></span>
                <span>&middot;</span>
                <span><?= e($room['view_type']) ?></span>
              </div>

              <div class="room-card__amenities">
                <?php foreach (array_slice($room['amenities'], 0, 3) as $amenity): ?>
                  <span class="pill"><?= e($amenity) ?></span>
                <?php endforeach; ?>
                <?php if ($available > 0 && $available <= 2): ?>
                  <span class="pill pill--tint"><?= $available ?> left</span>
                <?php elseif ($available === 0): ?>
                  <span class="pill pill--tint">Fully booked</span>
                <?php endif; ?>
              </div>

              <div class="room-card__footer">
                <div class="price">
                  <span class="price__amount"><?= format_price((float) $room['price_per_night']) ?></span>
                  <span class="price__unit">/ night</span>
                </div>
                <div class="room-card__actions">
                  <a href="room.php?slug=<?= urlencode($room['slug']) ?>&amp;check_in=<?= urlencode($checkIn) ?>&amp;check_out=<?= urlencode($checkOut) ?>" class="btn btn--outline btn--sm">Details</a>
                  <?php if ($available > 0): ?>
                    <a href="booking.php?room=<?= urlencode($room['slug']) ?>&amp;check_in=<?= urlencode($checkIn) ?>&amp;check_out=<?= urlencode($checkOut) ?>&amp;guests=<?= $guests ?>" class="btn btn--primary btn--sm">Book Now</a>
                  <?php else: ?>
                    <a href="contact.php?room=<?= urlencode($room['name']) ?>" class="btn btn--soft btn--sm">Inquire</a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- Room Tier Comparison Table (Hover highlights in Pale Blush Mist #F5ECEE) -->
<section class="section section--bordered" id="compare">
  <div class="container">
    <div class="section-header">
      <div class="section-header__copy">
        <span class="eyebrow">At a Glance</span>
        <h2>Compare Room Tiers</h2>
        <p>Hover across any row to softly highlight a suite and compare space, occupancy, and nightly rates.</p>
      </div>
    </div>

    <div class="table-wrap">
      <table class="comparison-table">
        <thead>
          <tr>
            <th>Room / Suite</th>
            <th>Tier</th>
            <th>Space</th>
            <th>Bed Configuration</th>
            <th>Guests</th>
            <th>View</th>
            <th>Nightly Rate</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($allRooms as $room): ?>
            <tr>
              <td class="room-name-cell">
                <a href="room.php?slug=<?= urlencode($room['slug']) ?>"><?= e($room['name']) ?></a>
              </td>
              <td><span class="pill"><?= e($room['tier']) ?></span></td>
              <td><?= (int) $room['size_sqm'] ?> m&sup2;</td>
              <td><?= e($room['bed_type']) ?></td>
              <td>Up to <?= (int) $room['max_guests'] ?></td>
              <td><?= e($room['view_type']) ?></td>
              <td><strong><?= format_price((float) $room['price_per_night']) ?></strong></td>
              <td>
                <a href="booking.php?room=<?= urlencode($room['slug']) ?>&amp;check_in=<?= urlencode($checkIn) ?>&amp;check_out=<?= urlencode($checkOut) ?>" class="btn btn--soft btn--sm">Book Now</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
