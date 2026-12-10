<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class CreateGicSchema extends Migration
{
    protected $DBGroup = 'default';

    // MySQL schema from gic_10_12_26.mwb, ordered by foreign-key dependency.
    private const TABLES = [
        'status' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `status` (
                `status_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `code` VARCHAR(100) NOT NULL,
                `name` VARCHAR(45) NOT NULL,
                `created_at` DATETIME NULL,
                PRIMARY KEY (`status_id`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci
            SQL,
        'role' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `role` (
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
            ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci
            SQL,
        'user' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `user` (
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
            ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci
            SQL,
        'resource' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `resource` (
                `resource_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `code` VARCHAR(45) NOT NULL,
                `name` VARCHAR(45) NOT NULL,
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
            ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci
            SQL,
        'role_resource' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `role_resource` (
                `role_id` INT UNSIGNED NOT NULL,
                `resource_id` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`role_id`, `resource_id`),
                KEY `fk_role_has_resource_resource1_idx` (`resource_id`),
                KEY `fk_role_has_resource_role1_idx` (`role_id`),
                CONSTRAINT `fk_role_has_resource_role1` FOREIGN KEY (`role_id`) REFERENCES `role` (`role_id`),
                CONSTRAINT `fk_role_has_resource_resource1` FOREIGN KEY (`resource_id`) REFERENCES `resource` (`resource_id`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci
            SQL,
        'content_type' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `content_type` (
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
            ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci
            SQL,
        'content' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `content` (
                `content_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `content_type_id` INT UNSIGNED NOT NULL,
                `name` VARCHAR(150) NOT NULL,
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
            ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci
            SQL,
        'content_version' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `content_version` (
                `content_version_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `content_id` INT UNSIGNED NOT NULL,
                `name` VARCHAR(150) NOT NULL,
                `content` LONGTEXT NOT NULL,
                `filesize` FLOAT NOT NULL,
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
                CONSTRAINT `fk_content_version_content1` FOREIGN KEY (`content_id`) REFERENCES `content` (`content_id`),
                CONSTRAINT `fk_content_version_user1` FOREIGN KEY (`created_by`) REFERENCES `user` (`user_id`),
                CONSTRAINT `fk_content_version_user2` FOREIGN KEY (`updated_by`) REFERENCES `user` (`user_id`),
                CONSTRAINT `fk_content_version_status1` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci
            SQL,
        'article' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `article` (
                `article_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(150) NOT NULL,
                `created_at` DATETIME NOT NULL,
                `created_by` INT UNSIGNED NOT NULL,
                `updated_at` DATETIME NULL,
                `updated_by` INT UNSIGNED NULL,
                `status_id` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`article_id`),
                KEY `fk_article_user1_idx` (`created_by`),
                KEY `fk_article_user2_idx` (`updated_by`),
                KEY `fk_article_status1_idx` (`status_id`),
                CONSTRAINT `fk_article_user1` FOREIGN KEY (`created_by`) REFERENCES `user` (`user_id`),
                CONSTRAINT `fk_article_user2` FOREIGN KEY (`updated_by`) REFERENCES `user` (`user_id`),
                CONSTRAINT `fk_article_status1` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci
            SQL,
        'content_article' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `content_article` (
                `content_id` INT UNSIGNED NOT NULL,
                `article_id` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`content_id`, `article_id`),
                KEY `fk_content_has_article_article1_idx` (`article_id`),
                KEY `fk_content_has_article_content1_idx` (`content_id`),
                CONSTRAINT `fk_content_has_article_content1` FOREIGN KEY (`content_id`) REFERENCES `content` (`content_id`),
                CONSTRAINT `fk_content_has_article_article1` FOREIGN KEY (`article_id`) REFERENCES `article` (`article_id`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci
            SQL,
        'report_type' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `report_type` (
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
            ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci
            SQL,
        'report' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `report` (
                `report_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `report_type_id` INT UNSIGNED NOT NULL,
                `content_version_id` INT UNSIGNED NOT NULL,
                `description` VARCHAR(255) NOT NULL,
                `created_at` DATETIME NOT NULL,
                `created_by` INT UNSIGNED NOT NULL,
                `updated_at` DATETIME NULL,
                `updated_by` INT UNSIGNED NULL,
                `status_id` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`report_id`),
                KEY `fk_report_report_type1_idx` (`report_type_id`),
                KEY `fk_report_content_version1_idx` (`content_version_id`),
                KEY `fk_report_user1_idx` (`created_by`),
                KEY `fk_report_user2_idx` (`updated_by`),
                KEY `fk_report_status1_idx` (`status_id`),
                CONSTRAINT `fk_report_report_type1` FOREIGN KEY (`report_type_id`) REFERENCES `report_type` (`report_type_id`),
                CONSTRAINT `fk_report_content_version1` FOREIGN KEY (`content_version_id`) REFERENCES `content_version` (`content_version_id`),
                CONSTRAINT `fk_report_user1` FOREIGN KEY (`created_by`) REFERENCES `user` (`user_id`),
                CONSTRAINT `fk_report_user2` FOREIGN KEY (`updated_by`) REFERENCES `user` (`user_id`),
                CONSTRAINT `fk_report_status1` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci
            SQL,
        'group_status' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `group_status` (
                `group_status_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(150) NOT NULL,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`group_status_id`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci
            SQL,
        'group_status_status' => <<<'SQL'
            CREATE TABLE IF NOT EXISTS `group_status_status` (
                `group_status_id` INT UNSIGNED NOT NULL,
                `status_id` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`group_status_id`, `status_id`),
                KEY `fk_group_status_has_status_status1_idx` (`status_id`),
                KEY `fk_group_status_has_status_group_status1_idx` (`group_status_id`),
                CONSTRAINT `fk_group_status_has_status_group_status1` FOREIGN KEY (`group_status_id`) REFERENCES `group_status` (`group_status_id`),
                CONSTRAINT `fk_group_status_has_status_status1` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`)
            ) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8 COLLATE=utf8_general_ci
            SQL,
    ];

    public function up(): void
    {
        foreach (self::TABLES as $sql) {
            $this->execute($sql);
        }

        // Role and user reference each other, so add the role audit keys after both tables exist.
        if (! $this->hasRoleAuditKeys()) {
            $this->execute(<<<'SQL'
                ALTER TABLE `role`
                    ADD CONSTRAINT `fk_role_user1` FOREIGN KEY (`created_by`) REFERENCES `user` (`user_id`),
                    ADD CONSTRAINT `fk_role_user2` FOREIGN KEY (`updated_by`) REFERENCES `user` (`user_id`)
                SQL);
        }
    }

    public function down(): void
    {
        if ($this->hasRoleAuditKeys()) {
            $this->execute('ALTER TABLE `role` DROP FOREIGN KEY `fk_role_user1`, DROP FOREIGN KEY `fk_role_user2`');
        }

        foreach (array_reverse(array_keys(self::TABLES)) as $table) {
            $this->forge->dropTable($table, true);
        }
    }

    private function hasRoleAuditKeys(): bool
    {
        $result = $this->db->query(<<<'SQL'
            SELECT COUNT(*) AS key_count
            FROM information_schema.REFERENTIAL_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
                AND TABLE_NAME = 'role'
                AND CONSTRAINT_NAME IN ('fk_role_user1', 'fk_role_user2')
            SQL);

        if ($result === false) {
            throw new RuntimeException('Could not inspect the role audit foreign keys.');
        }

        $count = (int) $result->getRowArray()['key_count'];
        if ($count === 1) {
            throw new RuntimeException('The role table has only one audit foreign key.');
        }

        return $count === 2;
    }

    private function execute(string $sql): void
    {
        if ($this->db->query($sql) === false) {
            throw new RuntimeException('Could not apply the GIC schema migration.');
        }
    }
}
