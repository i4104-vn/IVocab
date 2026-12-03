CREATE TABLE IF NOT EXISTS `migrations` (
    `id` BIGINT NOT NULL AUTO_INCREMENT,
    `migration` VARCHAR(190) NOT NULL,
    `executed_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_migrations_migration` (`migration`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vocabulary_packages` (
    `id` BIGINT NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `category` VARCHAR(100) NOT NULL,
    `is_public` TINYINT(1) NOT NULL,
    `level` VARCHAR(60) NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_vocabulary_packages_user_id` (`user_id`),
    CONSTRAINT `fk_vocabulary_packages_user_id`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vocabulary_words` (
    `id` BIGINT NOT NULL AUTO_INCREMENT,
    `package_id` BIGINT NOT NULL,
    `term` VARCHAR(255) NOT NULL,
    `meaning` TEXT NOT NULL,
    `example` TEXT NULL,
    `position` BIGINT NOT NULL,
    `is_learned` TINYINT(1) NOT NULL,
    `part_of_speech` VARCHAR(80) NULL,
    `level` VARCHAR(20) NULL,
    `pronunciation` VARCHAR(180) NULL,
    `example_translation` TEXT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_vocabulary_words_package_id` (`package_id`),
    CONSTRAINT `fk_vocabulary_words_package_id`
        FOREIGN KEY (`package_id`) REFERENCES `vocabulary_packages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vocabulary_package_saves` (
    `id` BIGINT NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT NOT NULL,
    `source_package_id` BIGINT NOT NULL,
    `copy_package_id` BIGINT NOT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_package_saves_user_source` (`user_id`, `source_package_id`),
    KEY `idx_package_saves_source_package_id` (`source_package_id`),
    KEY `idx_package_saves_copy_package_id` (`copy_package_id`),
    CONSTRAINT `fk_package_saves_user_id`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_package_saves_source_package_id`
        FOREIGN KEY (`source_package_id`) REFERENCES `vocabulary_packages` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_package_saves_copy_package_id`
        FOREIGN KEY (`copy_package_id`) REFERENCES `vocabulary_packages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vocabulary_study_activity` (
    `id` BIGINT NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT NOT NULL,
    `package_id` BIGINT NOT NULL,
    `word_id` BIGINT NOT NULL,
    `studied_on` VARCHAR(10) NOT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_study_activity_user_word_day` (`user_id`, `word_id`, `studied_on`),
    KEY `idx_study_activity_package_id` (`package_id`),
    KEY `idx_study_activity_word_id` (`word_id`),
    CONSTRAINT `fk_study_activity_user_id`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_study_activity_package_id`
        FOREIGN KEY (`package_id`) REFERENCES `vocabulary_packages` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_study_activity_word_id`
        FOREIGN KEY (`word_id`) REFERENCES `vocabulary_words` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
