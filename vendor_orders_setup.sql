-- ============================================================================
-- VENDOR ORDERS MENU & PERMISSIONS - SQL SETUP SCRIPT
-- ============================================================================
-- Use this script to manually add vendor_orders menu and permissions to database
-- Run these queries in sequence if migration approach doesn't work
-- ============================================================================

-- ============================================================================
-- 1. INSERT MENU ENTRIES INTO backend_menus TABLE
-- ============================================================================
INSERT INTO backend_menus (name, link, icon, parent_id, priority, status, created_at, updated_at) 
VALUES 
('vendor_orders', 'vendor-orders', 'fas fa-dolly', 0, 89, 1, NOW(), NOW()),
('vendor_dashboard', 'vendor_dashboard', 'fas fa-chart-line', 0, 101, 1, NOW(), NOW()),
('manage_pharmacy', 'pharmacies', 'fas fa-pills', 0, 102, 1, NOW(), NOW()),
('manage_grocery', 'groceries', 'fas fa-shopping-basket', 0, 103, 1, NOW(), NOW()),
('manage_florist', 'florists', 'fas fa-flower', 0, 104, 1, NOW(), NOW()),
('manage_products', 'manage-products', 'fas fa-box', 0, 105, 1, NOW(), NOW());

-- ============================================================================
-- 2. INSERT PERMISSIONS INTO permissions TABLE
-- ============================================================================
INSERT INTO permissions (name, guard_name, created_at, updated_at) 
VALUES 
('vendor-orders', 'web', NOW(), NOW()),
('vendor-orders_create', 'web', NOW(), NOW()),
('vendor-orders_edit', 'web', NOW(), NOW()),
('vendor-orders_show', 'web', NOW(), NOW()),
('vendor-orders_delete', 'web', NOW(), NOW())
ON DUPLICATE KEY UPDATE updated_at = NOW();

-- ============================================================================
-- 3. ASSIGN PERMISSIONS TO RESTAURANT OWNER ROLE (Role ID = 3)
-- ============================================================================
-- Get the permission IDs and insert into role_has_permissions
INSERT INTO role_has_permissions (permission_id, role_id)
SELECT p.id, 3 
FROM permissions p 
WHERE p.name IN ('vendor-orders', 'vendor-orders_create', 'vendor-orders_edit', 'vendor-orders_show', 'vendor-orders_delete')
AND NOT EXISTS (
    SELECT 1 FROM role_has_permissions rhp 
    WHERE rhp.permission_id = p.id AND rhp.role_id = 3
);

-- ============================================================================
-- 4. ASSIGN PERMISSIONS TO ADMIN ROLE (Role ID = 1)
-- ============================================================================
INSERT INTO role_has_permissions (permission_id, role_id)
SELECT p.id, 1 
FROM permissions p 
WHERE p.name IN ('vendor-orders', 'vendor-orders_create', 'vendor-orders_edit', 'vendor-orders_show', 'vendor-orders_delete')
AND NOT EXISTS (
    SELECT 1 FROM role_has_permissions rhp 
    WHERE rhp.permission_id = p.id AND rhp.role_id = 1
);

-- ============================================================================
-- 5. VERIFICATION QUERIES
-- ============================================================================

-- Check if menus were added
SELECT id, name, link, icon, priority FROM backend_menus WHERE name LIKE 'vendor%' OR name LIKE 'manage_%';

-- Check if permissions were added
SELECT id, name FROM permissions WHERE name LIKE 'vendor-orders%';

-- Check role-permission assignments
SELECT 
    p.name as permission,
    r.name as role_name,
    r.id as role_id
FROM role_has_permissions rhp
JOIN permissions p ON rhp.permission_id = p.id
JOIN roles r ON rhp.role_id = r.id
WHERE p.name LIKE 'vendor-orders%'
ORDER BY r.id, p.name;

-- ============================================================================
-- 6. CLEANUP QUERIES (If you need to remove everything)
-- ============================================================================

-- Remove permissions from role-permission table
-- DELETE FROM role_has_permissions 
-- WHERE permission_id IN (
--     SELECT id FROM permissions WHERE name LIKE 'vendor-orders%'
-- );

-- Remove permissions
-- DELETE FROM permissions WHERE name LIKE 'vendor-orders%';

-- Remove menus
-- DELETE FROM backend_menus 
-- WHERE name IN ('vendor_orders', 'vendor_dashboard', 'manage_pharmacy', 'manage_grocery', 'manage_florist', 'manage_products');

-- ============================================================================
-- 7. QUICK REFERENCE - USER ROLES
-- ============================================================================
-- Role ID 1 = Admin
-- Role ID 2 = Customer
-- Role ID 3 = Restaurant Owner (used for Pharmacy, Grocery, Florist vendors)
-- Role ID 4 = Delivery Boy

-- ============================================================================
-- END OF SCRIPT
-- ============================================================================
