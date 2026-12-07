-- Remove sell, purchase, purchase order, sales order, expense (and related returns)
-- Database: todo2
-- WARNING: Irreversible. Backup database before running.

SET FOREIGN_KEY_CHECKS = 0;

DROP TEMPORARY TABLE IF EXISTS tmp_tx_delete;
CREATE TEMPORARY TABLE tmp_tx_delete (id INT UNSIGNED PRIMARY KEY);
INSERT INTO tmp_tx_delete (id)
SELECT id FROM transactions
WHERE type IN (
    'sell',
    'purchase',
    'purchase_order',
    'sales_order',
    'expense',
    'sell_return',
    'purchase_return'
);

-- Child / linked rows
DELETE tslpl FROM transaction_sell_lines_purchase_lines tslpl
INNER JOIN transaction_sell_lines tsl ON tsl.id = tslpl.sell_line_id
INNER JOIN tmp_tx_delete t ON t.id = tsl.transaction_id;

DELETE tslpl FROM transaction_sell_lines_purchase_lines tslpl
INNER JOIN purchase_lines pl ON pl.id = tslpl.purchase_line_id
INNER JOIN tmp_tx_delete t ON t.id = pl.transaction_id;

DELETE slw FROM sell_line_warranties slw
INNER JOIN transaction_sell_lines tsl ON tsl.id = slw.sell_line_id
INNER JOIN tmp_tx_delete t ON t.id = tsl.transaction_id;

DELETE FROM transaction_payments WHERE transaction_id IN (SELECT id FROM tmp_tx_delete);

DELETE crt FROM cash_register_transactions crt
INNER JOIN tmp_tx_delete t ON t.id = crt.transaction_id;

DELETE FROM account_transactions
WHERE transaction_id IN (SELECT id FROM tmp_tx_delete)
   OR transfer_transaction_id IN (SELECT id FROM tmp_tx_delete);

DELETE FROM accounting_accounts_transactions
WHERE transaction_id IN (SELECT id FROM tmp_tx_delete);

DELETE epg FROM essentials_payroll_group_transactions epg
INNER JOIN tmp_tx_delete t ON t.id = epg.transaction_id;

DELETE pil FROM pjt_invoice_lines pil
INNER JOIN tmp_tx_delete t ON t.id = pil.transaction_id;

DELETE FROM activity_log
WHERE subject_type LIKE '%Transaction%'
  AND subject_id IN (SELECT id FROM tmp_tx_delete);

DELETE tsl FROM transaction_sell_lines tsl
INNER JOIN tmp_tx_delete t ON t.id = tsl.transaction_id;

DELETE pl FROM purchase_lines pl
INNER JOIN tmp_tx_delete t ON t.id = pl.transaction_id;

DELETE FROM transactions WHERE id IN (SELECT id FROM tmp_tx_delete);

-- Reset stock & contact balances for a clean module state
UPDATE variation_location_details SET qty_available = 0, updated_at = NOW();
UPDATE contacts SET balance = 0;

SET FOREIGN_KEY_CHECKS = 1;

SELECT type, COUNT(*) AS remaining_count
FROM transactions
GROUP BY type
ORDER BY type;
