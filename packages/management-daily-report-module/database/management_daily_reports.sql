-- Management Daily Report (MDR) module
-- Run on the TARGET database (phpMyAdmin / MySQL client).
-- Requires: users table with id INT UNSIGNED (Laravel default).

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `management_daily_reports`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `management_daily_reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `report_date` DATE NOT NULL,
  `prepared_by_user_id` INT UNSIGNED NULL,
  `department` VARCHAR(255) NULL,
  `tasks_completed` JSON NULL,
  `ongoing_tasks` JSON NULL,
  `pending_tasks` JSON NULL,
  `department_updates` JSON NULL,
  `issues_risks` JSON NULL,
  `management_support_required` JSON NULL,
  `tomorrow_plan` JSON NULL,
  `created_by` INT UNSIGNED NULL,
  `updated_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `management_daily_reports_prepared_by_user_id_foreign` (`prepared_by_user_id`),
  KEY `management_daily_reports_created_by_foreign` (`created_by`),
  KEY `management_daily_reports_updated_by_foreign` (`updated_by`),
  CONSTRAINT `management_daily_reports_prepared_by_user_id_foreign` FOREIGN KEY (`prepared_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `management_daily_reports_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `management_daily_reports_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permission (Spatie Laravel Permission)
INSERT INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`)
SELECT 'management_daily_report.access', 'web', NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `permissions` WHERE `name` = 'management_daily_report.access' AND `guard_name` = 'web'
);
