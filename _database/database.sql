-- GIC application schema for MySQL or MariaDB.
-- Source: src/app/Database/Migrations/2026-12-10-000001_CreateGicSchema.php,
-- which was generated from the gic_10_12_26.mwb Workbench model.
-- Select an empty database, import this file first, then import rows.sql for demo data.
-- The normal application setup uses CodeIgniter migrations and seeders.

CREATE TABLE `status` (
    `status_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(100) NOT NULL,
    `name` VARCHAR(45) NOT NULL,
    `created_at` DATETIME NULL,
    PRIMARY KEY (`status_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci;

CREATE TABLE `role` (
    `role_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `created_at` DATETIME NOT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `updated_at` DATETIME NULL,
    `updated_by` INT UNSIGNED NULL,
    `status_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`role_id`),
    KEY `fk_role_user1_idx` (`created_by`),
    KEY `fk_role_user2_idx` (`updated_by`),
    KEY `fk_role_status1_idx` (`status_id`),
    CONSTRAINT `fk_role_status1` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci;

CREATE TABLE `user` (
    `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(45) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `password` VARCHAR(150) NOT NULL,
    `role_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `updated_at` DATETIME NULL,
    `updated_by` INT UNSIGNED NULL,
    `status_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`user_id`),
    KEY `fk_user_role_idx` (`role_id`),
    KEY `fk_user_user1_idx` (`created_by`),
    KEY `fk_user_user2_idx` (`updated_by`),
    KEY `fk_user_status1_idx` (`status_id`),
    CONSTRAINT `fk_user_role` FOREIGN KEY (`role_id`) REFERENCES `role` (`role_id`),
    CONSTRAINT `fk_user_user1` FOREIGN KEY (`created_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_user_user2` FOREIGN KEY (`updated_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_user_status1` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci;

-- The base migration adds role audit keys after both role and user exist.
ALTER TABLE `role`
    ADD CONSTRAINT `fk_role_user1` FOREIGN KEY (`created_by`) REFERENCES `user` (`user_id`),
    ADD CONSTRAINT `fk_role_user2` FOREIGN KEY (`updated_by`) REFERENCES `user` (`user_id`);

CREATE TABLE `resource` (
    `resource_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(45) NOT NULL,
    `name` VARCHAR(45) NOT NULL,
    -- GroupRoleResources migration (2026-12-10-000003).
    `module` VARCHAR(45) NOT NULL,
    `created_at` DATETIME NOT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `updated_at` DATETIME NULL,
    `updated_by` INT UNSIGNED NULL,
    `status_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`resource_id`),
    KEY `fk_resource_user1_idx` (`created_by`),
    KEY `fk_resource_user2_idx` (`updated_by`),
    KEY `fk_resource_status1_idx` (`status_id`),
    CONSTRAINT `fk_resource_user1` FOREIGN KEY (`created_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_resource_user2` FOREIGN KEY (`updated_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_resource_status1` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci;

CREATE TABLE `role_resource` (
    `role_id` INT UNSIGNED NOT NULL,
    `resource_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`role_id`, `resource_id`),
    KEY `fk_role_has_resource_resource1_idx` (`resource_id`),
    KEY `fk_role_has_resource_role1_idx` (`role_id`),
    CONSTRAINT `fk_role_has_resource_role1` FOREIGN KEY (`role_id`) REFERENCES `role` (`role_id`),
    CONSTRAINT `fk_role_has_resource_resource1` FOREIGN KEY (`resource_id`) REFERENCES `resource` (`resource_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci;

CREATE TABLE `content_type` (
    `content_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `code` VARCHAR(100) NOT NULL,
    `created_at` DATETIME NOT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `updated_at` DATETIME NULL,
    `updated_by` INT UNSIGNED NULL,
    `status_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`content_type_id`),
    KEY `fk_content_type_user1_idx` (`created_by`),
    KEY `fk_content_type_user2_idx` (`updated_by`),
    KEY `fk_content_type_status1_idx` (`status_id`),
    CONSTRAINT `fk_content_type_user1` FOREIGN KEY (`created_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_content_type_user2` FOREIGN KEY (`updated_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_content_type_status1` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci;

CREATE TABLE `content` (
    `content_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `content_type_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    -- AddAnonymityFlags migration (2026-12-13-000001).
    `is_anonymous` TINYINT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `updated_at` DATETIME NULL,
    `updated_by` INT UNSIGNED NULL,
    `status_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`content_id`),
    KEY `fk_content_content_type1_idx` (`content_type_id`),
    KEY `fk_content_user1_idx` (`created_by`),
    KEY `fk_content_user2_idx` (`updated_by`),
    KEY `fk_content_status1_idx` (`status_id`),
    CONSTRAINT `fk_content_content_type1` FOREIGN KEY (`content_type_id`) REFERENCES `content_type` (`content_type_id`),
    CONSTRAINT `fk_content_user1` FOREIGN KEY (`created_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_content_user2` FOREIGN KEY (`updated_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_content_status1` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci;

CREATE TABLE `content_version` (
    `content_version_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `content_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `content` LONGTEXT NOT NULL,
    `filesize` FLOAT NOT NULL,
    `status_before_report_id` INT UNSIGNED NULL,
    `archived_unreviewed` TINYINT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `updated_at` DATETIME NULL,
    `updated_by` INT UNSIGNED NULL,
    `status_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`content_version_id`),
    KEY `fk_content_version_content1_idx` (`content_id`),
    KEY `fk_content_version_user1_idx` (`created_by`),
    KEY `fk_content_version_user2_idx` (`updated_by`),
    KEY `fk_content_version_status1_idx` (`status_id`),
    KEY `fk_version_status_before_report` (`status_before_report_id`),
    CONSTRAINT `fk_content_version_content1` FOREIGN KEY (`content_id`) REFERENCES `content` (`content_id`),
    CONSTRAINT `fk_content_version_user1` FOREIGN KEY (`created_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_content_version_user2` FOREIGN KEY (`updated_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_content_version_status1` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`),
    CONSTRAINT `fk_version_status_before_report` FOREIGN KEY (`status_before_report_id`) REFERENCES `status` (`status_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci;

CREATE TABLE `article` (
    `article_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(150) NOT NULL,
    -- AddAnonymityFlags migration (2026-12-13-000001).
    `is_anonymous` TINYINT NOT NULL DEFAULT 0,
    -- AddArticleComposition migration (2026-12-13-000002).
    `published_at` DATETIME NULL,
    `status_before_report_id` INT UNSIGNED NULL,
    `held_for_review` TINYINT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `updated_at` DATETIME NULL,
    `updated_by` INT UNSIGNED NULL,
    `status_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`article_id`),
    KEY `fk_article_user1_idx` (`created_by`),
    KEY `fk_article_user2_idx` (`updated_by`),
    KEY `fk_article_status1_idx` (`status_id`),
    KEY `fk_article_status_before_report` (`status_before_report_id`),
    CONSTRAINT `fk_article_user1` FOREIGN KEY (`created_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_article_user2` FOREIGN KEY (`updated_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_article_status1` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`),
    CONSTRAINT `fk_article_status_before_report` FOREIGN KEY (`status_before_report_id`) REFERENCES `status` (`status_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci;

-- AddArticleComposition renames content_article and stores order and the selected version.
CREATE TABLE `article_content` (
    `content_id` INT UNSIGNED NOT NULL,
    `article_id` INT UNSIGNED NOT NULL,
    `order` INT UNSIGNED NOT NULL,
    `content_version_id` INT UNSIGNED NULL,
    `is_inline` TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`content_id`, `article_id`),
    KEY `fk_content_has_article_article1_idx` (`article_id`),
    KEY `fk_content_has_article_content1_idx` (`content_id`),
    KEY `ix_article_content_version` (`content_version_id`),
    UNIQUE KEY `uq_article_content_order` (`article_id`, `order`),
    CONSTRAINT `fk_content_has_article_content1` FOREIGN KEY (`content_id`) REFERENCES `content` (`content_id`),
    CONSTRAINT `fk_content_has_article_article1` FOREIGN KEY (`article_id`) REFERENCES `article` (`article_id`),
    CONSTRAINT `fk_article_content_version` FOREIGN KEY (`content_version_id`) REFERENCES `content_version` (`content_version_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci;

CREATE TABLE `report_type` (
    `report_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(45) NOT NULL,
    `name` VARCHAR(45) NOT NULL,
    `created_at` DATETIME NOT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `updated_at` DATETIME NULL,
    `updated_by` INT UNSIGNED NULL,
    `status_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`report_type_id`),
    KEY `fk_report_type_user1_idx` (`created_by`),
    KEY `fk_report_type_user2_idx` (`updated_by`),
    KEY `fk_report_type_status1_idx` (`status_id`),
    CONSTRAINT `fk_report_type_user1` FOREIGN KEY (`created_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_report_type_user2` FOREIGN KEY (`updated_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_report_type_status1` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci;

CREATE TABLE `report` (
    `report_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `report_type_id` INT UNSIGNED NOT NULL,
    `content_version_id` INT UNSIGNED NOT NULL,
    `article_id` INT UNSIGNED NULL,
    `description` VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL,
    `created_by` INT UNSIGNED NULL,
    `updated_at` DATETIME NULL,
    `updated_by` INT UNSIGNED NULL,
    `status_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`report_id`),
    KEY `fk_report_report_type1_idx` (`report_type_id`),
    KEY `fk_report_content_version1_idx` (`content_version_id`),
    KEY `fk_report_user1_idx` (`created_by`),
    KEY `fk_report_user2_idx` (`updated_by`),
    KEY `fk_report_status1_idx` (`status_id`),
    KEY `ix_report_article_version` (`article_id`, `content_version_id`),
    CONSTRAINT `fk_report_report_type1` FOREIGN KEY (`report_type_id`) REFERENCES `report_type` (`report_type_id`),
    CONSTRAINT `fk_report_content_version1` FOREIGN KEY (`content_version_id`) REFERENCES `content_version` (`content_version_id`),
    CONSTRAINT `fk_report_user1` FOREIGN KEY (`created_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_report_user2` FOREIGN KEY (`updated_by`) REFERENCES `user` (`user_id`),
    CONSTRAINT `fk_report_status1` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`),
    CONSTRAINT `fk_report_article` FOREIGN KEY (`article_id`) REFERENCES `article` (`article_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci;

CREATE TABLE `group_status` (
    `group_status_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL,
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`group_status_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci;

CREATE TABLE `group_status_status` (
    `group_status_id` INT UNSIGNED NOT NULL,
    `status_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`group_status_id`, `status_id`),
    KEY `fk_group_status_has_status_status1_idx` (`status_id`),
    KEY `fk_group_status_has_status_group_status1_idx` (`group_status_id`),
    CONSTRAINT `fk_group_status_has_status_group_status1` FOREIGN KEY (`group_status_id`) REFERENCES `group_status` (`group_status_id`),
    CONSTRAINT `fk_group_status_has_status_status1` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci;
