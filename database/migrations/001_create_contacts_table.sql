-- Migration: Create contacts table
-- Single Table Inheritance with `type` discriminator for Individual and Business contacts

CREATE TABLE IF NOT EXISTS `contacts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `type` VARCHAR(20) NOT NULL COMMENT 'individual or business',
    `first_name` VARCHAR(255) DEFAULT NULL COMMENT 'Individual only',
    `last_name` VARCHAR(255) DEFAULT NULL COMMENT 'Individual only',
    `name` VARCHAR(255) DEFAULT NULL COMMENT 'Business only',
    `display_name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) DEFAULT NULL,
    `phone` VARCHAR(50) DEFAULT NULL,
    `website` VARCHAR(255) DEFAULT NULL,
    `is_customer` TINYINT(1) NOT NULL DEFAULT 0,
    `is_supplier` TINYINT(1) NOT NULL DEFAULT 0,
    `send_e_transaction` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `connect_status` VARCHAR(100) DEFAULT NULL COMMENT 'External integration status',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_contacts_type` (`type`),
    INDEX `idx_contacts_is_active` (`is_active`),
    INDEX `idx_contacts_is_customer` (`is_customer`),
    INDEX `idx_contacts_is_supplier` (`is_supplier`),
    INDEX `idx_contacts_display_name` (`display_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
