<?php
/**
 * Shared helpers for Villa Kaveri
 */

require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Safely escape HTML output.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Format an amount using Indian digit grouping (e.g. 1,15,000).
 */
function format_inr_number(float $amount, int $decimals = 0): string
{
    $negative = $amount < 0;
    $amount = abs($amount);
    $formatted = number_format($amount, $decimals, '.', '');
    $parts = explode('.', $formatted);
    $intPart = $parts[0];
    $decPart = isset($parts[1]) ? '.' . $parts[1] : '';

    if (strlen($intPart) > 3) {
        $last3 = substr($intPart, -3);
        $rest = substr($intPart, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        $intPart = $rest . ',' . $last3;
    }

    return ($negative ? '-' : '') . $intPart . $decPart;
}

/**
 * Format currency consistently in Indian Rupees.
 */
function format_price(float $amount): string
{
    return '₹' . format_inr_number($amount, 0);
}

/**
 * Format currency with two decimal places in Indian Rupees.
 */
function format_price_exact(float $amount): string
{
    return '₹' . format_inr_number($amount, 2);
}

/**
 * Return or generate the session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify submitted CSRF token.
 */
function verify_csrf(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Validate YYYY-MM-DD date string strictly.
 */
function is_valid_date(?string $date): bool
{
    if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

/**
 * Calculate nights between two valid dates.
 */
function calculate_nights(string $checkIn, string $checkOut): int
{
    if (!is_valid_date($checkIn) || !is_valid_date($checkOut)) {
        return 0;
    }
    $in = new DateTimeImmutable($checkIn);
    $out = new DateTimeImmutable($checkOut);
    if ($out <= $in) {
        return 0;
    }
    return (int) $in->diff($out)->days;
}

/**
 * Load all rooms (from MySQL if connected, otherwise fallback sample data).
 * Optionally annotates each room with `available_units` when dates are given.
 */
function fetch_rooms(?string $checkIn = null, ?string $checkOut = null): array
{
    $pdo = get_db_connection();

    if ($pdo === null) {
        $rooms = require __DIR__ . '/../data/sample_rooms.php';
        foreach ($rooms as &$room) {
            $room['available_units'] = (int) $room['total_units'];
        }
        return $rooms;
    }

    $stmt = $pdo->query('SELECT * FROM rooms ORDER BY sort_order ASC, id ASC');
    $rooms = $stmt->fetchAll();

    // Load amenities map
    $amenityStmt = $pdo->query(
        'SELECT ra.room_id, a.name
         FROM room_amenities ra
         INNER JOIN amenities a ON a.id = ra.amenity_id
         ORDER BY a.id ASC'
    );
    $amenityMap = [];
    foreach ($amenityStmt->fetchAll() as $row) {
        $amenityMap[(int) $row['room_id']][] = $row['name'];
    }

    foreach ($rooms as &$room) {
        $room['id'] = (int) $room['id'];
        $room['price_per_night'] = (float) $room['price_per_night'];
        $room['max_guests'] = (int) $room['max_guests'];
        $room['size_sqm'] = (int) $room['size_sqm'];
        $room['total_units'] = (int) $room['total_units'];
        $room['is_featured'] = (int) $room['is_featured'];
        $room['amenities'] = $amenityMap[$room['id']] ?? [];
        $room['available_units'] = ($checkIn && $checkOut && calculate_nights($checkIn, $checkOut) > 0)
            ? get_room_available_units($room['id'], $room['total_units'], $checkIn, $checkOut)
            : $room['total_units'];
    }

    return $rooms;
}

/**
 * Fetch a single room by slug or numeric ID.
 */
function fetch_room(?string $slug = null, ?int $id = null): ?array
{
    $rooms = fetch_rooms();
    foreach ($rooms as $room) {
        if ($slug !== null && $room['slug'] === $slug) {
            return $room;
        }
        if ($id !== null && (int) $room['id'] === $id) {
            return $room;
        }
    }
    return null;
}

/**
 * Count how many units of a room remain available for the requested range.
 */
function get_room_available_units(int $roomId, int $totalUnits, string $checkIn, string $checkOut): int
{
    $pdo = get_db_connection();
    if ($pdo === null) {
        return $totalUnits;
    }

    $sql = "SELECT COUNT(*) FROM bookings
            WHERE room_id = :room_id
              AND status IN ('pending', 'confirmed')
              AND check_in < :check_out
              AND check_out > :check_in";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':room_id'   => $roomId,
        ':check_in'  => $checkIn,
        ':check_out' => $checkOut,
    ]);
    $booked = (int) $stmt->fetchColumn();

    return max(0, $totalUnits - $booked);
}

/**
 * Generate a pleasant unique-looking booking reference code.
 */
function generate_booking_reference(): string
{
    $year = date('Y');
    $rand = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    return "VK-{$year}-{$rand}";
}

/**
 * Compute price breakdown for a room stay.
 */
function compute_stay_totals(float $nightlyRate, int $nights): array
{
    $subtotal = round($nightlyRate * $nights, 2);
    $tax = round($subtotal * TAX_RATE, 2);
    $total = round($subtotal + $tax, 2);

    return [
        'nightly_rate' => $nightlyRate,
        'nights'       => $nights,
        'subtotal'     => $subtotal,
        'tax'          => $tax,
        'total'        => $total,
    ];
}

/**
 * Determine active navigation state.
 */
function is_active_page(string $page): string
{
    $current = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    if ($page === 'rooms.php' && $current === 'room.php') {
        return 'is-active';
    }
    return $current === $page ? 'is-active' : '';
}

/**
 * Compute default check-in (tomorrow) and check-out (+3 days) dates.
 */
function default_stay_dates(): array
{
    $in = (new DateTimeImmutable('today'))->modify('+1 day')->format('Y-m-d');
    $out = (new DateTimeImmutable('today'))->modify('+4 days')->format('Y-m-d');
    return [$in, $out];
}
