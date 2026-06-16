<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
        $superAdmin = Role::where('name', 'Super Admin')->firstOrFail();
        $owner = Role::where('name', 'Business Owner')->firstOrFail();

        $business = Business::create([
            'name' => 'Demo Universal POS',
            'phone' => '+1 555 0100',
            'address' => 'Main market',
            'currency' => 'USD',
            'timezone' => 'UTC',
            'invoice_settings' => ['prefix' => 'INV', 'thermal_width' => '80mm'],
        ]);

        $branch = Branch::withoutGlobalScope('business')->create([
            'business_id' => $business->id,
            'name' => 'Main Branch',
            'phone' => '+1 555 0101',
        ]);

        $warehouse = Warehouse::withoutGlobalScope('business')->create([
            'business_id' => $business->id,
            'branch_id' => $branch->id,
            'name' => 'Main Warehouse',
            'code' => 'MAIN',
        ]);

        $user = User::factory()->create([
            'name' => 'Demo Owner',
            'email' => 'owner@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'business_id' => $business->id,
            'branch_id' => $branch->id,
        ]);

        $business->forceFill(['owner_user_id' => $user->id])->save();
        $user->assignRole($owner);

        $root = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'is_super_admin' => true,
        ]);

        $root->assignRole($superAdmin);

        $piece = Unit::withoutGlobalScope('business')->create(['business_id' => $business->id, 'name' => 'Piece', 'short_name' => 'pc']);
        $box = Unit::withoutGlobalScope('business')->create(['business_id' => $business->id, 'base_unit_id' => $piece->id, 'name' => 'Box', 'short_name' => 'box', 'conversion_factor' => 12]);
        $category = Category::withoutGlobalScope('business')->create(['business_id' => $business->id, 'name' => 'General Goods', 'slug' => 'general-goods']);
        $brand = Brand::withoutGlobalScope('business')->create(['business_id' => $business->id, 'name' => 'Generic']);
        $tax = Tax::withoutGlobalScope('business')->create(['business_id' => $business->id, 'name' => 'Sales Tax', 'rate' => 5, 'type' => 'exclusive']);

        Customer::withoutGlobalScope('business')->create(['business_id' => $business->id, 'name' => 'Walk-in Customer', 'is_walk_in' => true]);
        Supplier::withoutGlobalScope('business')->create(['business_id' => $business->id, 'name' => 'Default Supplier', 'phone' => '+1 555 0199']);

        foreach ([
            ['name' => 'USB Cable', 'sku' => 'USB-CBL-001', 'barcode' => '100000000001', 'cost_price' => 2.5, 'sale_price' => 5, 'unit_id' => $piece->id],
            ['name' => 'Pain Relief Tablet', 'sku' => 'MED-PAIN-001', 'barcode' => '100000000002', 'cost_price' => 1, 'sale_price' => 2.25, 'unit_id' => $piece->id, 'track_expiry' => true],
            ['name' => 'Rice 5kg Bag', 'sku' => 'GRC-RICE-5KG', 'barcode' => '100000000003', 'cost_price' => 8, 'sale_price' => 11.5, 'unit_id' => $box->id],
        ] as $row) {
            $product = Product::withoutGlobalScope('business')->create([
                'business_id' => $business->id,
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'unit_id' => $row['unit_id'],
                'tax_id' => $tax->id,
                'name' => $row['name'],
                'sku' => $row['sku'],
                'barcode' => $row['barcode'],
                'cost_price' => $row['cost_price'],
                'sale_price' => $row['sale_price'],
                'low_stock_alert' => 10,
                'track_expiry' => $row['track_expiry'] ?? false,
            ]);

            StockMovement::withoutGlobalScope('business')->create([
                'business_id' => $business->id,
                'branch_id' => $branch->id,
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'created_by' => $user->id,
                'reference_type' => 'opening_stock',
                'direction' => 'in',
                'quantity' => 100,
                'unit_cost' => $product->cost_price,
                'notes' => 'Seed opening stock '.Str::uuid(),
            ]);
        }
    }

}
