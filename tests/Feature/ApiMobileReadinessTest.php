<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\SettingService;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ApiMobileReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_api_auth_sync_filters_barcode_sale_and_tenant_isolation(): void
    {
        [$user, $warehouse, $product] = $this->tenantUser();
        [, , $otherProduct] = $this->tenantUser();

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'ios',
        ])->assertOk();

        $token = $login->json('data.access_token');

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $user->id);

        $this->withToken($token)->getJson('/api/v1/products?per_page=5')
            ->assertOk()
            ->assertJsonPath('meta.pagination.per_page', 5)
            ->assertJsonFragment(['sku' => $product->sku]);

        $this->withToken($token)->getJson('/api/v1/products/'.$otherProduct->id)
            ->assertNotFound()
            ->assertJsonPath('message', 'Resource not found.');

        $this->withToken($token)->getJson('/api/v1/products/search?q='.$product->barcode)
            ->assertOk()
            ->assertJsonFragment(['barcode' => $product->barcode]);

        $this->withToken($token)->postJson('/api/v1/sales', [
            'warehouse_id' => $warehouse->id,
            'status' => 'finalized',
            'payment_status' => 'paid',
            'items' => [
                ['barcode' => $product->barcode, 'quantity' => 1, 'unit_price' => 20],
            ],
            'payments' => [
                ['method' => 'cash', 'amount' => 20],
            ],
        ])->assertOk()
            ->assertJsonPath('message', 'Sale created')
            ->assertJsonPath('data.items.0.product_id', $product->id);

        $this->withToken($token)->getJson('/api/v1/sales?warehouse_id='.$warehouse->id.'&status=finalized')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1);

        $this->withToken($token)->getJson('/api/v1/sync/master-data?last_synced_at='.now()->subDay()->toISOString())
            ->assertOk()
            ->assertJsonPath('message', 'Master data synced')
            ->assertJsonFragment(['payment_methods' => ['cash', 'card', 'bank', 'mobile_wallet', 'credit']]);

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    private function tenantUser(): array
    {
        foreach (PermissionCatalog::all() as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'Api Owner '.uniqid(), 'guard_name' => 'web']);
        $role->syncPermissions(PermissionCatalog::all());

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

        Category::withoutGlobalScope('business')->create([
            'business_id' => $business->id,
            'name' => 'General',
            'slug' => 'general-'.uniqid(),
        ]);

        $product = Product::withoutGlobalScope('business')->create([
            'business_id' => $business->id,
            'name' => 'Mobile Item '.uniqid(),
            'sku' => 'MOB-'.uniqid(),
            'barcode' => 'BAR-'.uniqid(),
            'cost_price' => 10,
            'sale_price' => 20,
        ]);

        app(SettingService::class)->put($business->id, 'stock', ['allow_negative_stock' => true]);

        return [$user, $warehouse, $product];
    }
}
