CREATE DATABASE IF NOT EXISTS moo_milk_tracker
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE moo_milk_tracker;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cows (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    cow_tag VARCHAR(60) NOT NULL,
    name VARCHAR(120) NOT NULL,
    breed VARCHAR(100) NOT NULL,
    birth_date DATE NULL,
    status ENUM('Active', 'Pregnant', 'Dry', 'Inactive') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_cow_tag (user_id, cow_tag),
    CONSTRAINT fk_cows_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS milk_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    cow_id INT UNSIGNED NOT NULL,
    record_date DATE NOT NULL,
    morning_liters DECIMAL(10,2) NOT NULL DEFAULT 0,
    evening_liters DECIMAL(10,2) NOT NULL DEFAULT 0,
    total_liters DECIMAL(10,2)
        GENERATED ALWAYS AS (morning_liters + evening_liters) STORED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_milk_user_date (user_id, record_date),
    UNIQUE KEY unique_cow_record_date (cow_id, record_date),
    CONSTRAINT fk_milk_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_milk_cow
        FOREIGN KEY (cow_id) REFERENCES cows(id) ON DELETE CASCADE
) ENGINE=InnoDB;
