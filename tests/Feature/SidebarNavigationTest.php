<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SidebarNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_sidebar_tabs_render_for_authorized_user(): void
    {
        $user = $this->ownerUser();
        $this->actingAs($user);

        foreach ($this->sidebarRoutes() as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_problem_sidebar_tabs_render_with_real_rows(): void
    {
        $user = $this->ownerUser();
        $warehouse = Warehouse::withoutGlobalScope('business')->where('business_id', $user->business_id)->firstOrFail();
        $supplier = Supplier::withoutGlobalScope('business')->create([
            'business_id' => $user->business_id,
            'name' => 'Test Supplier',
            'phone' => '123',
            'opening_balance' => 10,
        ]);
        Customer::withoutGlobalScope('business')->create([
            'business_id' => $user->business_id,
            'name' => 'Test Customer',
            'phone' => '456',
            'credit_limit' => 100,
        ]);
        $product = Product::withoutGlobalScope('business')->create([
            'business_id' => $user->business_id,
            'name' => 'Test Product',
            'sku' => 'TEST-SKU',
            'barcode' => 'TEST-BARCODE',
            'cost_price' => 5,
            'sale_price' => 9,
        ]);
        Purchase::withoutGlobalScope('business')->create([
            'business_id' => $user->business_id,
            'warehouse_id' => $warehouse->id,
            'supplier_id' => $supplier->id,
            'created_by' => $user->id,
            'invoice_no' => 'PUR-TEST',
            'status' => 'draft',
            'payment_status' => 'due',
            'purchase_date' => today(),
            'grand_total' => 10,
        ]);

        $this->actingAs($user);

        $this->get(route('products.index'))->assertOk()->assertSee('Test Product');
        $this->get(route('products.barcode', $product))->assertOk();
        $this->get(route('purchases.index'))->assertOk()->assertSee('PUR-TEST');
        $this->get(route('customers.index'))->assertOk()->assertSee('Test Customer');
        $this->get(route('suppliers.index'))->assertOk()->assertSee('Test Supplier');
    }

    private function sidebarRoutes(): array
    {
        return [
            'dashboard',
            'pos.index',
            'products.index',
            'inventory.index',
            'purchases.index',
            'payments.index',
            'expenses.index',
            'reports.index',
            'taxes.index',
            'settings.edit',
            'suppliers.index',
            'customers.index',
            'business.setup',
            'roles.index',
            'profile.edit',
        ];
    }

    private function ownerUser(): User
    {
        foreach (PermissionCatalog::all() as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'Sidebar Owner', 'guard_name' => 'web']);
        $role->syncPermissions(PermissionCatalog::all());

        $business = Business::create(['name' => 'Sidebar Business', 'currency' => 'USD', 'timezone' => 'UTC']);
        $branch = Branch::withoutGlobalScope('business')->create(['business_id' => $business->id, 'name' => 'Main']);
        Warehouse::withoutGlobalScope('business')->create(['business_id' => $business->id, 'branch_id' => $branch->id, 'name' => 'Main']);

        $user = User::factory()->create([
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }
}
