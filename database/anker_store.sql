-- Anker Store E-Commerce Database Schema & Seed Data (SQL)
-- Compatible with MySQL 8+ / MariaDB (XAMPP) and SQLite 3

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'CUSTOMER',
    address VARCHAR(255) DEFAULT '',
    phone VARCHAR(40) DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(180) NOT NULL,
    sku VARCHAR(50) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    badge VARCHAR(50) DEFAULT '',
    specs VARCHAR(255) DEFAULT '',
    accent_color VARCHAR(20) DEFAULT '#00A9E0',
    icon_type VARCHAR(40) DEFAULT 'powerbank',
    image_url VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cart_user_product (user_id, product_id),
    CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_no VARCHAR(50) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    shipping_address VARCHAR(255) NOT NULL,
    payment_method VARCHAR(30) NOT NULL,
    payment_status VARCHAR(30) NOT NULL DEFAULT 'PAID',
    status VARCHAR(30) NOT NULL DEFAULT 'CONFIRMED',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(180) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT INTO categories (id, name, slug, description) VALUES
(1, 'Power Banks', 'power-banks', 'High-capacity portable chargers with PowerIQ & GaN tech'),
(2, 'Chargers', 'chargers', 'Ultra-compact GaNPrime wall chargers and desktop stations'),
(3, 'Audio', 'audio', 'Soundcore ANC earbuds, headphones, and Bluetooth speakers'),
(4, 'Cables & Hubs', 'cables-hubs', 'Bio-braided USB-C cables and high-speed Thunderbolt hubs');

INSERT INTO products (id, category_id, name, sku, description, price, stock, badge, specs, accent_color, icon_type, image_url) VALUES
(1, 1, 'Anker Prime 27,650mAh Power Bank (250W)', 'ANK-A1340', 'Flagship 250W multi-device fast charging power bank with smart TFT display.', 19000.00, 18, 'Flagship', '250W Max Output | 2x USB-C + 1x USB-A | Smart App Control', '#00A9E0', 'powerbank', '/assets/img/anker-prime-27650.jpg'),
(2, 1, 'Anker MagGo Power Bank 10,000mAh Qi2', 'ANK-A1654', 'Qi2-certified 15W ultra-fast magnetic wireless charging with foldable kickstand.', 7790.00, 32, 'Best Seller', '15W Qi2 Wireless | 27W USB-C | Built-in Kickstand', '#0284C7', 'maggo', '/assets/img/anker-maggo-10k.webp'),
(3, 2, 'Anker Prime 100W GaN Wall Charger (3-Port)', 'ANK-A2343', 'Ultra-compact foldable 3-port GaN wall charger with ActiveShield 2.0.', 6999.00, 45, 'GaNPrime', '100W Total | 2x USB-C + 1x USB-A | Foldable Plug', '#0EA5E9', 'charger', '/assets/img/anker-prime-100w.jpg'),
(4, 2, 'Anker Nano 45W USB-C Fast Charger', 'ANK-A2692', 'Pocket-sized 45W Super Fast Charging 2.0 brick engineered with GaN II efficiency.', 2999.00, 64, 'Compact', '45W PPS | Super Fast Charging 2.0 | 50% Smaller', '#38BDF8', 'charger', '/assets/img/anker-nano-45w.webp'),
(5, 3, 'Soundcore Liberty 4 NC Earbuds', 'ANK-A3947', 'Adaptive ANC 2.0 wireless earbuds reducing up to 98.5% of ambient noise.', 5990.00, 27, 'Top Rated', '98.5% Noise Reduction | LDAC Hi-Res | 50H Playtime', '#6366F1', 'audio', '/assets/img/soundcore-liberty-4-nc.webp'),
(6, 3, 'Soundcore Space Q45 Wireless Headphones', 'ANK-A3040', 'Over-ear adaptive noise cancelling headphones with 50H ANC playback.', 10499.00, 14, 'New Arrival', 'Adaptive ANC | Dual-Layer Drivers | Multipoint Bluetooth', '#4F46E5', 'headphones', '/assets/img/soundcore-space-q45.webp'),
(7, 4, 'Anker 765 USB-C to USB-C Cable (140W, 2ft)', 'ANK-A8866', 'Ultra-durable nylon-braided USB-C 2.1 cable tested for 35,000 bends.', 799.00, 90, 'Essential', '140W PD 3.1 | 2ft Braided Nylon | 35,000-Bend Lifespan', '#14B8A6', 'cable', '/assets/img/anker-765-cable.webp'),
(8, 4, 'Anker 555 USB-C Hub (8-in-1, 10Gbps)', 'ANK-A8383', 'All-in-one aluminum USB-C hub with 4K@60Hz HDMI and 100W PD pass-through.', 4990.00, 21, 'Pro Gear', '4K@60Hz HDMI | 100W PD Pass-Through | Gigabit Ethernet', '#0D9488', 'hub', '/assets/img/anker-555-hub.jpg');
