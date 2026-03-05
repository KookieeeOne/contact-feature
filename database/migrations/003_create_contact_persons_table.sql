-- Migration: Create contact_persons table
-- Foreign key to contacts with CASCADE on delete

CREATE TABLE IF NOT EXISTS `contact_persons` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `contact_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `designation` VARCHAR(255) DEFAULT NULL,
    `email` VARCHAR(255) DEFAULT NULL,
    `phone` VARCHAR(50) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_contact_persons_contact_id` (`contact_id`),
    CONSTRAINT `fk_contact_persons_contact_id`
        FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
