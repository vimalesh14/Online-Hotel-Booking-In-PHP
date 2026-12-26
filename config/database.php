<?php
/**
 * Villa Kaveri — Database Configuration (MySQL via PDO)
 * -----------------------------------------------------------------------------
 * Replace the placeholder values below with your actual MySQL credentials.
 * After updating these values, import `database/schema.sql` into your database.
 *
 * Until real credentials are supplied, the site gracefully uses sample catalog
 * data (`data/sample_rooms.php`) so the layout and UI remain previewable.
 */

define('DB_HOST', '127.0.0.1');          // Local XAMPP MySQL host
define('DB_PORT', getenv('DB_PORT') ?: '3306'); // Standard MySQL port (override via DB_PORT env var)
define('DB_NAME', 'villa_kaveri_hotel'); // Created by database/schema.sql
define('DB_USER', 'root');               // Default XAMPP MySQL user
define('DB_PASS', '');                   // Empty by default in XAMPP
define('DB_CHARSET', 'utf8mb4');

// Site configuration
define('SITE_NAME', 'Villa Kaveri');
define('SITE_TAGLINE', 'A quiet Tamil Nadu sanctuary for unhurried stays');
define('SITE_EMAIL', 'reservations@villakaveri.example');
define('SITE_PHONE', '+91 4362 550 194');
define('SITE_ADDRESS', '18 Bharathiar Road, Thanjavur, Tamil Nadu 613001');
define('TAX_RATE', 0.12); // 12% GST

/**
 * Returns true if the user has not yet replaced the placeholder DB values.
 */
function db_uses_placeholders(): bool
{
    $placeholders = [
        'YOUR_DB_HOST',
        'YOUR_DB_NAME',
        'YOUR_DB_USERNAME',
        'YOUR_DB_PASSWORD',
    ];

    return in_array(DB_HOST, $placeholders, true)
        || in_array(DB_NAME, $placeholders, true)
        || in_array(DB_USER, $placeholders, true)
        || in_array(DB_PASS, $placeholders, true);
}

/**
 * Returns a shared PDO connection, or null if credentials are placeholders or
 * the database is temporarily unreachable.
 */
function get_db_connection(): ?PDO
{
    static $pdo = false;

    if ($pdo !== false) {
        return $pdo;
    }

    if (db_uses_placeholders()) {
        $pdo = null;
        return null;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('[Villa Kaveri DB] Connection failed: ' . $e->getMessage());
        $pdo = null;
    }

    return $pdo;
}
