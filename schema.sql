CREATE DATABASE IF NOT EXISTS urbanmatt CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE urbanmatt;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    shop_name VARCHAR(120) DEFAULT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('buyer', 'seller', 'admin') NOT NULL DEFAULT 'buyer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(80) NOT NULL,
    price_kes INT UNSIGNED NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 10,
    badge VARCHAR(40) DEFAULT NULL,
    image_path VARCHAR(255) DEFAULT NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_products_seller (seller_id),
    INDEX idx_products_category (category)
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(32) NOT NULL UNIQUE,
    buyer_id INT DEFAULT NULL,
    customer_name VARCHAR(120) NOT NULL,
    customer_email VARCHAR(160) NOT NULL,
    customer_phone VARCHAR(40) NOT NULL,
    shipping_address TEXT NOT NULL,
    promo_code VARCHAR(32) DEFAULT NULL,
    discount_kes INT UNSIGNED NOT NULL DEFAULT 0,
    total_kes INT UNSIGNED NOT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_buyer FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    seller_id INT NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price_kes INT UNSIGNED NOT NULL,
    CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
    CONSTRAINT fk_items_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE RESTRICT
);

-- Demo seller (password: Seller@123)
INSERT INTO users (full_name, shop_name, email, password_hash, role) VALUES
('Demo Seller', 'UrbanMatt Studio', 'seller@urbanmatt.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seller');

SET @seller_id = LAST_INSERT_ID();

INSERT INTO products (seller_id, name, category, price_kes, stock, badge, image_path, description) VALUES
(@seller_id, 'Stealth Matte Hoodie', 'Apparel', 3800, 35, 'Bestseller', NULL, 'Heavyweight 400gsm brushed cotton fleece in deep matte charcoal.'),
(@seller_id, 'Carbon Ceramic Mug', 'Home', 1200, 60, 'New', NULL, 'Hand-finished stoneware mug with a satin-matte obsidian glaze. 350ml.'),
(@seller_id, 'Monolith Desk Lamp', 'Lighting', 4500, 18, NULL, NULL, 'Anodized matte black aluminum LED lamp with touch dimming.'),
(@seller_id, 'Slate Tech Backpack', 'Accessories', 6200, 22, 'Limited', NULL, 'Weather-resistant matte ballistic nylon pack with 16-inch laptop sleeve.');
