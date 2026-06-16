<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BusinessSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_update_business_and_add_branch_and_warehouse(): void
    {
        $user = $this->owner();

        $this->actingAs($user)
            ->patch('/business/setup', [
                'name' => 'Updated POS Company',
                'phone' => '+1 555 2020',
                'address' => 'Updated address',
                'currency' => 'PKR',
                'timezone' => 'Asia/Karachi',
                'invoice_prefix' => 'UP',
                'thermal_width' => '80mm',
                'require_admin_2fa' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('businesses', ['id' => $user->business_id, 'name' => 'Updated POS Company', 'currency' => 'PKR']);

        $this->actingAs($user)
            ->post('/business/branches', [
                'name' => 'Second Branch',
                'phone' => '+1 555 3030',
                'address' => 'Second address',
            ])
            ->assertRedirect();

        $branch = Branch::withoutGlobalScope('business')->where('business_id', $user->business_id)->where('name', 'Second Branch')->firstOrFail();

        $this->actingAs($user)
            ->post('/business/warehouses', [
                'name' => 'Second Warehouse',
                'code' => 'SEC',
                'branch_id' => $branch->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('warehouses', ['business_id' => $user->business_id, 'branch_id' => $branch->id, 'name' => 'Second Warehouse']);
    }

    private function owner(): User
    {
        foreach (['settings.view', 'settings.update', 'dashboard.view'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'Business Owner', 'guard_name' => 'web']);
        $role->syncPermissions(['settings.view', 'settings.update', 'dashboard.view']);

        $business = Business::create(['name' => 'Setup Co']);
        $branch = Branch::withoutGlobalScope('business')->create(['business_id' => $business->id, 'name' => 'Main']);

        $user = User::factory()->create([
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'email_verified_at' => now(),
        ]);

        $user->assignRole($role);

        return $user;
    }
}
