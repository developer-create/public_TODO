-- Add platform_pricing column to transactions table
ALTER TABLE `transactions` ADD `platform_pricing` VARCHAR(50) NULL DEFAULT 'default' AFTER `selling_price_group_id`;

