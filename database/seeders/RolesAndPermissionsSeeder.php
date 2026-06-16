<?php

namespace Database\Seeders;

use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionCatalog::all() as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        foreach (['Super Admin', 'Business Owner', 'Admin', 'Manager', 'Cashier', 'Accountant', 'Inventory Staff'] as $name) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            $role->forceFill([
                'business_id' => null,
                'display_name' => $name,
                'is_system' => true,
            ])->save();
            $role->syncPermissions(PermissionCatalog::forRole($name));
        }

        $super = User::firstOrCreate(
            ['email' => 'super@example.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $super->forceFill(['is_super_admin' => true])->save();
        $super->assignRole('Super Admin');
    }
}
