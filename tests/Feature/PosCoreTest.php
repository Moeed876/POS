<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\PurchaseService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosCoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_increases_stock_and_sale_decreases_stock(): void
    {
        [$user, $warehouse, $product] = $this->tenantUserWithProduct(['purchases.create', 'sales.create']);

        $this->actingAs($user);

        app(PurchaseService::class)->create([
            'warehouse_id' => $warehouse->id,
            'items' => [['product_id' => $product->id, 'quantity' => 10, 'unit_cost' => 4]],
        ], $user->business_id, $user->id);

        $this->assertSame(10.0, app(InventoryService::class)->available($user->business_id, $warehouse->id, $product->id));

        app(SaleService::class)->create([
            'warehouse_id' => $warehouse->id,
            'items' => [['product_id' => $product->id, 'quantity' => 3, 'unit_price' => 7]],
        ], $user->business_id, $user->id);

        $this->assertSame(7.0, app(InventoryService::class)->available($user->business_id, $warehouse->id, $product->id));
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_user_cannot_see_another_business_product(): void
    {
        [$firstUser] = $this->tenantUserWithProduct(['products.view']);
        [, , $secondProduct] = $this->tenantUserWithProduct(['products.view']);

        $this->actingAs($firstUser);

        $this->assertFalse(Product::whereKey($secondProduct->id)->exists());
    }

    public function test_cashier_cannot_access_settings(): void
    {
        [$cashier] = $this->tenantUserWithProduct(['dashboard.view', 'sales.create']);

        $this->actingAs($cashier);

        $this->get('/api/v1/settings')->assertForbidden();
    }

    public function test_unauthorized_user_cannot_edit_finalized_sale(): void
    {
        [$cashier, $warehouse, $product] = $this->tenantUserWithProduct(['sales.view', 'sales.create']);
        $sale = Sale::withoutGlobalScope('business')->create([
            'business_id' => $cashier->business_id,
            'warehouse_id' => $warehouse->id,
            'created_by' => $cashier->id,
            'invoice_no' => 'SAL-TEST-1',
            'status' => 'finalized',
            'payment_status' => 'paid',
            'sale_date' => now(),
            'grand_total' => 10,
        ]);

        $this->actingAs($cashier);

        $this->assertFalse($cashier->can('sales.edit-finalized', $sale));
        $this->assertTrue($cashier->can('sales.create'));
        $this->assertSame($product->business_id, $sale->business_id);
    }

    public function test_api_login_and_logout_revokes_token(): void
    {
        [$user] = $this->tenantUserWithProduct(['dashboard.view']);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'phpunit',
        ])->assertOk();

        $token = $response->json('data.access_token');

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    private function tenantUserWithProduct(array $permissions): array
    {
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'Role '.md5(json_encode($permissions).uniqid()), 'guard_name' => 'web']);
        $role->syncPermissions($permissions);

        $business = Business::create(['name' => 'Business '.uniqid()]);
        $branch = Branch::withoutGlobalScope('business')->create(['business_id' => $business->id, 'name' => 'Main']);
        $warehouse = Warehouse::withoutGlobalScope('business')->create(['business_id' => $business->id, 'branch_id' => $branch->id, 'name' => 'Main']);
        $user = User::factory()->create([
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        $product = Product::withoutGlobalScope('business')->create([
            'business_id' => $business->id,
            'name' => 'Product '.uniqid(),
            'sku' => 'SKU-'.uniqid(),
            'barcode' => 'BC-'.uniqid(),
            'cost_price' => 4,
            'sale_price' => 7,
        ]);

        return [$user, $warehouse, $product];
    }
}
