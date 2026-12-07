-- Migrate all references from deleted business locations to location id 34 (JITAL SOLUTIONS)
-- Database: todo2
-- Run in phpMyAdmin or: mysql -u root todo2 < database/scripts/migrate_all_locations_to_34.sql

SET @target_location_id = 34;
SET FOREIGN_KEY_CHECKS = 0;

-- Preview counts (optional - comment out after verification)
-- SELECT 'transactions' AS tbl, COUNT(*) AS cnt FROM transactions WHERE location_id IS NOT NULL AND location_id != @target_location_id;
-- SELECT 'variation_location_details' AS tbl, COUNT(*) AS cnt FROM variation_location_details WHERE location_id != @target_location_id;

-- Merge variation_location_details stock into location 34
UPDATE variation_location_details t34
INNER JOIN (
    SELECT variation_id,
           MAX(product_id) AS product_id,
           MAX(product_variation_id) AS product_variation_id,
           SUM(qty_available) AS qty_sum
    FROM variation_location_details
    WHERE location_id != @target_location_id
    GROUP BY variation_id
) old ON old.variation_id = t34.variation_id
SET t34.qty_available = t34.qty_available + old.qty_sum,
    t34.updated_at = NOW()
WHERE t34.location_id = @target_location_id;

DELETE FROM variation_location_details
WHERE location_id != @target_location_id
  AND variation_id IN (
    SELECT variation_id FROM (
        SELECT variation_id FROM variation_location_details WHERE location_id = @target_location_id
    ) AS merged_variations
  );

UPDATE variation_location_details
SET location_id = @target_location_id, updated_at = NOW()
WHERE location_id != @target_location_id;

-- Merge product_locations (avoid duplicate product_id + location_id)
DELETE pl FROM product_locations pl
INNER JOIN product_locations pl34 ON pl34.product_id = pl.product_id AND pl34.location_id = @target_location_id
WHERE pl.location_id != @target_location_id;

UPDATE product_locations SET location_id = @target_location_id WHERE location_id != @target_location_id;

-- Standard tables: point all non-34 location_id to 34
UPDATE transactions SET location_id = @target_location_id WHERE location_id IS NOT NULL AND location_id != @target_location_id;
UPDATE users SET location_id = @target_location_id WHERE location_id IS NOT NULL AND location_id != @target_location_id;
UPDATE contacts SET location_id = @target_location_id WHERE location_id IS NOT NULL AND location_id != @target_location_id;
UPDATE cash_registers SET location_id = @target_location_id WHERE location_id IS NOT NULL AND location_id != @target_location_id;
UPDATE bookings SET location_id = @target_location_id WHERE location_id != @target_location_id;
UPDATE discounts SET location_id = @target_location_id WHERE location_id IS NOT NULL AND location_id != @target_location_id;
UPDATE res_tables SET location_id = @target_location_id WHERE location_id != @target_location_id;
UPDATE product_racks SET location_id = @target_location_id WHERE location_id != @target_location_id;
UPDATE assets SET location_id = @target_location_id WHERE location_id IS NOT NULL AND location_id != @target_location_id;
UPDATE branch_capital SET location_id = @target_location_id WHERE location_id IS NOT NULL AND location_id != @target_location_id;
UPDATE journal_entries SET location_id = @target_location_id WHERE location_id IS NOT NULL AND location_id != @target_location_id;
UPDATE essentials_holidays SET location_id = @target_location_id WHERE location_id IS NOT NULL AND location_id != @target_location_id;
UPDATE essentials_messages SET location_id = @target_location_id WHERE location_id IS NOT NULL AND location_id != @target_location_id;
UPDATE essentials_payroll_groups SET location_id = @target_location_id WHERE location_id IS NOT NULL AND location_id != @target_location_id;

-- User location permissions (Spatie): grant location.34 to users who had any old location.* permission
INSERT IGNORE INTO model_has_permissions (permission_id, model_type, model_id)
SELECT p34.id, mhp.model_type, mhp.model_id
FROM model_has_permissions mhp
INNER JOIN permissions p ON p.id = mhp.permission_id AND p.name LIKE 'location.%' AND p.name != CONCAT('location.', @target_location_id)
CROSS JOIN permissions p34 ON p34.name = CONCAT('location.', @target_location_id);

DELETE mhp FROM model_has_permissions mhp
INNER JOIN permissions p ON p.id = mhp.permission_id
WHERE p.name LIKE 'location.%' AND p.name != CONCAT('location.', @target_location_id);

INSERT IGNORE INTO role_has_permissions (permission_id, role_id)
SELECT p34.id, rhp.role_id
FROM role_has_permissions rhp
INNER JOIN permissions p ON p.id = rhp.permission_id AND p.name LIKE 'location.%' AND p.name != CONCAT('location.', @target_location_id)
CROSS JOIN permissions p34 ON p34.name = CONCAT('location.', @target_location_id);

DELETE rhp FROM role_has_permissions rhp
INNER JOIN permissions p ON p.id = rhp.permission_id
WHERE p.name LIKE 'location.%' AND p.name != CONCAT('location.', @target_location_id);

SET FOREIGN_KEY_CHECKS = 1;

-- Summary after run
SELECT 'transactions' AS table_name, COUNT(*) AS rows_with_location_34 FROM transactions WHERE location_id = @target_location_id
UNION ALL SELECT 'users', COUNT(*) FROM users WHERE location_id = @target_location_id
UNION ALL SELECT 'variation_location_details', COUNT(*) FROM variation_location_details WHERE location_id = @target_location_id
UNION ALL SELECT 'contacts', COUNT(*) FROM contacts WHERE location_id = @target_location_id;
