-- =============================================================================
-- Management Discussion — full database install (single MySQL file)
-- Tables + Spatie permissions + Admin role grant + system version
-- Safe to re-run (IF NOT EXISTS / NOT EXISTS checks).
-- Prerequisite: users, businesses, project_checklists / project_tasks exist.
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- 1) md_discussions
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `md_discussions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `business_id` int unsigned NOT NULL,
  `ref_no` varchar(40) NOT NULL,
  `discussion_date` date NOT NULL,
  `project_checklist_id` int unsigned NOT NULL,
  `project_task_id` int unsigned DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `topic` varchar(255) DEFAULT NULL,
  `minutes` text,
  `team_inputs` text,
  `management_inputs` text,
  `status` varchar(32) NOT NULL DEFAULT 'under_discussion',
  `created_by` int unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `md_discussions_business_id_index` (`business_id`),
  KEY `md_discussions_ref_no_index` (`ref_no`),
  KEY `md_discussions_project_checklist_id_index` (`project_checklist_id`),
  KEY `md_discussions_project_task_id_index` (`project_task_id`),
  KEY `md_discussions_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Upgrade older installs missing columns
SET @db := DATABASE();

SET @sql := (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE `md_discussions` ADD COLUMN `topic` varchar(255) NULL AFTER `subject`',
    'SELECT 1'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'md_discussions' AND COLUMN_NAME = 'topic'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE `md_discussions` ADD COLUMN `team_inputs` text NULL AFTER `minutes`',
    'SELECT 1'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'md_discussions' AND COLUMN_NAME = 'team_inputs'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE `md_discussions` ADD COLUMN `management_inputs` text NULL AFTER `team_inputs`',
    'SELECT 1'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'md_discussions' AND COLUMN_NAME = 'management_inputs'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 2) md_discussion_notes
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `md_discussion_notes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `md_discussion_id` int unsigned NOT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `note` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `md_discussion_notes_md_discussion_id_index` (`md_discussion_id`),
  KEY `md_discussion_notes_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3) md_discussion_user (participants pivot)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `md_discussion_user` (
  `md_discussion_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  PRIMARY KEY (`md_discussion_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4) md_decisions
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `md_decisions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `business_id` int unsigned NOT NULL,
  `ref_no` varchar(40) NOT NULL,
  `decision_date` date NOT NULL,
  `project_checklist_id` int unsigned NOT NULL,
  `project_task_id` int unsigned DEFAULT NULL,
  `md_discussion_id` int unsigned DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `recommendation` text,
  `budget` decimal(22,4) DEFAULT NULL,
  `approved_by` int unsigned DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'pending',
  `approval_note` text,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `md_decisions_business_id_index` (`business_id`),
  KEY `md_decisions_ref_no_index` (`ref_no`),
  KEY `md_decisions_project_checklist_id_index` (`project_checklist_id`),
  KEY `md_decisions_project_task_id_index` (`project_task_id`),
  KEY `md_decisions_md_discussion_id_index` (`md_discussion_id`),
  KEY `md_decisions_approved_by_index` (`approved_by`),
  KEY `md_decisions_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5) Permissions (Spatie)
-- -----------------------------------------------------------------------------
INSERT INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`)
SELECT 'management_discussion.view', 'web', NOW(), NOW()
FROM DUAL WHERE NOT EXISTS (
  SELECT 1 FROM `permissions` WHERE `name` = 'management_discussion.view' AND `guard_name` = 'web'
);

INSERT INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`)
SELECT 'management_discussion.create', 'web', NOW(), NOW()
FROM DUAL WHERE NOT EXISTS (
  SELECT 1 FROM `permissions` WHERE `name` = 'management_discussion.create' AND `guard_name` = 'web'
);

INSERT INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`)
SELECT 'management_discussion.update', 'web', NOW(), NOW()
FROM DUAL WHERE NOT EXISTS (
  SELECT 1 FROM `permissions` WHERE `name` = 'management_discussion.update' AND `guard_name` = 'web'
);

INSERT INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`)
SELECT 'management_discussion.approve', 'web', NOW(), NOW()
FROM DUAL WHERE NOT EXISTS (
  SELECT 1 FROM `permissions` WHERE `name` = 'management_discussion.approve' AND `guard_name` = 'web'
);

INSERT INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`)
SELECT 'management_discussion.delete', 'web', NOW(), NOW()
FROM DUAL WHERE NOT EXISTS (
  SELECT 1 FROM `permissions` WHERE `name` = 'management_discussion.delete' AND `guard_name` = 'web'
);

-- Admin roles get all MD permissions
INSERT INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT p.id, r.id
FROM `permissions` p
CROSS JOIN `roles` r
WHERE p.name IN (
  'management_discussion.view',
  'management_discussion.create',
  'management_discussion.update',
  'management_discussion.approve',
  'management_discussion.delete'
)
AND p.guard_name = 'web'
AND r.name LIKE '%Admin%'
AND NOT EXISTS (
  SELECT 1 FROM `role_has_permissions` rh
  WHERE rh.permission_id = p.id AND rh.role_id = r.id
);

-- -----------------------------------------------------------------------------
-- 6) Module version (UltimatePOS `system` table)
-- -----------------------------------------------------------------------------
INSERT INTO `system` (`key`, `value`)
SELECT 'managementdiscussion_version', '1.0.0'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `system` WHERE `key` = 'managementdiscussion_version'
);

SET FOREIGN_KEY_CHECKS = 1;

-- Done.
-- Tables: md_discussions, md_discussion_notes, md_discussion_user, md_decisions
