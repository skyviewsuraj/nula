# Vendor Orders Menu & Permissions Setup Guide

## 📋 Overview
This guide explains how to add the `vendor_orders` menu and permissions to your Laravel application for Pharmacy, Grocery, and Florist vendors.

---

## 🗄️ Database Tables Structure

### 1. **backend_menus Table**
```sql
CREATE TABLE backend_menus (
    id INT PRIMARY KEY,
    name VARCHAR(255),
    link VARCHAR(255),
    icon VARCHAR(255),
    status TINYINT,
    parent_id INT DEFAULT 0,
    priority INT,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### 2. **permissions Table** (Spatie Laravel Permission)
```sql
CREATE TABLE permissions (
    id INT PRIMARY KEY,
    name VARCHAR(255) UNIQUE,
    guard_name VARCHAR(255) DEFAULT 'web',
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### 3. **role_has_permissions Table**
```sql
CREATE TABLE role_has_permissions (
    permission_id INT,
    role_id INT,
    PRIMARY KEY (permission_id, role_id)
);
```

---

## ✅ Implementation Done

### **Files Modified:**

1. **`database/seeders/BackendMenuTableSeeder.php`**
   - Added `vendor_orders` menu entry
   - Added `vendor_dashboard`, `manage_pharmacy`, `manage_grocery`, `manage_florist`, `manage_products` menu entries

2. **`database/seeders/RolePermissionTableSeeder.php`**
   - Added vendor_orders permissions to RESTAURANTOWNER role

3. **`database/migrations/2026_05_17_add_vendor_orders_menu_and_permissions.php`**
   - Migration file to add menu and permissions programmatically

---

## 🚀 How to Apply Changes

### **Option 1: Using Migration (Recommended)**
```bash
php artisan migrate
```

This will:
- ✅ Create vendor_orders menu in backend_menus table
- ✅ Create permissions in permissions table
- ✅ Assign permissions to roles

### **Option 2: Manual Database Queries**

#### **Add Menu to backend_menus:**
```sql
INSERT INTO backend_menus (name, link, icon, parent_id, priority, status, created_at, updated_at) 
VALUES 
('vendor_orders', 'vendor-orders', 'fas fa-dolly', 0, 89, 1, NOW(), NOW()),
('vendor_dashboard', 'vendor_dashboard', 'fas fa-chart-line', 0, 101, 1, NOW(), NOW()),
('manage_pharmacy', 'pharmacies', 'fas fa-pills', 0, 102, 1, NOW(), NOW()),
('manage_grocery', 'groceries', 'fas fa-shopping-basket', 0, 103, 1, NOW(), NOW()),
('manage_florist', 'florists', 'fas fa-flower', 0, 104, 1, NOW(), NOW()),
('manage_products', 'manage-products', 'fas fa-box', 0, 105, 1, NOW(), NOW());
```

#### **Add Permissions:**
```sql
INSERT INTO permissions (name, guard_name, created_at, updated_at) 
VALUES 
('vendor-orders', 'web', NOW(), NOW()),
('vendor-orders_create', 'web', NOW(), NOW()),
('vendor-orders_edit', 'web', NOW(), NOW()),
('vendor-orders_show', 'web', NOW(), NOW()),
('vendor-orders_delete', 'web', NOW(), NOW());
```

#### **Assign Permissions to Vendor Roles:**
```sql
-- Get role ID for RESTAURANTOWNER (usually 3)
-- Then insert into role_has_permissions table
INSERT INTO role_has_permissions (permission_id, role_id)
SELECT p.id, 3 FROM permissions p 
WHERE p.name IN ('vendor-orders', 'vendor-orders_create', 'vendor-orders_edit', 'vendor-orders_show', 'vendor-orders_delete');
```

---

## 📊 Menu Configuration

### **Vendor Orders Menu Properties:**
| Property | Value | Description |
|----------|-------|-------------|
| name | vendor_orders | Menu identifier |
| link | vendor-orders | Route URL segment |
| icon | fas fa-dolly | Font Awesome icon |
| parent_id | 0 | Top-level menu (no parent) |
| priority | 89 | Display order |
| status | 1 | Active/Enabled |

---

## 🔐 Permissions Structure

### **Standard Permission Pattern:**
```
[resource]                 # View/List permission
[resource]_create          # Create permission
[resource]_edit            # Edit permission
[resource]_show            # Show/Detail permission
[resource]_delete          # Delete permission
```

### **Vendor Orders Permissions:**
- `vendor-orders` - View list
- `vendor-orders_create` - Create new orders
- `vendor-orders_edit` - Edit orders
- `vendor-orders_show` - View order details
- `vendor-orders_delete` - Delete orders

---

## 👥 Who Has Access?

### **Pharmacy Vendors:**
- ✅ Can see vendor_orders menu
- ✅ Can view orders
- ✅ Can manage their orders

### **Grocery Vendors:**
- ✅ Can see vendor_orders menu
- ✅ Can view orders
- ✅ Can manage their orders

### **Florist Vendors:**
- ✅ Can see vendor_orders menu
- ✅ Can view orders
- ✅ Can manage their orders

### **Admin:**
- ✅ Can see all menus
- ✅ Has all permissions

### **Restaurant Owners:**
- ❌ Cannot see vendor_orders menu (unless configured separately)

---

## 🧪 Testing

### **Verify Menu Added:**
```php
// In Tinker or controller
php artisan tinker

$menu = App\Models\BackendMenu::where('name', 'vendor_orders')->first();
dd($menu);
```

### **Verify Permissions:**
```sql
SELECT * FROM permissions WHERE name LIKE 'vendor-orders%';
```

### **Verify Role Assignments:**
```sql
SELECT p.name, r.name as role_name 
FROM role_has_permissions rhp
JOIN permissions p ON rhp.permission_id = p.id
JOIN roles r ON rhp.role_id = r.id
WHERE p.name LIKE 'vendor-orders%';
```

---

## 📝 Language Keys

Add these to your language files (`resources/lang/[locale]/menu.php`):

```php
'vendor_orders' => 'Vendor Orders',
'vendor_dashboard' => 'Vendor Dashboard',
'manage_pharmacy' => 'Manage Pharmacy',
'manage_grocery' => 'Manage Grocery',
'manage_florist' => 'Manage Florist',
'manage_products' => 'Manage Products',
```

---

## 🔄 Rollback Instructions

### **If using migration:**
```bash
php artisan migrate:rollback
```

### **If using manual SQL:**
```sql
-- Remove vendor_orders menu
DELETE FROM backend_menus WHERE name IN ('vendor_orders', 'vendor_dashboard', 'manage_pharmacy', 'manage_grocery', 'manage_florist', 'manage_products');

-- Remove permissions
DELETE FROM role_has_permissions WHERE permission_id IN (SELECT id FROM permissions WHERE name LIKE 'vendor-orders%');
DELETE FROM permissions WHERE name LIKE 'vendor-orders%';
```

---

## 📚 Related Files

- [BackendMenuComposer.php](app/Http/Composers/BackendMenuComposer.php) - Menu display logic
- [sidebar.blade.php](resources/views/admin/layouts/sidebar.blade.php) - Sidebar template
- [VendorOrderController.php](app/Http/Controllers/Admin/VendorOrderController.php) - Order management
- [VendorOrder.php](app/Models/VendorOrder.php) - Data model

---

## ❓ Troubleshooting

### Menu not showing?
1. ✅ Check `backend_menus` table has the entry
2. ✅ Verify user has permission
3. ✅ Check `status = 1`
4. ✅ Clear cache: `php artisan cache:clear`

### Permissions not working?
1. ✅ Verify permission exists in `permissions` table
2. ✅ Check role has permission in `role_has_permissions`
3. ✅ Clear Laravel cache: `php artisan config:cache`

### Display issues?
1. ✅ Verify icon class exists (Font Awesome)
2. ✅ Check language files have keys
3. ✅ Clear browser cache

---

## 📞 Support

For issues or questions about this setup, refer to:
- [Laravel Documentation](https://laravel.com/docs)
- [Spatie Permission Package](https://github.com/spatie/laravel-permission)
- Project Documentation
