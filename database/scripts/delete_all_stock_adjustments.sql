-- Delete all stock adjustments and related records
SET FOREIGN_KEY_CHECKS = 0;

DROP TEMPORARY TABLE IF EXISTS tmp_sa_tx;
CREATE TEMPORARY TABLE tmp_sa_tx (id INT UNSIGNED PRIMARY KEY);
INSERT INTO tmp_sa_tx (id)
SELECT id FROM transactions WHERE type = 'stock_adjustment';

DROP TEMPORARY TABLE IF EXISTS tmp_sa_lines;
CREATE TEMPORARY TABLE tmp_sa_lines (id INT UNSIGNED PRIMARY KEY);
INSERT INTO tmp_sa_lines (id)
SELECT sal.id FROM stock_adjustment_lines sal
INNER JOIN tmp_sa_tx t ON t.id = sal.transaction_id;

-- Restore purchase line quantity_adjusted from mappings
UPDATE purchase_lines pl
INNER JOIN transaction_sell_lines_purchase_lines tslpl ON tslpl.purchase_line_id = pl.id
INNER JOIN tmp_sa_lines l ON l.id = tslpl.stock_adjustment_line_id
SET pl.quantity_adjusted = GREATEST(0, pl.quantity_adjusted - tslpl.quantity);

DELETE tslpl FROM transaction_sell_lines_purchase_lines tslpl
INNER JOIN tmp_sa_lines l ON l.id = tslpl.stock_adjustment_line_id;

DELETE sal FROM stock_adjustment_lines sal
INNER JOIN tmp_sa_tx t ON t.id = sal.transaction_id;

DELETE FROM transaction_payments WHERE transaction_id IN (SELECT id FROM tmp_sa_tx);
DELETE FROM cash_register_transactions WHERE transaction_id IN (SELECT id FROM tmp_sa_tx);
DELETE FROM account_transactions
WHERE transaction_id IN (SELECT id FROM tmp_sa_tx)
   OR transfer_transaction_id IN (SELECT id FROM tmp_sa_tx);
DELETE FROM accounting_accounts_transactions WHERE transaction_id IN (SELECT id FROM tmp_sa_tx);

DELETE FROM activity_log
WHERE subject_type LIKE '%Transaction%'
  AND subject_id IN (SELECT id FROM tmp_sa_tx);

DELETE FROM transactions WHERE id IN (SELECT id FROM tmp_sa_tx);

SET FOREIGN_KEY_CHECKS = 1;

SELECT COUNT(*) AS remaining_stock_adjustments FROM transactions WHERE type = 'stock_adjustment';
