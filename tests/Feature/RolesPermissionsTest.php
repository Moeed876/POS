<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_owner_can_create_custom_role_with_permissions(): void
    {
        $owner = $this->userWithPermissions(['dashboard.view', 'roles.manage', 'sales.view', 'sales.create']);

        $this->actingAs($owner)
            ->post('/roles', [
                'display_name' => 'Floor Supervisor',
                'permissions' => ['sales.view', 'sales.create'],
            ])
            ->assertRedirect(route('roles.index'));

        $role = Role::where('business_id', $owner->business_id)->where('display_name', 'Floor Supervisor')->firstOrFail();

        $this->assertFalse((bool) $role->is_system);
        $this->assertTrue($role->hasPermissionTo('sales.create'));
        $this->assertTrue($role->hasPermissionTo('sales.view'));
    }

    public function test_business_owner_cannot_edit_system_role(): void
    {
        $owner = $this->userWithPermissions(['dashboard.view', 'roles.manage']);
        $systemRole = Role::firstOrCreate(['name' => 'Cashier', 'guard_name' => 'web']);
        $systemRole->forceFill(['display_name' => 'Cashier', 'is_system' => true])->save();

        $this->actingAs($owner)
            ->get(route('roles.edit', $systemRole))
            ->assertForbidden();
    }

    public function test_super_admin_can_edit_system_role(): void
    {
        $this->seedPermissions(['dashboard.view', 'roles.manage']);

        $super = User::factory()->create([
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);

        $systemRole = Role::firstOrCreate(['name' => 'Cashier', 'guard_name' => 'web']);
        $systemRole->forceFill(['display_name' => 'Cashier', 'is_system' => true])->save();

        $this->actingAs($super)
            ->put(route('roles.update', $systemRole), [
                'display_name' => 'Cashier',
                'permissions' => ['dashboard.view'],
            ])
            ->assertRedirect(route('roles.index'));

        $this->assertTrue($systemRole->fresh()->hasPermissionTo('dashboard.view'));
    }

    private function userWithPermissions(array $permissions): User
    {
        $this->seedPermissions($permissions);

        $role = Role::firstOrCreate(['name' => 'Business Owner', 'guard_name' => 'web']);
        $role->forceFill(['display_name' => 'Business Owner', 'is_system' => true])->save();
        $role->syncPermissions($permissions);

        $business = Business::create(['name' => 'Role Test Co']);
        $branch = Branch::withoutGlobalScope('business')->create(['business_id' => $business->id, 'name' => 'Main']);

        $user = User::factory()->create([
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'email_verified_at' => now(),
        ]);

        $user->assignRole($role);

        return $user;
    }

    private function seedPermissions(array $permissions): void
    {
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
    }
}
