<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexFilterRequest;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\LookupResource;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Models\Product;
use App\Services\SettingService;

class LookupController extends Controller
{
    use ApiResponses;

    public function categories(IndexFilterRequest $request)
    {
        $this->authorize('products.view');

        return $this->ok(LookupResource::collection(Category::when($request->syncDate(), fn ($query, $date) => $query->where('updated_at', '>=', $date))->orderBy('name')->get()));
    }

    public function brands(IndexFilterRequest $request)
    {
        $this->authorize('products.view');

        return $this->ok(LookupResource::collection(Brand::when($request->syncDate(), fn ($query, $date) => $query->where('updated_at', '>=', $date))->orderBy('name')->get()));
    }

    public function units(IndexFilterRequest $request)
    {
        $this->authorize('products.view');

        return $this->ok(LookupResource::collection(Unit::when($request->syncDate(), fn ($query, $date) => $query->where('updated_at', '>=', $date))->orderBy('name')->get()));
    }

    public function settings(IndexFilterRequest $request, SettingService $settings)
    {
        $this->authorize('settings.view');

        $businessId = $request->user()->business_id;

        return $this->ok([
            'business' => $request->user()->business?->only(['id', 'name', 'currency', 'timezone', 'invoice_settings']),
            'branches' => LookupResource::collection(Branch::orderBy('name')->get()),
            'warehouses' => LookupResource::collection(Warehouse::orderBy('name')->get()),
            'taxes' => LookupResource::collection(Tax::orderBy('name')->get()),
            'payment_methods' => ['cash', 'card', 'bank', 'mobile_wallet', 'credit'],
            'stock' => $settings->get($businessId, 'stock', ['allow_negative_stock' => false]),
            'barcode' => $settings->get($businessId, 'barcode', ['symbology' => 'CODE128']),
            'pos' => $settings->get($businessId, 'pos', ['default_payment_method' => 'cash', 'layout' => 'grid']),
        ]);
    }

    public function masterData(IndexFilterRequest $request, SettingService $settings)
    {
        $this->authorize('products.view');
        $this->authorize('customers.view');
        $this->authorize('settings.view');

        $businessId = $request->user()->business_id;
        $syncDate = $request->syncDate();

        return $this->ok([
            'server_time' => now()->toISOString(),
            'products' => ProductResource::collection(Product::with(['tax', 'variants'])->when($syncDate, fn ($query) => $query->where('updated_at', '>=', $syncDate))->orderBy('name')->get()),
            'categories' => LookupResource::collection(Category::when($syncDate, fn ($query) => $query->where('updated_at', '>=', $syncDate))->orderBy('name')->get()),
            'brands' => LookupResource::collection(Brand::when($syncDate, fn ($query) => $query->where('updated_at', '>=', $syncDate))->orderBy('name')->get()),
            'units' => LookupResource::collection(Unit::when($syncDate, fn ($query) => $query->where('updated_at', '>=', $syncDate))->orderBy('name')->get()),
            'customers' => CustomerResource::collection(Customer::when($syncDate, fn ($query) => $query->where('updated_at', '>=', $syncDate))->orderBy('name')->get()),
            'taxes' => LookupResource::collection(Tax::when($syncDate, fn ($query) => $query->where('updated_at', '>=', $syncDate))->orderBy('name')->get()),
            'branches' => LookupResource::collection(Branch::orderBy('name')->get()),
            'warehouses' => LookupResource::collection(Warehouse::orderBy('name')->get()),
            'settings' => [
                'stock' => $settings->get($businessId, 'stock', ['allow_negative_stock' => false]),
                'barcode' => $settings->get($businessId, 'barcode', ['symbology' => 'CODE128']),
                'pos' => $settings->get($businessId, 'pos', ['default_payment_method' => 'cash', 'layout' => 'grid']),
            ],
            'payment_methods' => ['cash', 'card', 'bank', 'mobile_wallet', 'credit'],
        ], 'Master data synced');
    }
}
