-- Delete all products, variations, stock, opening stock, and related data
-- WARNING: Irreversible. Backup database before running.

SET FOREIGN_KEY_CHECKS = 0;

-- Opening stock transactions (product stock entries)
DROP TEMPORARY TABLE IF EXISTS tmp_os_tx;
CREATE TEMPORARY TABLE tmp_os_tx (id INT UNSIGNED PRIMARY KEY);
INSERT INTO tmp_os_tx (id) SELECT id FROM transactions WHERE type = 'opening_stock';

DELETE tslpl FROM transaction_sell_lines_purchase_lines tslpl
INNER JOIN purchase_lines pl ON pl.id = tslpl.purchase_line_id
INNER JOIN tmp_os_tx t ON t.id = pl.transaction_id;

DELETE pl FROM purchase_lines pl INNER JOIN tmp_os_tx t ON t.id = pl.transaction_id;
DELETE FROM transaction_payments WHERE transaction_id IN (SELECT id FROM tmp_os_tx);
DELETE FROM transactions WHERE id IN (SELECT id FROM tmp_os_tx);

-- Manufacturing recipes
DELETE FROM mfg_recipe_ingredients;
DELETE FROM mfg_ingredient_groups;
DELETE FROM mfg_recipes;

-- Product links & stock
DELETE FROM discount_variations;
DELETE FROM product_costings;
DELETE FROM variation_group_prices;
DELETE FROM variation_location_details;
DELETE FROM product_locations;
DELETE FROM product_racks;
DELETE FROM res_product_modifier_sets;

-- Remaining lines (if any)
DELETE FROM transaction_sell_lines_purchase_lines;
DELETE FROM stock_adjustment_lines;
DELETE FROM transaction_sell_lines;
DELETE FROM purchase_lines;

-- Product structure
DELETE FROM product_variations;
DELETE FROM variations;
DELETE FROM products;

-- Product images (Spatie media)
DELETE FROM media WHERE model_type LIKE '%Product%';

-- Clear featured products on locations
UPDATE business_locations SET featured_products = NULL WHERE featured_products IS NOT NULL;

SET FOREIGN_KEY_CHECKS = 1;

SELECT COUNT(*) AS products_remaining FROM products;
SELECT COUNT(*) AS variations_remaining FROM variations;
SELECT COUNT(*) AS opening_stock_remaining FROM transactions WHERE type = 'opening_stock';
