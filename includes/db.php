<?php
declare(strict_types=1);

/**
 * Database connection (SQLite by default — zero setup; switchable to MySQL).
 * Automatically creates tables and seeds initial Anker Store data on first run.
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dataDir = __DIR__ . '/../data';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0775, true);
    }

    $dbPath = $dataDir . '/anker_store.sqlite';

    // To switch to MySQL (e.g., XAMPP MariaDB), replace the line below with:
    // $pdo = new PDO('mysql:host=127.0.0.1;dbname=anker_store;charset=utf8mb4', 'root', '');
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    init_schema_and_seed($pdo);

    return $pdo;
}

function init_schema_and_seed(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'CUSTOMER',
            address TEXT DEFAULT '',
            phone TEXT DEFAULT '',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            slug TEXT NOT NULL UNIQUE,
            description TEXT DEFAULT ''
        );

        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            sku TEXT NOT NULL UNIQUE,
            description TEXT NOT NULL,
            price REAL NOT NULL,
            stock INTEGER NOT NULL DEFAULT 0,
            badge TEXT DEFAULT '',
            specs TEXT DEFAULT '',
            accent_color TEXT DEFAULT '#00A9E0',
            icon_type TEXT DEFAULT 'powerbank',
            image_url TEXT DEFAULT '',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS cart_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            product_id INTEGER NOT NULL,
            quantity INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(user_id, product_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            invoice_no TEXT NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            total_amount REAL NOT NULL,
            shipping_address TEXT NOT NULL,
            payment_method TEXT NOT NULL,
            payment_status TEXT NOT NULL DEFAULT 'PAID',
            status TEXT NOT NULL DEFAULT 'CONFIRMED',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS order_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL,
            product_id INTEGER NOT NULL,
            product_name TEXT NOT NULL,
            unit_price REAL NOT NULL,
            quantity INTEGER NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
        );

        CREATE TABLE IF NOT EXISTS reviews (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            product_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            rating INTEGER NOT NULL CHECK(rating >= 1 AND rating <= 5),
            comment TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );
    ");

    // Seed only once if users table is empty
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount > 0) {
        return;
    }

    // Seed Admin (matching README.md credentials) + Demo Customer
    $stmtUser = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role, address, phone) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmtUser->execute([
        'Store Admin',
        'admin@ecommerce.com',
        password_hash('admin123', PASSWORD_DEFAULT),
        'ADMIN',
        'Anker HQ, Gulshan-2, Dhaka',
        '+880 1700-000001',
    ]);
    $stmtUser->execute([
        'Sakib Khondaker',
        'customer@ankerstore.com',
        password_hash('customer123', PASSWORD_DEFAULT),
        'CUSTOMER',
        'House 12, Road 4, Mirpur, Dhaka',
        '+880 1711-000000',
    ]);

    // Seed Categories
    $categories = [
        ['Power Banks', 'power-banks', 'High-capacity portable chargers with PowerIQ & GaN tech'],
        ['Chargers', 'chargers', 'Ultra-compact GaNPrime wall chargers and desktop stations'],
        ['Audio', 'audio', 'Soundcore ANC earbuds, headphones, and Bluetooth speakers'],
        ['Cables & Hubs', 'cables-hubs', 'Bio-braided USB-C cables and high-speed Thunderbolt hubs'],
    ];
    $stmtCat = $pdo->prepare('INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)');
    foreach ($categories as $cat) {
        $stmtCat->execute($cat);
    }

    // Seed Authentic Anker Store Products
    $products = [
        [
            1,
            'Anker Prime 27,650mAh Power Bank (250W)',
            'ANK-A1340',
            'Flagship 250W multi-device fast charging power bank with smart TFT display, real-time output stats, and airline-safe 99.54Wh battery capacity.',
            19000,
            18,
            'Flagship',
            '250W Max Output | 2x USB-C + 1x USB-A | Smart App Control',
            '#00A9E0',
            'powerbank',
            '/assets/img/anker-prime-27650.jpg',
        ],
        [
            1,
            'Anker MagGo Power Bank 10,000mAh Qi2',
            'ANK-A1654',
            'Qi2-certified 15W ultra-fast magnetic wireless charging with a built-in foldable kickstand and smart side display.',
            7790,
            32,
            'Best Seller',
            '15W Qi2 Wireless | 27W USB-C | Built-in Kickstand',
            '#0284C7',
            'maggo',
            '/assets/img/anker-maggo-10k.webp',
        ],
        [
            2,
            'Anker Prime 100W GaN Wall Charger (3-Port)',
            'ANK-A2343',
            'Ultra-compact foldable 3-port GaN wall charger capable of powering a MacBook Pro, tablet, and smartphone simultaneously with ActiveShield 2.0.',
            6999,
            45,
            'GaNPrime',
            '100W Total | 2x USB-C + 1x USB-A | Foldable Plug',
            '#0EA5E9',
            'charger',
            '/assets/img/anker-prime-100w.jpg',
        ],
        [
            2,
            'Anker Nano 45W USB-C Fast Charger',
            'ANK-A2692',
            'Pocket-sized 45W Super Fast Charging 2.0 brick engineered with GaN II efficiency and continuous temperature monitoring.',
            2999,
            64,
            'Compact',
            '45W PPS | Super Fast Charging 2.0 | 50% Smaller',
            '#38BDF8',
            'charger',
            '/assets/img/anker-nano-45w.webp',
        ],
        [
            3,
            'Soundcore Liberty 4 NC Earbuds',
            'ANK-A3947',
            'Adaptive ANC 2.0 wireless earbuds reducing up to 98.5% of ambient noise, with 11mm custom drivers, LDAC Hi-Res Audio, and 50-hour battery.',
            5990,
            27,
            'Top Rated',
            '98.5% Noise Reduction | LDAC Hi-Res | 50H Playtime',
            '#6366F1',
            'audio',
            '/assets/img/soundcore-liberty-4-nc.webp',
        ],
        [
            3,
            'Soundcore Space Q45 Wireless Headphones',
            'ANK-A3040',
            'Over-ear adaptive noise cancelling headphones delivering crisp dual-layer diaphragm sound and up to 50 hours of travel-ready ANC playback.',
            10499,
            14,
            'New Arrival',
            'Adaptive ANC | Dual-Layer Drivers | Multipoint Bluetooth',
            '#4F46E5',
            'headphones',
            '/assets/img/soundcore-space-q45.webp',
        ],
        [
            4,
            'Anker 765 USB-C to USB-C Cable (140W, 2ft)',
            'ANK-A8866',
            'Ultra-durable nylon-braided USB-C 2.1 cable tested for 35,000 bends and engineered for 140W Power Delivery fast charging.',
            799,
            90,
            'Essential',
            '140W PD 3.1 | 2ft Braided Nylon | 35,000-Bend Lifespan',
            '#14B8A6',
            'cable',
            '/assets/img/anker-765-cable.webp',
        ],
        [
            4,
            'Anker 555 USB-C Hub (8-in-1, 10Gbps)',
            'ANK-A8383',
            'All-in-one aluminum USB-C hub featuring 4K@60Hz HDMI, 100W PD pass-through, 1Gbps Ethernet, SD/microSD slots, and 10Gbps data ports.',
            4990,
            21,
            'Pro Gear',
            '4K@60Hz HDMI | 100W PD Pass-Through | Gigabit Ethernet',
            '#0D9488',
            'hub',
            '/assets/img/anker-555-hub.jpg',
        ],
    ];

    $stmtProd = $pdo->prepare(
        'INSERT INTO products (category_id, name, sku, description, price, stock, badge, specs, accent_color, icon_type, image_url)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($products as $p) {
        $stmtProd->execute($p);
    }

    // Seed initial reviews from demo customer
    $stmtReview = $pdo->prepare(
        'INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)'
    );
    $stmtReview->execute([1, 2, 5, 'Charges my MacBook Pro and iPhone at full speed simultaneously. The live wattage screen is awesome.']);
    $stmtReview->execute([2, 2, 5, 'Snaps right onto my phone and the kickstand makes it super handy on flights.']);
    $stmtReview->execute([5, 2, 4, 'Incredible ANC for the price and super comfortable for long study sessions.']);
}
