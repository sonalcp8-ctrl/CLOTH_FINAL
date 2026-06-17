-- ============================================================
-- DRAPE AI UPGRADE – Additional Tables
-- Run this AFTER the base schema.sql
-- ============================================================

USE drape_ecommerce;

-- ──────────────────────────────────────────────────────────
-- Feature 1: Virtual Closet  (wardrobe items per user)
-- ──────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS wardrobe_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    name         VARCHAR(150) NOT NULL,          -- user-given label, e.g. "Blue Denim Jacket"
    category     VARCHAR(50)  NOT NULL,          -- tops | bottoms | footwear | accessories | outerwear
    color        VARCHAR(50)  DEFAULT NULL,
    style_tags   VARCHAR(255) DEFAULT NULL,      -- comma-separated: casual, formal, street …
    image_path   LONGTEXT     DEFAULT NULL,      -- base64 data-url or file path
    added_at     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ──────────────────────────────────────────────────────────
-- Feature 7: Style Profile / Style DNA  (aggregated scores)
-- ──────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS style_events (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    product_id   INT          DEFAULT NULL,
    event_type   VARCHAR(30)  NOT NULL,          -- click | like | save | purchase | view
    style_tag    VARCHAR(50)  DEFAULT NULL,      -- casual | formal | street | ethnic …
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ──────────────────────────────────────────────────────────
-- Feature 4 & 5: Saved outfit suggestions
-- ──────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS saved_outfits (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    title        VARCHAR(150) DEFAULT NULL,
    occasion     VARCHAR(100) DEFAULT NULL,
    mood         VARCHAR(50)  DEFAULT NULL,
    budget       DECIMAL(10,2) DEFAULT NULL,
    product_ids  TEXT         DEFAULT NULL,      -- JSON array of product IDs
    total_price  DECIMAL(10,2) DEFAULT NULL,
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
