-- =============================================================================
-- Villa Kaveri — Online Hotel Booking In PHP
-- MySQL Database Schema & Seed Data
-- =============================================================================
-- Instructions:
--   1. Create a MySQL database (for example: `villa_kaveri_hotel`).
--   2. Import this file via phpMyAdmin, MySQL Workbench, or CLI:
--        mysql -u YOUR_DB_USERNAME -p YOUR_DB_NAME < database/schema.sql
--   3. Update the placeholder credentials in `config/database.php`.
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `villa_kaveri_hotel`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `villa_kaveri_hotel`;

-- -----------------------------------------------------------------------------
-- Rooms & Suites Table
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rooms` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(100) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `tier` ENUM('Classic', 'Deluxe', 'Suite', 'Penthouse') NOT NULL DEFAULT 'Classic',
  `tagline` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `price_per_night` DECIMAL(10, 2) NOT NULL,
  `max_guests` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `size_sqm` SMALLINT UNSIGNED NOT NULL DEFAULT 28,
  `bed_type` VARCHAR(80) NOT NULL,
  `view_type` VARCHAR(80) NOT NULL,
  `total_units` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `image_path` VARCHAR(255) NOT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rooms_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Amenities Master Table
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `amenities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `category` VARCHAR(60) NOT NULL DEFAULT 'Comfort',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_amenities_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Room <-> Amenity Mapping Table
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `room_amenities` (
  `room_id` INT UNSIGNED NOT NULL,
  `amenity_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`room_id`, `amenity_id`),
  CONSTRAINT `fk_ra_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ra_amenity` FOREIGN KEY (`amenity_id`) REFERENCES `amenities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Bookings Table
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_code` VARCHAR(24) NOT NULL,
  `room_id` INT UNSIGNED NOT NULL,
  `guest_name` VARCHAR(120) NOT NULL,
  `guest_email` VARCHAR(160) NOT NULL,
  `guest_phone` VARCHAR(40) NOT NULL,
  `check_in` DATE NOT NULL,
  `check_out` DATE NOT NULL,
  `nights` SMALLINT UNSIGNED NOT NULL,
  `adults` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `children` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `nightly_rate` DECIMAL(10, 2) NOT NULL,
  `subtotal` DECIMAL(10, 2) NOT NULL,
  `tax_amount` DECIMAL(10, 2) NOT NULL,
  `total_amount` DECIMAL(10, 2) NOT NULL,
  `special_requests` TEXT NULL,
  `status` ENUM('pending', 'confirmed', 'cancelled') NOT NULL DEFAULT 'confirmed',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_bookings_reference` (`reference_code`),
  KEY `idx_bookings_room_dates` (`room_id`, `check_in`, `check_out`, `status`),
  KEY `idx_bookings_email` (`guest_email`),
  CONSTRAINT `fk_bookings_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Contact Messages Table (Dedicated Contact Page)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(40) NULL,
  `inquiry_type` VARCHAR(80) NOT NULL DEFAULT 'General Inquiry',
  `preferred_contact` ENUM('email', 'phone') NOT NULL DEFAULT 'email',
  `preferred_room` VARCHAR(120) NULL,
  `check_in` DATE NULL,
  `check_out` DATE NULL,
  `subject` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('new', 'in_progress', 'resolved') NOT NULL DEFAULT 'new',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_status` (`status`),
  KEY `idx_contact_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Seed Amenities
-- -----------------------------------------------------------------------------
INSERT IGNORE INTO `amenities` (`id`, `name`, `category`) VALUES
  (1, 'Complimentary High-Speed Wi-Fi', 'Connectivity'),
  (2, 'Organic Cotton Linens', 'Comfort'),
  (3, 'Rain Shower & Botanical Bath', 'Bath'),
  (4, 'Artisan Morning Breakfast', 'Dining'),
  (5, 'Espresso & Loose-Leaf Tea Bar', 'Dining'),
  (6, 'Climate Control & Air Purifier', 'Comfort'),
  (7, 'Dedicated Writing Desk', 'Work'),
  (8, 'In-Room Digital Safe', 'Security'),
  (9, 'Private Courtyard Access', 'Space'),
  (10, 'Deep Soaking Limestone Tub', 'Bath'),
  (11, 'Furnished Private Terrace', 'Space'),
  (12, 'Separate Sitting Lounge', 'Space'),
  (13, 'Curated Wine & Aperitif Cabinet', 'Dining'),
  (14, 'Evening Turndown Service', 'Service'),
  (15, 'Private Conservatory Alcove', 'Space'),
  (16, 'Priority Airport Transfer', 'Service');

-- -----------------------------------------------------------------------------
-- Seed Rooms & Suites
-- -----------------------------------------------------------------------------
INSERT IGNORE INTO `rooms`
  (`id`, `slug`, `name`, `tier`, `tagline`, `description`, `price_per_night`, `max_guests`, `size_sqm`, `bed_type`, `view_type`, `total_units`, `image_path`, `is_featured`, `sort_order`)
VALUES
  (
    1,
    'classic-cream-queen',
    'Classic Cream Queen',
    'Classic',
    'Quiet morning light, limewashed walls, and restorative calm.',
    'Thoughtfully proportioned for solo travelers or couples, our Classic Cream Queen balances soft warm plaster tones with crisp white organic bedding and custom pale oak millwork. An arched alcove frames a bespoke reading lamp and ceramic tea service for slow, unhurried mornings.',
    4500.00, 2, 28, '1 Queen Bed', 'Quiet Inner Lane', 5, 'assets/images/room-classic-queen.jpg', 1, 1
  ),
  (
    2,
    'garden-courtyard-king',
    'Garden Courtyard King',
    'Deluxe',
    'French doors opening onto olive trees and pale limestone.',
    'Set along the sheltered courtyard wing, the Garden Courtyard King invites gentle daylight and botanical serenity indoors. Step out to your quiet stone terrace for morning coffee, or unwind beneath high ceilings accented with woven taupe linen and botanical bath amenities.',
    6200.00, 2, 36, '1 King Bed', 'Olive Courtyard', 4, 'assets/images/room-garden-king.jpg', 1, 2
  ),
  (
    3,
    'terrace-junior-suite',
    'Terrace Junior Suite',
    'Suite',
    'Airy open-plan suite with sunlit balcony and reading nook.',
    'Generously designed with a distinct lounge corner, the Terrace Junior Suite pairs effortless comfort with soft architectural warmth. Muted burgundy wool throws complement the cream linen headboard, while a private furnished terrace overlooks the quiet rooftops.',
    8500.00, 3, 46, '1 King Bed + Daybed', 'Garden & Rooftop', 3, 'assets/images/room-terrace-suite.jpg', 1, 3
  ),
  (
    4,
    'blush-mist-loft',
    'Blush Mist Loft',
    'Deluxe',
    'Top-floor sloped ceilings with minimalist studio proportions.',
    'Inspired by calm European artist residences, the Blush Mist Loft features vaulted plaster ceilings, filtered northern light, and soft blush-taupe upholstery. A tailored oak desk and quiet acoustics make it equally welcoming for extended creative stays or restful weekend escapes.',
    7400.00, 2, 42, '1 King Bed', 'Skyline & Courtyard', 3, 'assets/images/room-blush-loft.jpg', 0, 4
  ),
  (
    5,
    'burgundy-salon-suite',
    'Burgundy Salon Suite',
    'Suite',
    'Signature residence with parlor lounge and limestone fireplace.',
    'Our signature suite pairs a tranquil bedroom with an intimate parlor anchored by a muted wine velvet loveseat and sculpted plaster fireplace. Guests enjoy a deep soaking tub, curated aperitif cabinet, and unhurried evening turndown service.',
    11500.00, 4, 62, '1 King Bed + Sofa Bed', 'Historic Square', 2, 'assets/images/room-burgundy-salon.jpg', 1, 5
  ),
  (
    6,
    'penthouse-conservatory',
    'Penthouse Conservatory',
    'Penthouse',
    'Panoramic arched windows and private sunlit botanical alcove.',
    'Occupying the quietest crown of Villa Kaveri, the Penthouse Conservatory wraps natural daylight across pale limestone floors and bespoke linen furnishings. Includes priority airport transfer, private terrace dining setup, and full concierge curation throughout your stay.',
    18500.00, 4, 88, '1 Emperor King + Lounge', 'Panoramic City & Garden', 1, 'assets/images/room-penthouse.jpg', 0, 6
  );

-- -----------------------------------------------------------------------------
-- Map Amenities to Rooms
-- -----------------------------------------------------------------------------
INSERT IGNORE INTO `room_amenities` (`room_id`, `amenity_id`) VALUES
  -- Classic Cream Queen
  (1, 1), (1, 2), (1, 3), (1, 5), (1, 6), (1, 8),
  -- Garden Courtyard King
  (2, 1), (2, 2), (2, 3), (2, 4), (2, 5), (2, 6), (2, 8), (2, 9),
  -- Terrace Junior Suite
  (3, 1), (3, 2), (3, 3), (3, 4), (3, 5), (3, 6), (3, 7), (3, 8), (3, 11), (3, 12),
  -- Blush Mist Loft
  (4, 1), (4, 2), (4, 3), (4, 4), (4, 5), (4, 6), (4, 7), (4, 8), (4, 14),
  -- Burgundy Salon Suite
  (5, 1), (5, 2), (5, 3), (5, 4), (5, 5), (5, 6), (5, 7), (5, 8), (5, 10), (5, 12), (5, 13), (5, 14),
  -- Penthouse Conservatory
  (6, 1), (6, 2), (6, 3), (6, 4), (6, 5), (6, 6), (6, 7), (6, 8), (6, 10), (6, 11), (6, 12), (6, 13), (6, 14), (6, 15), (6, 16);
