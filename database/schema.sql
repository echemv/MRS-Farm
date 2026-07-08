-- Mr Soft's Farm — Database Schema
-- Run this once to set up the database: mysql -u root -p < schema.sql

CREATE DATABASE IF NOT EXISTS mr_soft_farm;
USE mr_soft_farm;

-- Everything the farm has for sale
CREATE TABLE products (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    name                VARCHAR(100) NOT NULL,
    category            VARCHAR(50)  NOT NULL,          -- e.g. Vegetables, Poultry, Tubers
    description         TEXT,
    price               DECIMAL(10,2) NOT NULL,
    unit                VARCHAR(20)  NOT NULL DEFAULT 'unit', -- kg, crate, dozen, bird...
    quantity_available  INT NOT NULL DEFAULT 0,
    image_url           VARCHAR(255) DEFAULT NULL,
    is_active           TINYINT(1) NOT NULL DEFAULT 1,
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Whoever has an account and places orders
CREATE TABLE customers (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    full_name      VARCHAR(100) NOT NULL,
    email          VARCHAR(100) NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,        -- set via PHP's password_hash()
    phone          VARCHAR(20)  NOT NULL,
    address        VARCHAR(255) NOT NULL,        -- default/profile address
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_customer_email (email)
);

-- One row per order placed
CREATE TABLE orders (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    customer_id       INT NOT NULL,
    status            ENUM('pending','confirmed','delivered','cancelled') NOT NULL DEFAULT 'pending',
    total_amount      DECIMAL(10,2) NOT NULL DEFAULT 0,
    delivery_address  VARCHAR(255) NOT NULL,     -- may differ from the customer's saved profile address
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id)
);

-- Line items inside each order (what + how much of it)
CREATE TABLE order_items (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    order_id         INT NOT NULL,
    product_id       INT NOT NULL,
    quantity         INT NOT NULL,
    price_at_order   DECIMAL(10,2) NOT NULL,  -- snapshot of price when ordered
    FOREIGN KEY (order_id)   REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Sample stock so the site isn't empty on first run
INSERT INTO products (name, category, description, price, unit, quantity_available, image_url) VALUES
('Fresh Tomatoes',   'Vegetables', 'Vine-ripened farm tomatoes',                800.00,  'basket', 50, 'tomatoes.jpg'),
('Free-range Eggs',  'Poultry',    'Crate of 30 eggs from free-range hens',    3500.00,  'crate',  20, 'eggs.jpg'),
('Sweet Corn',       'Vegetables', 'Freshly harvested sweet corn',              500.00,  'dozen',  40, 'corn.jpg'),
('Broiler Chicken',  'Poultry',    'Live broiler chicken, farm raised',        6500.00,  'bird',   15, 'chicken.jpg'),
('Yam Tubers',       'Tubers',     'Large healthy yam tubers',                 2000.00,  'tuber',  60, 'yam.jpg'),
('Goat Meat',        'Livestock',  'Fresh dressed goat meat',                  4500.00,  'kg',     25, 'goat.jpg');
