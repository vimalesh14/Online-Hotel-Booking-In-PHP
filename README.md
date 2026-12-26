# Villa Kaveri — Online Hotel Booking In PHP

A calm, subtle, and responsive boutique hotel booking website built with **HTML, CSS, JavaScript, PHP, and MySQL / MariaDB**.

## Architecture Diagram

```mermaid
flowchart TB
    subgraph Client["Client Layer (Browser)"]
        UI["HTML5 / CSS3 (style.css)"]
        JS["Vanilla JS (main.js & calendar.js)"]
    end

    subgraph WebServer["PHP Web Server (Apache / PHP Built-in Server)"]
        subgraph Pages["Page Controllers"]
            IDX["index.php (Home & Search)"]
            RMS["rooms.php (Catalog & Comparison)"]
            RM["room.php (Room Details)"]
            BK["booking.php (Reserve & Lookup)"]
            CT["contact.php (Contact & FAQ)"]
        end

        subgraph API["JSON API Endpoint"]
            AV["api/availability.php"]
        end

        subgraph Core["Shared Includes & Configuration"]
            HDR["includes/header.php & footer.php"]
            HLP["includes/helpers.php<br/>(CSRF, INR formatting, pricing, queries)"]
            CFG["config/database.php<br/>(PDO MySQL Connection)"]
        end

        FALLBACK["data/sample_rooms.php<br/>(Preview Mode Fallback)"]
    end

    subgraph DB["Database Layer (MySQL / MariaDB: villa_kaveri_hotel)"]
        T_ROOMS[("rooms")]
        T_AMEN[("amenities")]
        T_RA[("room_amenities")]
        T_BOOK[("bookings")]
        T_MSG[("contact_messages")]
    end

    UI <--> Pages
    JS -->|"GET check_in, check_out, guests"| AV
    JS -.->|"Interactive date picker & live price"| UI

    Pages --> HDR
    Pages --> HLP
    AV --> HLP
    HLP --> CFG

    CFG -->|"PDO (connected)"| DB
    CFG -.->|"Fallback when placeholders<br/>or DB unreachable"| FALLBACK

    T_ROOMS --- T_RA
    T_AMEN --- T_RA
    T_ROOMS --- T_BOOK
```

### Booking & Availability Sequence

```mermaid
sequenceDiagram
    actor Guest
    participant Browser as Browser (JS Calendar)
    participant API as api/availability.php
    participant Booking as booking.php
    participant Helpers as includes/helpers.php
    participant DB as MySQL / MariaDB

    Guest->>Browser: Select check-in/out dates & guests
    Browser->>API: GET ?check_in&check_out&guests
    API->>Helpers: fetch_rooms(checkIn, checkOut)
    Helpers->>DB: Query rooms, amenities & overlapping bookings
    DB-->>Helpers: Room units & active booking counts
    Helpers-->>API: Available units & 12% GST totals
    API-->>Browser: JSON availability & pricing

    Guest->>Booking: Submit reservation form (with CSRF token)
    Booking->>Helpers: Verify CSRF, validate dates & compute totals
    Helpers->>DB: INSERT INTO bookings (reference VK-YYYY-XXXXX)
    DB-->>Booking: Booking persisted
    Booking-->>Guest: Render confirmation receipt
```

### Database Schema (ER Diagram)

```mermaid
erDiagram
    rooms ||--o{ room_amenities : has
    amenities ||--o{ room_amenities : mapped_to
    rooms ||--o{ bookings : receives

    rooms {
        int id PK
        varchar slug UK
        varchar name
        enum tier "Classic | Deluxe | Suite | Penthouse"
        decimal price_per_night
        tinyint max_guests
        smallint size_sqm
        tinyint total_units
        tinyint is_featured
    }

    amenities {
        int id PK
        varchar name UK
        varchar category
    }

    room_amenities {
        int room_id PK,FK
        int amenity_id PK,FK
    }

    bookings {
        int id PK
        varchar reference_code UK
        int room_id FK
        varchar guest_name
        varchar guest_email
        date check_in
        date check_out
        smallint nights
        decimal subtotal
        decimal tax_amount
        decimal total_amount
        enum status "pending | confirmed | cancelled"
    }

    contact_messages {
        int id PK
        varchar full_name
        varchar email
        varchar inquiry_type
        enum preferred_contact "email | phone"
        varchar preferred_room
        varchar subject
        text message
        enum status "new | in_progress | resolved"
    }
```

## Color Palette

| Role | Color Name | Hex |
| --- | --- | --- |
| Main Background | Soft Warm Cream | `#FAF8F6` |
| Card & Search Bar Surface | Pure White | `#FFFFFF` |
| Subtle Primary Burgundy | Muted Wine | `#7E3B4D` |
| Soft Tint (Hover / Highlights) | Pale Blush Mist | `#F5ECEE` |
| Secondary Neutral / Borders | Warm Taupe | `#E6E0DA` |
| Text | Soft Charcoal | `#2E2A2B` |

## Pages Included

- **`index.php`** — Home page with hero banner, floating availability search bar, interactive date-range calendar, featured rooms, hospitality highlights, guest notes, and call-to-action.
- **`rooms.php`** — Complete room catalog with date/guest/tier filters, live availability indicator, and a **Compare Room Tiers** table with soft `#F5ECEE` row hover highlights.
- **`room.php`** — Individual room detail page with photo, specifications, amenities separated by `#E6E0DA` dividers, and a sticky reservation card with live price breakdown.
- **`booking.php`** — Dedicated reservation page with room tier cards (highlighting the selected tier in `#F5ECEE`), interactive check-in/out calendar, live tax (12% GST) & total calculator, CSRF-protected MySQL persistence, confirmation receipt, and a **Lookup Existing Booking** tab.
- **`contact.php`** — Separate Contact page that collects Full Name, Email, Phone, Inquiry Type, Preferred Contact Method, optional Room Tier & dates, Subject, and Message, stored securely in the MySQL `contact_messages` table. Includes hotel details and FAQ accordion.
- **`api/availability.php`** — JSON endpoint returning available room counts and total stay pricing for a given date range and guest count.

## Project Structure

```text
Online Hotel Booking In PHP/
├── api/
│   └── availability.php      # JSON availability & pricing endpoint
├── assets/
│   ├── css/
│   │   └── style.css         # Theme, layout, responsive styles
│   ├── images/
│   │   ├── hero-hotel.jpg
│   │   └── room-*.jpg
│   └── js/
│       ├── calendar.js       # Interactive date-range picker
│       └── main.js           # UI interactions & live calculations
├── config/
│   └── database.php          # PDO MySQL credentials & site config
├── data/
│   └── sample_rooms.php      # Fallback catalog used in Preview Mode
├── database/
│   └── schema.sql            # MySQL/MariaDB schema & seed data
├── includes/
│   ├── footer.php
│   ├── header.php
│   └── helpers.php           # CSRF, INR formatting, queries, pricing
├── .gitignore
├── .htaccess
├── booking.php
├── contact.php
├── index.php
├── README.md
├── room.php
└── rooms.php
```

## Database Setup (MySQL / MariaDB)

1. Import `database/schema.sql` via phpMyAdmin, MySQL Workbench, or CLI:
   ```bash
   mysql -u YOUR_DB_USERNAME -p < database/schema.sql
   ```
   This creates the `villa_kaveri_hotel` database with tables:
   - `rooms` (6 seeded rooms/suites)
   - `amenities` (16 seeded amenities)
   - `room_amenities`
   - `bookings`
   - `contact_messages`

2. Update `config/database.php` with your MySQL credentials:
   ```php
   define('DB_HOST', '127.0.0.1');          // e.g. '127.0.0.1' or 'localhost'
   define('DB_PORT', '3306');               // Use '3307' if another MySQL occupies 3306
   define('DB_NAME', 'villa_kaveri_hotel');
   define('DB_USER', 'root');
   define('DB_PASS', '');                   // Set your MySQL password if required
   ```

> **Note:** If placeholder values remain or the database is unreachable, the site runs cleanly in **Preview Mode** using `data/sample_rooms.php` so you can still explore the layout, calendar, and forms.

## Running Locally

### Option 1: PHP Built-in Server
```bash
php -S 127.0.0.1:8080
```
Then open `http://127.0.0.1:8080` in your browser.

### Option 2: XAMPP / WAMP / Laragon
1. Copy or move this folder into `htdocs/` (XAMPP) or `www/` (WAMP/Laragon).
2. Start **Apache** and **MySQL**.
3. Open `http://localhost/Online%20Hotel%20Booking%20In%20PHP/`.
