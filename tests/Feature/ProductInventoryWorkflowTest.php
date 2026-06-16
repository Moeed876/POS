<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductInventoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_product_purchase_and_inventory_adjustment_workflow(): void
    {
        [$user, $warehouse] = $this->userWithPermissions([
            'dashboard.view', 'products.view', 'products.create', 'products.update',
            'inventory.view', 'inventory.adjust', 'inventory.transfer',
            'suppliers.view', 'suppliers.create',
            'customers.view', 'customers.create',
            'purchases.view', 'purchases.create',
        ]);

        $this->actingAs($user)->post('/categories', ['name' => 'Medicines'])->assertRedirect();
        $this->actingAs($user)->post('/brands', ['name' => 'Acme'])->assertRedirect();
        $this->actingAs($user)->post('/units', ['name' => 'Piece', 'short_name' => 'pc', 'conversion_factor' => 1])->assertRedirect();
        $this->actingAs($user)->post('/suppliers', ['name' => 'Health Supplier'])->assertRedirect();
        $this->actingAs($user)->post('/customers', ['name' => 'Walk-in Customer', 'is_walk_in' => 1])->assertRedirect();

        $categoryId = \App\Models\Category::first()->id;
        $brandId = \App\Models\Brand::first()->id;
        $unitId = \App\Models\Unit::first()->id;

        $this->actingAs($user)->post('/products', [
            'name' => 'Vitamin C',
            'sku' => 'VIT-C',
            'barcode' => '998877',
            'type' => 'variant',
            'category_id' => $categoryId,
            'brand_id' => $brandId,
            'unit_id' => $unitId,
            'cost_price' => 4,
            'sale_price' => 7,
            'low_stock_alert' => 5,
            'track_expiry' => 1,
            'is_active' => 1,
            'variants' => [
                ['name' => '500mg', 'sku' => 'VIT-C-500', 'barcode' => '998877500', 'attributes' => 'strength:500mg', 'cost_price' => 4, 'sale_price' => 7],
            ],
        ])->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'VIT-C')->firstOrFail();
        $supplierId = \App\Models\Supplier::first()->id;

        $this->actingAs($user)->post('/purchases', [
            'warehouse_id' => $warehouse->id,
            'supplier_id' => $supplierId,
            'status' => 'received',
            'payment_status' => 'due',
            'purchase_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $product->id, 'quantity' => 12, 'unit_cost' => 4, 'batch_no' => 'B-100', 'expiry_date' => now()->addYear()->toDateString()],
            ],
        ])->assertRedirect(route('purchases.index'));

        $this->assertDatabaseHas('product_batches', ['product_id' => $product->id, 'batch_no' => 'B-100']);
        $this->assertSame(12.0, (float) StockMovement::where('product_id', $product->id)->sum('quantity'));

        $this->actingAs($user)->post('/inventory/adjust', [
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'direction' => 'out',
            'quantity' => 2,
            'unit_cost' => 4,
        ])->assertRedirect(route('inventory.ledger'));

        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'direction' => 'out', 'quantity' => 2]);
    }

    private function userWithPermissions(array $permissions): array
    {
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $role->syncPermissions($permissions);

        $business = Business::create(['name' => 'Inventory Co']);
        $branch = Branch::withoutGlobalScope('business')->create(['business_id' => $business->id, 'name' => 'Main']);
        $warehouse = Warehouse::withoutGlobalScope('business')->create(['business_id' => $business->id, 'branch_id' => $branch->id, 'name' => 'Main Warehouse']);
        $user = User::factory()->create(['business_id' => $business->id, 'branch_id' => $branch->id, 'email_verified_at' => now()]);
        $user->assignRole($role);

        return [$user, $warehouse];
    }
}
