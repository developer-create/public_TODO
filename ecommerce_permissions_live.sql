-- Ecommerce & Sales CRM Permissions (safe / idempotent for live phpMyAdmin)
INSERT INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`)
SELECT p.name, 'web', NOW(), NOW()
FROM (
    SELECT 'ecommerce.dashboard' AS name
    UNION ALL SELECT 'ecommerce.leads'
    UNION ALL SELECT 'ecommerce.buyers'
    UNION ALL SELECT 'ecommerce.followups'
    UNION ALL SELECT 'ecommerce.product_artisan'
    UNION ALL SELECT 'ecommerce.catalogue_samples'
    UNION ALL SELECT 'ecommerce.quotations'
    UNION ALL SELECT 'ecommerce.sales_orders'
    UNION ALL SELECT 'ecommerce.dispatch'
    UNION ALL SELECT 'ecommerce.payments'
    UNION ALL SELECT 'ecommerce.returns'
    UNION ALL SELECT 'ecommerce.manage'
) p
WHERE NOT EXISTS (
    SELECT 1 FROM `permissions` existing WHERE existing.name = p.name AND existing.guard_name = 'web'
);
