<?php
/**
 * JSON Endpoint: Check Room Availability
 * Example: api/availability.php?check_in=2026-12-28&check_out=2026-12-30&guests=2
 */

require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=UTF-8');

$checkIn = trim($_GET['check_in'] ?? '');
$checkOut = trim($_GET['check_out'] ?? '');
$guests = max(1, (int) ($_GET['guests'] ?? 1));

$nights = calculate_nights($checkIn, $checkOut);
if ($nights <= 0) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'error' => 'Please provide valid check_in and check_out dates (YYYY-MM-DD).',
    ]);
    exit;
}

$rooms = fetch_rooms($checkIn, $checkOut);
$results = [];

foreach ($rooms as $room) {
    if ($room['max_guests'] < $guests) {
        continue;
    }
    $totals = compute_stay_totals((float) $room['price_per_night'], $nights);
    $results[] = [
        'id' => $room['id'],
        'slug' => $room['slug'],
        'name' => $room['name'],
        'tier' => $room['tier'],
        'max_guests' => $room['max_guests'],
        'available_units' => $room['available_units'],
        'price_per_night' => $totals['nightly_rate'],
        'nights' => $totals['nights'],
        'total_with_tax' => $totals['total'],
    ];
}

echo json_encode([
    'ok' => true,
    'database_connected' => get_db_connection() !== null,
    'check_in' => $checkIn,
    'check_out' => $checkOut,
    'nights' => $nights,
    'guests' => $guests,
    'rooms' => $results,
]);
