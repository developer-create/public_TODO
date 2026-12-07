-- SQL command to add platform pricing columns to products table in AkalpOne
ALTER TABLE `products`
ADD COLUMN `amazon_price` DECIMAL(22, 4) NULL AFTER `product_custom_field20`,
ADD COLUMN `meesho_price` DECIMAL(22, 4) NULL AFTER `amazon_price`,
ADD COLUMN `flipkart_price` DECIMAL(22, 4) NULL AFTER `meesho_price`,
ADD COLUMN `other_platform_price` DECIMAL(22, 4) NULL AFTER `flipkart_price`;

