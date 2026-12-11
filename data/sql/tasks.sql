CREATE TABLE `tasks` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `status` VARCHAR(16) NOT NULL DEFAULT 'new',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `budget` INT UNSIGNED NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `city_id` INT UNSIGNED NULL,
    PRIMARY KEY (`id`),
    INDEX `idx_tasks_status_created_at` (`status`, `created_at`, `id`),
    CONSTRAINT `fk_tasks_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
    CONSTRAINT `fk_tasks_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`)
) ENGINE = InnoDB DEFAULT CHARACTER SET = utf8mb4;
