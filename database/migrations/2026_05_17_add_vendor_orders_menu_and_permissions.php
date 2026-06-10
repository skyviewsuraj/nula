<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\BackendMenu;
use Spatie\Permission\Models\Permission;
use App\Enums\UserRole;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add vendor_orders menu to backend_menus table
        $vendorOrdersMenu = BackendMenu::where('name', 'vendor_orders')->first();
        
        if (!$vendorOrdersMenu) {
            $data = [
                [
                    'name'      => 'vendor_orders',
                    'link'      => '#',
                    'icon'      => 'fas fa-dolly',
                    'parent_id' => 0,
                    'priority'  => 250,
                    'status'    => 1,
                ],
                [
                    'name'      => 'vendor_orders_list',
                    'link'      => 'vendor-orders',
                    'icon'      => 'fas fa-dolly',
                    'parent_id' => 0,
                    'priority'  => 251,
                    'status'    => 1,
                ],
            ];

            $parentMenu = BackendMenu::create($data[0]);
            $data[1]['parent_id'] = $parentMenu->id;
            BackendMenu::create($data[1]);
        }

        // Create permissions for vendor_orders
        $permissions = [
            'vendor-orders',
            'vendor-orders_create',
            'vendor-orders_edit',
            'vendor-orders_show',
            'vendor-orders_delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Assign vendor_orders permissions to vendors (Pharmacy, Grocery, Florist)
        $vendorRoles = [UserRole::RESTAURANTOWNER]; // Adjust based on your vendor roles
        
        foreach ($vendorRoles as $roleId) {
            $role = Role::find($roleId);
            if ($role) {
                $role->givePermissionTo($permissions);
            }
        }

        // Admin gets all permissions
        $adminRole = Role::find(UserRole::ADMIN);
        if ($adminRole) {
            $adminRole->givePermissionTo($permissions);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove vendor_orders menu
        BackendMenu::where('name', 'vendor_orders')->delete();

        // Remove vendor_orders permissions
        $permissions = [
            'vendor-orders',
            'vendor-orders_create',
            'vendor-orders_edit',
            'vendor-orders_show',
            'vendor-orders_delete',
        ];

        Permission::whereIn('name', $permissions)->delete();
    }
};
