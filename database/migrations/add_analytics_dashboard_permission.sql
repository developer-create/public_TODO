-- Insert permission for Analytics Dashboard
INSERT IGNORE INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`) 
VALUES ('analytics_dashboard.view', 'web', NOW(), NOW());

-- Automatically assign permission to all Admin roles
INSERT IGNORE INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT p.id, r.id 
FROM `permissions` p 
JOIN `roles` r ON r.name LIKE 'Admin%'
WHERE p.name = 'analytics_dashboard.view';

