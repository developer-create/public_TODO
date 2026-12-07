-- Delete all stock transfers (sell_transfer + purchase_transfer pairs)
SET FOREIGN_KEY_CHECKS = 0;

DROP TEMPORARY TABLE IF EXISTS tmp_st_tx;
CREATE TEMPORARY TABLE tmp_st_tx (id INT UNSIGNED PRIMARY KEY);
INSERT INTO tmp_st_tx (id)
SELECT id FROM transactions
WHERE type IN ('sell_transfer', 'purchase_transfer');

-- Restore purchase line quantity_sold before removing links
UPDATE purchase_lines pl
INNER JOIN transaction_sell_lines_purchase_lines tslpl ON tslpl.purchase_line_id = pl.id
INNER JOIN transaction_sell_lines tsl ON tsl.id = tslpl.sell_line_id
INNER JOIN tmp_st_tx t ON t.id = tsl.transaction_id
SET pl.quantity_sold = GREATEST(0, pl.quantity_sold - tslpl.quantity);

DELETE tslpl FROM transaction_sell_lines_purchase_lines tslpl
INNER JOIN transaction_sell_lines tsl ON tsl.id = tslpl.sell_line_id
INNER JOIN tmp_st_tx t ON t.id = tsl.transaction_id;

DELETE slw FROM sell_line_warranties slw
INNER JOIN transaction_sell_lines tsl ON tsl.id = slw.sell_line_id
INNER JOIN tmp_st_tx t ON t.id = tsl.transaction_id;

DELETE tsl FROM transaction_sell_lines tsl
INNER JOIN tmp_st_tx t ON t.id = tsl.transaction_id;

DELETE pl FROM purchase_lines pl
INNER JOIN tmp_st_tx t ON t.id = pl.transaction_id;

DELETE FROM transaction_payments WHERE transaction_id IN (SELECT id FROM tmp_st_tx);
DELETE FROM cash_register_transactions WHERE transaction_id IN (SELECT id FROM tmp_st_tx);
DELETE FROM account_transactions
WHERE transaction_id IN (SELECT id FROM tmp_st_tx)
   OR transfer_transaction_id IN (SELECT id FROM tmp_st_tx);
DELETE FROM accounting_accounts_transactions WHERE transaction_id IN (SELECT id FROM tmp_st_tx);

DELETE FROM activity_log
WHERE subject_type LIKE '%Transaction%'
  AND subject_id IN (SELECT id FROM tmp_st_tx);

DELETE FROM transactions WHERE id IN (SELECT id FROM tmp_st_tx);

SET FOREIGN_KEY_CHECKS = 1;

SELECT type, COUNT(*) AS remaining FROM transactions WHERE type IN ('sell_transfer', 'purchase_transfer') GROUP BY type;
