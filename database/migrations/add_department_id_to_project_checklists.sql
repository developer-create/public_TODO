-- ============================================================================
-- Add department_id to project_checklists table (Live Server SQL)
-- Covers migration: 2026_12_07_000003_add_department_id_to_project_checklists_table
-- ============================================================================

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'project_checklists' AND COLUMN_NAME = 'department_id');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `project_checklists` ADD COLUMN `department_id` INT(10) UNSIGNED NULL AFTER `project_lead_id`, ADD INDEX `project_checklists_department_id_index` (`department_id`)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @next_batch = COALESCE((SELECT MAX(`batch`) FROM `migrations`), 0) + 1;
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_07_000003_add_department_id_to_project_checklists_table', @next_batch FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_07_000003_add_department_id_to_project_checklists_table');
