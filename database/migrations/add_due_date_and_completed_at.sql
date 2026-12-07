-- ============================================================================
-- Add due_date & completed_at to essentials_to_dos and project_checklists
-- Covers migration: 2026_12_07_000002_add_due_date_and_completed_at_to_todos_and_projects
-- ============================================================================

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'essentials_to_dos' AND COLUMN_NAME = 'due_date');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `essentials_to_dos` ADD COLUMN `due_date` DATE NULL AFTER `end_date`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'essentials_to_dos' AND COLUMN_NAME = 'completed_at');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `essentials_to_dos` ADD COLUMN `completed_at` TIMESTAMP NULL DEFAULT NULL AFTER `status`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'project_checklists' AND COLUMN_NAME = 'due_date');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `project_checklists` ADD COLUMN `due_date` DATE NULL AFTER `end_date`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'project_checklists' AND COLUMN_NAME = 'completed_at');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `project_checklists` ADD COLUMN `completed_at` TIMESTAMP NULL DEFAULT NULL AFTER `manual_status`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @next_batch = COALESCE((SELECT MAX(`batch`) FROM `migrations`), 0) + 1;
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_07_000002_add_due_date_and_completed_at_to_todos_and_projects', @next_batch FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_07_000002_add_due_date_and_completed_at_to_todos_and_projects');
