-- GIC baseline data for a fresh development database.
-- Import database.sql first. This file is a one-time import into the empty schema.
-- Use the mysql client's default stop-on-error behavior for batch input.
--
-- Generate two fresh Argon2id hashes with PHP's password_hash($password, PASSWORD_ARGON2ID).
-- Prepend these assignments to the import in the same MySQL session, replacing the placeholders:
--   SET @gic_demo_admin_hash = '<fresh hash for demo-admin>';
--   SET @gic_demo_admin_2_hash = '<fresh hash for demo-admin-2>';
-- Example for the mysql client: supply the SET statements followed by this file as one batch.
-- The account names and audit relationships come from the DemoAdministrators seeder.

-- Validate both password inputs and confirm that the baseline tables are empty before inserting.
CREATE TEMPORARY TABLE `gic_seed_inputs` (
    `demo_admin_hash` VARCHAR(150) NOT NULL,
    `demo_admin_2_hash` VARCHAR(150) NOT NULL,
    `baseline_is_empty` TINYINT NOT NULL,
    CONSTRAINT `gic_seed_inputs_argon2id` CHECK (
        `demo_admin_hash` LIKE '$argon2id$%'
        AND `demo_admin_2_hash` LIKE '$argon2id$%'
    ),
    CONSTRAINT `gic_seed_inputs_empty_schema` CHECK (`baseline_is_empty` = 1)
);

INSERT INTO `gic_seed_inputs` (`demo_admin_hash`, `demo_admin_2_hash`, `baseline_is_empty`)
VALUES (
    @gic_demo_admin_hash,
    @gic_demo_admin_2_hash,
    NOT EXISTS (SELECT 1 FROM `status`) AND NOT EXISTS (SELECT 1 FROM `group_status`)
);

START TRANSACTION;
SET @gic_seed_time = CURRENT_TIMESTAMP;

-- User statuses from the RegisterUserStatuses migration (2026-12-10-000002).
INSERT INTO `status` (`code`, `name`, `created_at`) VALUES
    ('ACTIVE', 'Active', @gic_seed_time),
    ('INACTIVE', 'Inactive', @gic_seed_time),
    ('DELETED', 'Deleted', @gic_seed_time);

SET @gic_active_status_id = (SELECT `status_id` FROM `status` WHERE `code` = 'ACTIVE');

-- Content workflow statuses from RegisterContentStatuses (2026-12-10-000004).
-- AddModerationWorkflow (2026-12-13-000004) names this group content_version.
INSERT INTO `status` (`code`, `name`, `created_at`) VALUES
    ('SUBMITTED', 'Submitted', @gic_seed_time),
    ('IN_REVIEW', 'In review', @gic_seed_time),
    ('REJECTED', 'Rejected', @gic_seed_time),
    ('APPROVED', 'Approved', @gic_seed_time);

INSERT INTO `group_status` (`name`, `created_at`) VALUES
    ('content_version', @gic_seed_time);
SET @gic_content_version_group_id = LAST_INSERT_ID();

INSERT INTO `group_status_status` (`group_status_id`, `status_id`)
SELECT @gic_content_version_group_id, `status_id`
FROM `status`
WHERE `code` IN ('SUBMITTED', 'IN_REVIEW', 'REJECTED', 'APPROVED');

-- AddArticleComposition (2026-12-13-000002) adds Reported and shares the workflow with articles.
INSERT INTO `status` (`code`, `name`, `created_at`) VALUES
    ('REPORTED', 'Reported', @gic_seed_time);
SET @gic_reported_status_id = LAST_INSERT_ID();

INSERT INTO `group_status_status` (`group_status_id`, `status_id`) VALUES
    (@gic_content_version_group_id, @gic_reported_status_id);

INSERT INTO `group_status` (`name`, `created_at`) VALUES
    ('article', @gic_seed_time);
SET @gic_article_group_id = LAST_INSERT_ID();

INSERT INTO `group_status_status` (`group_status_id`, `status_id`)
SELECT @gic_article_group_id, `status_id`
FROM `group_status_status`
WHERE `group_status_id` = @gic_content_version_group_id;

-- AddModerationWorkflow adds Archived only to versions and gives headers their own statuses.
INSERT INTO `status` (`code`, `name`, `created_at`) VALUES
    ('ARCHIVED', 'Archived', @gic_seed_time);
INSERT INTO `group_status_status` (`group_status_id`, `status_id`) VALUES
    (@gic_content_version_group_id, LAST_INSERT_ID());

INSERT INTO `group_status` (`name`, `created_at`) VALUES
    ('content', @gic_seed_time);
SET @gic_content_group_id = LAST_INSERT_ID();

INSERT INTO `group_status_status` (`group_status_id`, `status_id`)
SELECT @gic_content_group_id, `status_id`
FROM `status`
WHERE `code` IN ('ACTIVE', 'INACTIVE', 'DELETED');

-- Administrator role and demo users from src/app/Database/Seeds/DemoAdministrators.php.
-- As in the seeder, the first user owns the initial audit records. Defer the role's
-- creator reference for that first insert, then restore checks before creating the users.
SET @gic_previous_fk_checks = @@SESSION.FOREIGN_KEY_CHECKS;
SET SESSION FOREIGN_KEY_CHECKS = 0;
INSERT INTO `role` (`name`, `created_at`, `created_by`, `status_id`) VALUES
    ('ADMINISTRATOR', @gic_seed_time, 1, @gic_active_status_id);
SET @gic_admin_role_id = LAST_INSERT_ID();
SET SESSION FOREIGN_KEY_CHECKS = @gic_previous_fk_checks;

INSERT INTO `user` (`user_id`, `username`, `name`, `email`, `password`, `role_id`, `created_at`, `created_by`, `status_id`)
SELECT 1, 'demo-admin', 'Demo Administrator', 'demo-admin@example.test', `demo_admin_hash`,
       @gic_admin_role_id, @gic_seed_time, 1, @gic_active_status_id
FROM `gic_seed_inputs`;

INSERT INTO `user` (`username`, `name`, `email`, `password`, `role_id`, `created_at`, `created_by`, `status_id`)
SELECT 'demo-admin-2', 'Demo Administrator 2', 'demo-admin-2@example.test', `demo_admin_2_hash`,
       @gic_admin_role_id, @gic_seed_time, 1, @gic_active_status_id
FROM `gic_seed_inputs`;

-- Dashboard access from DemoAdministrators.php.
INSERT INTO `resource` (`code`, `name`, `module`, `created_at`, `created_by`, `status_id`) VALUES
    ('DASHBOARD_VIEW', 'View dashboard', 'DASHBOARD', @gic_seed_time, 1, @gic_active_status_id);

-- Resources from src/app/Config/Administration.php, registered by UserAdministration.php.
INSERT INTO `resource` (`code`, `name`, `module`, `created_at`, `created_by`, `status_id`) VALUES
    -- USER resource definitions.
    ('USER_LIST', 'List users', 'USER', @gic_seed_time, 1, @gic_active_status_id),
    ('USER_VIEW', 'View users', 'USER', @gic_seed_time, 1, @gic_active_status_id),
    ('USER_ADD', 'Add users', 'USER', @gic_seed_time, 1, @gic_active_status_id),
    ('USER_EDIT', 'Edit users', 'USER', @gic_seed_time, 1, @gic_active_status_id),
    ('USER_DELETE', 'Delete users', 'USER', @gic_seed_time, 1, @gic_active_status_id),
    -- ROLE resource definitions.
    ('ROLE_LIST', 'List roles', 'ROLE', @gic_seed_time, 1, @gic_active_status_id),
    ('ROLE_VIEW', 'View roles', 'ROLE', @gic_seed_time, 1, @gic_active_status_id),
    ('ROLE_ADD', 'Add roles', 'ROLE', @gic_seed_time, 1, @gic_active_status_id),
    ('ROLE_EDIT', 'Edit roles', 'ROLE', @gic_seed_time, 1, @gic_active_status_id),
    ('ROLE_DELETE', 'Delete roles', 'ROLE', @gic_seed_time, 1, @gic_active_status_id),
    -- CONTENT resource definitions.
    ('CONTENT_LIST', 'List content', 'CONTENT', @gic_seed_time, 1, @gic_active_status_id),
    ('CONTENT_VIEW', 'View content', 'CONTENT', @gic_seed_time, 1, @gic_active_status_id),
    ('CONTENT_ADD', 'Add content', 'CONTENT', @gic_seed_time, 1, @gic_active_status_id),
    ('CONTENT_EDIT', 'Edit content', 'CONTENT', @gic_seed_time, 1, @gic_active_status_id),
    ('CONTENT_VERSION_LIST', 'List content versions', 'CONTENT', @gic_seed_time, 1, @gic_active_status_id),
    ('CONTENT_VERSION_VIEW', 'View content versions', 'CONTENT', @gic_seed_time, 1, @gic_active_status_id),
    ('CONTENT_VERSION_ADD', 'Add content versions', 'CONTENT', @gic_seed_time, 1, @gic_active_status_id),
    ('CONTENT_VERSION_EDIT', 'Create content revisions', 'CONTENT', @gic_seed_time, 1, @gic_active_status_id),
    ('ARCHIVE_LIST', 'List active content from all authors', 'ARCHIVE', @gic_seed_time, 1, @gic_active_status_id),
    ('ARCHIVE_VIEW', 'View content details', 'ARCHIVE', @gic_seed_time, 1, @gic_active_status_id),
    ('ARCHIVE_VERSION_LIST', 'List all content versions', 'ARCHIVE', @gic_seed_time, 1, @gic_active_status_id),
    ('ARCHIVE_VERSION_VIEW', 'View and preview versions', 'ARCHIVE', @gic_seed_time, 1, @gic_active_status_id),
    ('ARCHIVE_VERSION_DOWNLOAD', 'Download version files', 'ARCHIVE', @gic_seed_time, 1, @gic_active_status_id),
    ('ARCHIVE_VERSION_ADD', 'Add versions', 'ARCHIVE', @gic_seed_time, 1, @gic_active_status_id),
    ('ARCHIVE_VERSION_EDIT', 'Create revisions from existing versions', 'ARCHIVE', @gic_seed_time, 1, @gic_active_status_id),
    -- ARTICLE resource definitions.
    ('ARTICLE_LIST', 'List articles', 'ARTICLE', @gic_seed_time, 1, @gic_active_status_id),
    ('ARTICLE_VIEW', 'View articles', 'ARTICLE', @gic_seed_time, 1, @gic_active_status_id),
    ('ARTICLE_ADD', 'Add articles', 'ARTICLE', @gic_seed_time, 1, @gic_active_status_id),
    ('ARTICLE_EDIT', 'Edit articles', 'ARTICLE', @gic_seed_time, 1, @gic_active_status_id),
    -- REVIEW resource definitions.
    ('REVIEW_CONTENT', 'Review submitted content versions', 'REVIEW', @gic_seed_time, 1, @gic_active_status_id),
    ('REVIEW_ARTICLES', 'Review submitted articles', 'REVIEW', @gic_seed_time, 1, @gic_active_status_id),
    -- REPORT resource definitions.
    ('REPORT_CONTENT', 'Review reported content versions', 'REPORT', @gic_seed_time, 1, @gic_active_status_id),
    ('REPORT_ARTICLES', 'Review reported articles', 'REPORT', @gic_seed_time, 1, @gic_active_status_id),
    -- MASTERDATA resource definitions.
    ('MASTERDATA_CONTENT_TYPE_LIST', 'List content types', 'MASTERDATA', @gic_seed_time, 1, @gic_active_status_id),
    ('MASTERDATA_CONTENT_TYPE_VIEW', 'View content types', 'MASTERDATA', @gic_seed_time, 1, @gic_active_status_id),
    ('MASTERDATA_CONTENT_TYPE_ADD', 'Add content types', 'MASTERDATA', @gic_seed_time, 1, @gic_active_status_id),
    ('MASTERDATA_CONTENT_TYPE_EDIT', 'Edit content types', 'MASTERDATA', @gic_seed_time, 1, @gic_active_status_id),
    ('MASTERDATA_CONTENT_TYPE_DELETE', 'Archive content types', 'MASTERDATA', @gic_seed_time, 1, @gic_active_status_id),
    ('MASTERDATA_REPORT_TYPE_LIST', 'List report types', 'MASTERDATA', @gic_seed_time, 1, @gic_active_status_id),
    ('MASTERDATA_REPORT_TYPE_VIEW', 'View report types', 'MASTERDATA', @gic_seed_time, 1, @gic_active_status_id),
    ('MASTERDATA_REPORT_TYPE_ADD', 'Add report types', 'MASTERDATA', @gic_seed_time, 1, @gic_active_status_id),
    ('MASTERDATA_REPORT_TYPE_EDIT', 'Edit report types', 'MASTERDATA', @gic_seed_time, 1, @gic_active_status_id),
    ('MASTERDATA_REPORT_TYPE_DELETE', 'Archive report types', 'MASTERDATA', @gic_seed_time, 1, @gic_active_status_id);

-- DemoAdministrators and UserAdministration grant all the resources above to ADMINISTRATOR.
INSERT INTO `role_resource` (`role_id`, `resource_id`)
SELECT @gic_admin_role_id, `resource_id`
FROM `resource`;

INSERT INTO `role` (`name`, `created_at`, `created_by`, `status_id`) VALUES
    ('ARCHIVIST', @gic_seed_time, 1, @gic_active_status_id);
SET @gic_archivist_id = LAST_INSERT_ID();
INSERT INTO `role_resource` (`role_id`, `resource_id`)
SELECT @gic_archivist_id, `resource_id` FROM `resource`
WHERE `code` IN ('DASHBOARD_VIEW', 'ARCHIVE_LIST', 'ARCHIVE_VIEW', 'ARCHIVE_VERSION_LIST',
                'ARCHIVE_VERSION_VIEW', 'ARCHIVE_VERSION_ADD', 'ARCHIVE_VERSION_EDIT');

-- Default content and report types from src/app/Database/Seeds/Masterdata.php.
INSERT INTO `content_type` (`code`, `name`, `created_at`, `created_by`, `status_id`) VALUES
    ('VIDEO', 'Video', @gic_seed_time, 1, @gic_active_status_id),
    ('IMAGE', 'Image', @gic_seed_time, 1, @gic_active_status_id),
    ('TEXT', 'Text', @gic_seed_time, 1, @gic_active_status_id),
    ('AUDIO', 'Audio', @gic_seed_time, 1, @gic_active_status_id);

INSERT INTO `report_type` (`code`, `name`, `created_at`, `created_by`, `status_id`) VALUES
    ('AI_REVIEW', 'AI Review', @gic_seed_time, 1, @gic_active_status_id),
    ('CONTENT_MANAGER_REVIEW', 'Content Manager Review', @gic_seed_time, 1, @gic_active_status_id),
    ('READER_REPORT', 'Reader Report', @gic_seed_time, 1, @gic_active_status_id);

COMMIT;
DROP TEMPORARY TABLE `gic_seed_inputs`;
SET @gic_demo_admin_hash = NULL, @gic_demo_admin_2_hash = NULL;
