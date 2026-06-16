<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosAccountingModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_pos_accounting_settings_and_report_modules_are_usable(): void
    {
        [$user, $warehouse, $product] = $this->tenantUser();
        $this->actingAs($user);

        foreach (['/business-setup', '/pos', '/sales/receipts', '/purchases/receipts', '/settings', '/taxes', '/payments', '/expenses', '/cash-registers', '/reports'] as $path) {
            $this->get($path)->assertOk();
        }

        $this->post('/taxes', [
            'name' => 'GST',
            'rate' => 5,
            'type' => 'exclusive',
            'is_active' => 1,
        ])->assertRedirect();

        $this->patch('/settings', [
            'allow_negative_stock' => 1,
            'barcode_symbology' => 'CODE128',
            'default_payment_method' => 'cash',
            'pos_layout' => 'grid',
            'default_tax_type' => 'exclusive',
        ])->assertRedirect();

        $this->post('/expense-categories', ['name' => 'Utilities'])->assertRedirect();
        $this->post('/expenses', [
            'amount' => 25,
            'expense_date' => now()->toDateString(),
            'notes' => 'Electricity',
        ])->assertRedirect();

        $this->post('/cash-registers/open', ['opening_cash' => 100])->assertRedirect();
        $this->patch('/cash-registers/1/close', ['closing_cash' => 125])->assertRedirect();

        $this->post('/pos/sales', [
            'warehouse_id' => $warehouse->id,
            'status' => 'finalized',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'payment_amount' => 15,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 15, 'discount' => 0, 'tax' => 0],
            ],
        ])->assertRedirect();

        $this->post('/purchases', [
            'warehouse_id' => $warehouse->id,
            'status' => 'received',
            'payment_status' => 'due',
            'purchase_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => 10, 'discount' => 0, 'tax' => 0],
            ],
        ])->assertRedirect();

        $sale = Sale::firstOrFail();

        $this->get('/sales/receipts?date_from='.$sale->sale_date->toDateString().'&date_to='.$sale->sale_date->toDateString())
            ->assertOk()
            ->assertSee($sale->invoice_no);

        $purchase = \App\Models\Purchase::firstOrFail();

        $this->get(route('purchases.receipt', $purchase))
            ->assertOk()
            ->assertSee($purchase->invoice_no);

        $this->get('/purchases/receipts?date_from='.$purchase->purchase_date->toDateString().'&date_to='.$purchase->purchase_date->toDateString())
            ->assertOk()
            ->assertSee($purchase->invoice_no);

        $this->post(route('sales.return', $sale))->assertRedirect();

        $this->assertSame('returned', $sale->fresh()->status);
        $this->assertSame(1.0, app(InventoryService::class)->available($user->business_id, $warehouse->id, $product->id));
    }

    public function test_held_sale_can_be_paid_and_product_form_creates_catalog_values(): void
    {
        [$user, $warehouse, $product] = $this->tenantUser();
        $this->actingAs($user);

        $this->post('/products', [
            'name' => 'Inline Catalog Product',
            'sku' => 'INLINE-1',
            'barcode' => 'INLINE-1',
            'type' => 'variant',
            'cost_price' => 3,
            'sale_price' => 8,
            'low_stock_alert' => 1,
            'is_active' => 1,
            'new_category_name' => 'Inline Category',
            'new_brand_name' => 'Inline Brand',
            'new_unit_name' => 'Strip',
            'new_unit_short_name' => 'STR',
            'new_unit_conversion_factor' => 1,
            'opening_stock' => 12,
            'opening_stock_warehouse_id' => $warehouse->id,
            'variants' => [
                ['name' => 'Small', 'sku' => '', 'barcode' => '', 'attributes' => 'S', 'cost_price' => 3, 'sale_price' => 8],
            ],
        ])->assertRedirect();

        $inlineProduct = Product::where('sku', 'INLINE-1')->firstOrFail();

        $this->assertDatabaseHas('categories', ['business_id' => $user->business_id, 'name' => 'Inline Category']);
        $this->assertDatabaseHas('brands', ['business_id' => $user->business_id, 'name' => 'Inline Brand']);
        $this->assertDatabaseHas('units', ['business_id' => $user->business_id, 'short_name' => 'STR']);
        $this->assertDatabaseHas('stock_movements', ['business_id' => $user->business_id, 'reference_type' => 'opening_stock', 'quantity' => 12]);
        $this->assertDatabaseHas('product_variants', ['business_id' => $user->business_id, 'product_id' => $inlineProduct->id, 'sku' => 'INLINE-1-V1']);

        $this->get(route('products.edit', $inlineProduct))
            ->assertOk()
            ->assertSee('Opening quantity');

        $this->put(route('products.update', $inlineProduct), [
            'name' => 'Inline Catalog Product',
            'sku' => 'INLINE-1',
            'barcode' => 'INLINE-1',
            'type' => 'simple',
            'cost_price' => 3,
            'sale_price' => 8,
            'low_stock_alert' => 1,
            'is_active' => 1,
            'opening_stock' => 4,
            'opening_stock_warehouse_id' => $warehouse->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('stock_movements', ['business_id' => $user->business_id, 'product_id' => $inlineProduct->id, 'reference_type' => 'opening_stock', 'direction' => 'out', 'quantity' => 8]);
        $this->assertSame(4.0, app(InventoryService::class)->available($user->business_id, $warehouse->id, $inlineProduct->id));

        $this->post('/pos/sales', [
            'warehouse_id' => $warehouse->id,
            'status' => 'held',
            'payment_status' => 'due',
            'payment_method' => 'cash',
            'payment_amount' => 0,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 15, 'discount' => 0, 'tax' => 0],
            ],
        ])->assertRedirect();

        $sale = Sale::where('status', 'held')->firstOrFail();

        $this->post(route('sales.pay-held', $sale), ['payment_method' => 'cash', 'amount' => 10])->assertRedirect();

        $this->assertSame('finalized', $sale->fresh()->status);
        $this->assertSame('partial', $sale->fresh()->payment_status);
        $this->assertDatabaseHas('payments', ['payable_id' => $sale->id, 'method' => 'cash']);
    }

    private function tenantUser(): array
    {
        foreach (\App\Support\PermissionCatalog::all() as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $role->syncPermissions(\App\Support\PermissionCatalog::all());

        $business = Business::create(['name' => 'Business']);
        $branch = Branch::withoutGlobalScope('business')->create(['business_id' => $business->id, 'name' => 'Main']);
        $warehouse = Warehouse::withoutGlobalScope('business')->create(['business_id' => $business->id, 'branch_id' => $branch->id, 'name' => 'Main']);
        $user = User::factory()->create(['business_id' => $business->id, 'branch_id' => $branch->id, 'email_verified_at' => now()]);
        $user->assignRole($role);

        $product = Product::withoutGlobalScope('business')->create([
            'business_id' => $business->id,
            'name' => 'Counter Item',
            'sku' => 'COUNTER-1',
            'barcode' => 'COUNTER-1',
            'cost_price' => 10,
            'sale_price' => 15,
        ]);

        app(SettingService::class)->put($business->id, 'stock', ['allow_negative_stock' => true]);

        return [$user, $warehouse, $product];
    }
}
