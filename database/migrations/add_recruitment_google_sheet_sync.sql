-- ============================================================================
-- Recruitment Google Sheet Sync & Multi-Workbook Support (Live Server SQL)
-- Covers migrations:
--   1. 2026_11_25_000002_add_google_sheet_sync_to_recruitment
--   2. 2026_11_25_000003_add_multi_workbook_sync_to_recruitment
--   3. 2026_11_25_000004_change_total_experience_to_string_on_candidates
--
-- Safe to import directly in phpMyAdmin (MySQL 5.7/8.0 & MariaDB 10.x).
-- ============================================================================

-- 1. Create `recruitment_sheet_configs` table
CREATE TABLE IF NOT EXISTS `recruitment_sheet_configs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `spreadsheet_id` varchar(191) NOT NULL DEFAULT '1EfbHaj1FW6qCxXTWPN8yAfbPphlpQ4ZL0mKJP-V5uSk',
  `spreadsheet_name` varchar(191) NOT NULL DEFAULT 'Akalp_Recruitment_Tracker_',
  `spreadsheet_url` varchar(500) NOT NULL DEFAULT 'https://docs.google.com/spreadsheets/d/1EfbHaj1FW6qCxXTWPN8yAfbPphlpQ4ZL0mKJP-V5uSk/edit?usp=drivesdk',
  `webapp_url` varchar(500) DEFAULT NULL,
  `sync_secret` varchar(120) DEFAULT NULL,
  `auto_sync_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `last_synced_at` timestamp NULL DEFAULT NULL,
  `last_sync_summary` text DEFAULT NULL,
  `last_sync_error` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Seed default Google Sheet tracker configs (only if not already present)
INSERT INTO `recruitment_sheet_configs` (`spreadsheet_id`, `spreadsheet_name`, `spreadsheet_url`, `sync_secret`, `auto_sync_enabled`, `created_at`, `updated_at`)
SELECT
  '1EfbHaj1FW6qCxXTWPN8yAfbPphlpQ4ZL0mKJP-V5uSk',
  'Akalp_Recruitment_Tracker_',
  'https://docs.google.com/spreadsheets/d/1EfbHaj1FW6qCxXTWPN8yAfbPphlpQ4ZL0mKJP-V5uSk/edit?usp=drivesdk',
  'akalp_recruit_e056d5c026fa3079',
  1,
  NOW(),
  NOW()
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `recruitment_sheet_configs` WHERE `spreadsheet_id` = '1EfbHaj1FW6qCxXTWPN8yAfbPphlpQ4ZL0mKJP-V5uSk'
);

INSERT INTO `recruitment_sheet_configs` (`spreadsheet_id`, `spreadsheet_name`, `spreadsheet_url`, `sync_secret`, `auto_sync_enabled`, `created_at`, `updated_at`)
SELECT
  '1l0BtvJ8-DVBH-2MOO7gQwcbxxChefewC',
  'JITAL_SOLUTION_Recruitment_Tracker_',
  'https://docs.google.com/spreadsheets/d/1l0BtvJ8-DVBH-2MOO7gQwcbxxChefewC/edit?usp=drivesdk&ouid=107984789279110723395&rtpof=true&sd=true',
  'jital_recruit_2eff5b7e295ad31d',
  1,
  NOW(),
  NOW()
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `recruitment_sheet_configs` WHERE `spreadsheet_id` = '1l0BtvJ8-DVBH-2MOO7gQwcbxxChefewC'
);

INSERT INTO `recruitment_sheet_configs` (`spreadsheet_id`, `spreadsheet_name`, `spreadsheet_url`, `sync_secret`, `auto_sync_enabled`, `created_at`, `updated_at`)
SELECT
  '1tMduTxo783qcNCYdaBDG7lKYJFGhQ7qZiUIn-HYyELk',
  'Coaching Project Hiring Tracker',
  'https://docs.google.com/spreadsheets/d/1tMduTxo783qcNCYdaBDG7lKYJFGhQ7qZiUIn-HYyELk/edit?usp=drivesdk',
  'coaching_recruit_e525fe218947fe99',
  1,
  NOW(),
  NOW()
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `recruitment_sheet_configs` WHERE `spreadsheet_id` = '1tMduTxo783qcNCYdaBDG7lKYJFGhQ7qZiUIn-HYyELk'
);

-- 3. Add Google Sheet sync columns to `candidates` table (idempotent)
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'candidates' AND COLUMN_NAME = 'sheet_config_id');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `candidates` ADD COLUMN `sheet_config_id` BIGINT(20) UNSIGNED NULL AFTER `job_opening_id`, ADD INDEX `candidates_sheet_config_id_index` (`sheet_config_id`)', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'candidates' AND COLUMN_NAME = 'sheet_name');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `candidates` ADD COLUMN `sheet_name` VARCHAR(150) NULL AFTER `sheet_config_id`, ADD INDEX `candidates_sheet_name_index` (`sheet_name`)', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'candidates' AND COLUMN_NAME = 'sheet_row_number');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `candidates` ADD COLUMN `sheet_row_number` INT(10) UNSIGNED NULL AFTER `sheet_name`, ADD INDEX `candidates_sheet_row_number_index` (`sheet_row_number`)', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'candidates' AND COLUMN_NAME = 'sheet_department');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `candidates` ADD COLUMN `sheet_department` VARCHAR(150) NULL AFTER `sheet_row_number`, ADD INDEX `candidates_sheet_department_index` (`sheet_department`)', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'candidates' AND COLUMN_NAME = 'sheet_sync_key');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `candidates` ADD COLUMN `sheet_sync_key` VARCHAR(191) NULL AFTER `sheet_department`, ADD INDEX `candidates_sheet_sync_key_index` (`sheet_sync_key`)', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'candidates' AND COLUMN_NAME = 'sheet_extra_data');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `candidates` ADD COLUMN `sheet_extra_data` JSON NULL AFTER `sheet_sync_key`', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'candidates' AND COLUMN_NAME = 'last_synced_at');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE `candidates` ADD COLUMN `last_synced_at` TIMESTAMP NULL DEFAULT NULL AFTER `sheet_extra_data`', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 4. Change `total_experience` column on `candidates` to VARCHAR(100)
ALTER TABLE `candidates` MODIFY `total_experience` VARCHAR(100) NULL;

-- 5. Backfill `sheet_config_id` for any already-synced candidates
UPDATE `candidates`
SET `sheet_config_id` = (
  SELECT `id` FROM `recruitment_sheet_configs`
  WHERE `spreadsheet_id` = '1EfbHaj1FW6qCxXTWPN8yAfbPphlpQ4ZL0mKJP-V5uSk'
  LIMIT 1
)
WHERE `sheet_name` IS NOT NULL AND `sheet_config_id` IS NULL;

-- 6. Mark these 3 Laravel migrations as executed in `migrations` table
SET @next_batch = COALESCE((SELECT MAX(`batch`) FROM `migrations`), 0) + 1;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_25_000002_add_google_sheet_sync_to_recruitment', @next_batch FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_25_000002_add_google_sheet_sync_to_recruitment');

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_25_000003_add_multi_workbook_sync_to_recruitment', @next_batch FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_25_000003_add_multi_workbook_sync_to_recruitment');

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_25_000004_change_total_experience_to_string_on_candidates', @next_batch FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_25_000004_change_total_experience_to_string_on_candidates');
