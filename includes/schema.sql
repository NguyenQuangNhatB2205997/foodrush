-- ============================================================
-- Food Delivery Platform — Enhanced Database Schema (v2)
-- Updated: 2026-04-10
-- Changes: Added social_login_id, OTP verification, phone_verified
--          to users; extended reviews with category ratings,
--          photo_urls, quick_tags; added user_sessions table;
--          discount_price already present in menu_items.
-- ============================================================
-- Lệnh CREATE DATABASE và USE sẽ được xử lý bởi setup.php
-- Không chạy trực tiếp file này, hãy dùng setup.php

-- ============================================================
-- 1. USERS: Customers, Merchants, Admins
--    Includes social login IDs (Google/Facebook) and phone OTP
-- ============================================================
CREATE TABLE users (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    full_name           VARCHAR(100)  NOT NULL,
    email               VARCHAR(100)  DEFAULT NULL UNIQUE,
    password            VARCHAR(255)  DEFAULT NULL,       -- NULL for social/phone-only accounts
    phone_number        VARCHAR(20)   DEFAULT NULL UNIQUE,
    phone_verified      TINYINT(1)    NOT NULL DEFAULT 0, -- 1 = verified via OTP
    avatar_url          VARCHAR(255)  DEFAULT NULL,
    role                ENUM('Customer', 'Merchant', 'Admin') NOT NULL DEFAULT 'Customer',

    -- Social login
    google_id           VARCHAR(255)  DEFAULT NULL UNIQUE, -- Google UID
    facebook_id         VARCHAR(255)  DEFAULT NULL UNIQUE, -- Facebook UID

    -- OTP phone verification
    otp_code            VARCHAR(6)    DEFAULT NULL,        -- latest OTP hash
    otp_expires_at      TIMESTAMP     NULL DEFAULT NULL,   -- ĐÃ FIX LỖI Ở ĐÂY

    -- Account state
    default_address     VARCHAR(255)  DEFAULT NULL,       -- địa chỉ mặc định
    is_active           TINYINT(1)    NOT NULL DEFAULT 1,
    created_at          TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CHECK (email IS NOT NULL OR phone_number IS NOT NULL) -- must have at least one
);

-- ============================================================
-- 2. USER SESSIONS: JWT / token store for auth
-- ============================================================
CREATE TABLE user_sessions (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT           NOT NULL,
    token_hash    VARCHAR(255)  NOT NULL,                  -- hashed refresh token
    device_info   VARCHAR(255)  DEFAULT NULL,              -- e.g. "Chrome / Windows"
    ip_address    VARCHAR(45)   DEFAULT NULL,
    expires_at    TIMESTAMP     NOT NULL,
    created_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- 3. CATEGORIES: Food categories (Pizza, Sushi, Burgers…)
-- ============================================================
CREATE TABLE categories (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(100) NOT NULL,
    icon  VARCHAR(255) DEFAULT NULL   -- emoji or icon URL
);

-- ============================================================
-- 4. RESTAURANTS: Owned by Merchant users
-- ============================================================
CREATE TABLE restaurants (
    id              INT           AUTO_INCREMENT PRIMARY KEY,
    owner_id        INT           NOT NULL,
    name            VARCHAR(150)  NOT NULL,
    description     TEXT          DEFAULT NULL,
    logo_url        VARCHAR(255)  DEFAULT NULL,
    banner_url      VARCHAR(255)  DEFAULT NULL,
    rating          DECIMAL(2,1)  DEFAULT 0.0,
    review_count    INT           NOT NULL DEFAULT 0,
    is_open         TINYINT(1)    NOT NULL DEFAULT 1,
    location_lat    DECIMAL(10,8) DEFAULT NULL,
    location_long   DECIMAL(11,8) DEFAULT NULL,
    address         VARCHAR(255)  DEFAULT NULL,
    category_id     INT           DEFAULT NULL,
    delivery_time   INT           DEFAULT 30,    -- estimated minutes
    delivery_fee    INT           DEFAULT 0,     -- cents / VND (0 = free)
    min_order       INT           DEFAULT 0,     -- minimum order amount
    created_at      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id)    REFERENCES users(id)       ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)  ON DELETE SET NULL
);

-- ============================================================
-- 5. MENU ITEMS: Food items belonging to a restaurant
-- ============================================================
CREATE TABLE menu_items (
    id              INT           AUTO_INCREMENT PRIMARY KEY,
    restaurant_id   INT           NOT NULL,
    category_id     INT           DEFAULT NULL,
    name            VARCHAR(150)  NOT NULL,
    description     TEXT          DEFAULT NULL,
    image_url       VARCHAR(255)  DEFAULT NULL,
    price           INT           NOT NULL,           -- base price (cents / VND)
    discount_price  INT           DEFAULT NULL,       -- promotional/sale price
    is_available    TINYINT(1)    NOT NULL DEFAULT 1,
    is_featured     TINYINT(1)    NOT NULL DEFAULT 0, -- pinned to Popular tab
    sort_order      INT           DEFAULT 0,
    created_at      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id)   REFERENCES categories(id)  ON DELETE SET NULL
);

-- ============================================================
-- 6. VOUCHERS: Discount codes for orders
-- ============================================================
CREATE TABLE vouchers (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    code             VARCHAR(50)    NOT NULL UNIQUE,
    discount_amount  INT            NOT NULL,      -- value (amount or percentage)
    discount_type    ENUM('fixed', 'percent') NOT NULL DEFAULT 'fixed',
    min_spend        INT            DEFAULT 0,     -- minimum order total required
    max_uses         INT            DEFAULT NULL,  -- NULL = unlimited
    used_count       INT            DEFAULT 0,
    expiry_date      DATE           NOT NULL,
    is_active        TINYINT(1)     NOT NULL DEFAULT 1,
    created_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- 7. ORDERS: Customer orders
-- ============================================================
CREATE TABLE orders (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT           NOT NULL,
    restaurant_id    INT           NOT NULL,
    voucher_id       INT           DEFAULT NULL,
    delivery_address VARCHAR(255)  NOT NULL,
    delivery_notes   TEXT          DEFAULT NULL,        -- ghi chú giao hàng
    total_amount     INT           NOT NULL,
    shipping_fee     INT           NOT NULL DEFAULT 0,
    discount_amount  INT           NOT NULL DEFAULT 0,
    status           ENUM('Pending','Confirmed','Preparing','Shipping','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
    payment_method   ENUM('Cash', 'Card', 'E-wallet', 'Bank Transfer') NOT NULL DEFAULT 'Cash',
    payment_status   ENUM('Unpaid', 'Paid', 'Refunded') NOT NULL DEFAULT 'Unpaid',
    order_date       TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)       REFERENCES users(id)       ON DELETE CASCADE,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE RESTRICT,
    FOREIGN KEY (voucher_id)    REFERENCES vouchers(id)    ON DELETE SET NULL
);

-- ============================================================
-- 8. ORDER ITEMS: Individual food items within an order
-- ============================================================
CREATE TABLE order_items (
    id            INT  AUTO_INCREMENT PRIMARY KEY,
    order_id      INT  NOT NULL,
    menu_item_id  INT  NOT NULL,
    quantity      INT  NOT NULL DEFAULT 1,
    unit_price    INT  NOT NULL,    -- price locked at order time
    notes         TEXT DEFAULT NULL,
    FOREIGN KEY (order_id)     REFERENCES orders(id)      ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)  ON DELETE RESTRICT
);

-- ============================================================
-- 9. ORDER STATUS LOGS: Full audit trail of order lifecycle
-- ============================================================
CREATE TABLE order_status_logs (
    id          INT  AUTO_INCREMENT PRIMARY KEY,
    order_id    INT  NOT NULL,
    status      ENUM('Pending', 'Confirmed', 'Preparing', 'Shipping', 'Delivered', 'Cancelled') NOT NULL,
    note        TEXT      DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- ============================================================
-- 10. REVIEWS: Customer ratings for restaurants
--     Linked to a specific order to prevent duplicate reviews
--     Includes sub-category ratings and photo URLs (JSON array)
-- ============================================================
CREATE TABLE reviews (
    id                    INT AUTO_INCREMENT PRIMARY KEY,
    user_id               INT            NOT NULL,
    restaurant_id         INT            NOT NULL,
    order_id              INT            NOT NULL UNIQUE, -- one review per order
    rating                TINYINT        NOT NULL CHECK (rating BETWEEN 1 AND 5),

    -- Sub-category ratings (1-5, NULL = not rated)
    rating_food_quality   TINYINT        DEFAULT NULL CHECK (rating_food_quality BETWEEN 1 AND 5),
    rating_delivery_speed TINYINT        DEFAULT NULL CHECK (rating_delivery_speed BETWEEN 1 AND 5),
    rating_packaging      TINYINT        DEFAULT NULL CHECK (rating_packaging BETWEEN 1 AND 5),

    -- Review content
    comment               TEXT           DEFAULT NULL,
    quick_tags            VARCHAR(500)   DEFAULT NULL, -- JSON array: ["Hot & Fresh","Super Fast"]
    photo_urls            TEXT           DEFAULT NULL, -- JSON array of image URLs/paths
    merchant_reply        TEXT           DEFAULT NULL, -- Response from restaurant owner

    is_hidden             TINYINT(1)     NOT NULL DEFAULT 0, -- soft-delete by admin
    created_at            TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
    updated_at            TIMESTAMP      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)       REFERENCES users(id)       ON DELETE CASCADE,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id)      REFERENCES orders(id)      ON DELETE CASCADE
);

-- ============================================================
-- 11. SAVED ADDRESSES: User's address book
-- ============================================================
CREATE TABLE saved_addresses (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT           NOT NULL,
    label         VARCHAR(50)   NOT NULL DEFAULT 'Home',  -- 'Home', 'Office', etc.
    full_address  VARCHAR(255)  NOT NULL,
    location_lat  DECIMAL(10,8) DEFAULT NULL,
    location_long DECIMAL(11,8) DEFAULT NULL,
    is_default    TINYINT(1)    NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- 12. USER PAYMENT METHODS: Saved Cards and E-Wallets (Masked)
-- ============================================================
CREATE TABLE user_payment_methods (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT           NOT NULL,
    type          VARCHAR(50)   NOT NULL, -- 'Credit Card', 'E-Wallet'
    provider      VARCHAR(50)   NOT NULL, -- 'Visa', 'Mastercard', 'Momo', 'ZaloPay'
    account_mask  VARCHAR(50)   NOT NULL, -- '**** **** **** 1234', '090****321'
    expiry_date   VARCHAR(10)   DEFAULT NULL, -- '12/25' (For Credit Cards)
    is_default    TINYINT(1)    NOT NULL DEFAULT 0,
    created_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- INDEXES: Optimise common query patterns
-- ============================================================
CREATE INDEX idx_users_phone        ON users(phone_number);
CREATE INDEX idx_users_google       ON users(google_id);
CREATE INDEX idx_users_facebook     ON users(facebook_id);
CREATE INDEX idx_orders_user        ON orders(user_id);
CREATE INDEX idx_orders_restaurant  ON orders(restaurant_id);
CREATE INDEX idx_reviews_restaurant ON reviews(restaurant_id);
CREATE INDEX idx_reviews_user       ON reviews(user_id);
CREATE INDEX idx_menu_restaurant    ON menu_items(restaurant_id);
CREATE INDEX idx_sessions_user      ON user_sessions(user_id);
CREATE INDEX idx_status_logs_order  ON order_status_logs(order_id);