
-- ============================================
-- LostLink - University Lost & Found System
-- Complete Database Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS lostlink_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;

USE lostlink_db;

-- ============================================
-- 1. USERS TABLE
-- ============================================

CREATE TABLE `users` (
    `user_id` INT(11) NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('student', 'admin') DEFAULT 'student',
    `phone` VARCHAR(20) DEFAULT NULL,
    `profile_image` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),

    PRIMARY KEY (`user_id`),
    UNIQUE KEY `unique_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- ============================================
-- 2. ITEMS TABLE
-- ============================================

CREATE TABLE `items` (
    `item_id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `item_name` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `category` VARCHAR(100) NOT NULL,
    `brand` VARCHAR(100) DEFAULT NULL,
    `color` VARCHAR(50) DEFAULT NULL,
    `location` VARCHAR(255) NOT NULL,
    `item_type` ENUM('lost', 'found') NOT NULL,
    `image_path` VARCHAR(255) DEFAULT NULL,
    `item_status` ENUM('open', 'claimed', 'returned')
        DEFAULT 'open',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),

    PRIMARY KEY (`item_id`),

    KEY `idx_items_user` (`user_id`),
    KEY `idx_items_type` (`item_type`),
    KEY `idx_items_status` (`item_status`),

    CONSTRAINT `fk_items_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`user_id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- ============================================
-- 3. PROOF QUESTIONS TABLE
-- ============================================

CREATE TABLE `proof_questions` (
    `question_id` INT(11) NOT NULL AUTO_INCREMENT,
    `item_id` INT(11) NOT NULL,
    `question_text` TEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),

    PRIMARY KEY (`question_id`),

    KEY `idx_proof_item` (`item_id`),

    CONSTRAINT `fk_proof_item`
        FOREIGN KEY (`item_id`)
        REFERENCES `items` (`item_id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- ============================================
-- 4. CLAIMS TABLE
-- ============================================

CREATE TABLE `claims` (
    `claim_id` INT(11) NOT NULL AUTO_INCREMENT,
    `item_id` INT(11) NOT NULL,
    `claimant_id` INT(11) NOT NULL,
    `proof_answers` TEXT DEFAULT NULL,
    `claim_status` ENUM('pending', 'approved', 'rejected')
        DEFAULT 'pending',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
    `updated_at` TIMESTAMP NULL DEFAULT NULL
        ON UPDATE CURRENT_TIMESTAMP(),

    PRIMARY KEY (`claim_id`),

    KEY `idx_claim_item` (`item_id`),
    KEY `idx_claimant` (`claimant_id`),
    KEY `idx_claim_status` (`claim_status`),

    CONSTRAINT `fk_claim_item`
        FOREIGN KEY (`item_id`)
        REFERENCES `items` (`item_id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT `fk_claimant_user`
        FOREIGN KEY (`claimant_id`)
        REFERENCES `users` (`user_id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- ============================================
-- DATABASE SETUP COMPLETE
-- ============================================
