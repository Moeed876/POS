<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Tax;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\AuditService;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Picqer\Barcode\BarcodeGeneratorSVG;

class ProductWebController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('products.view');

        $products = Product::with(['category', 'brand', 'unit'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->q.'%';
                $query->where(fn ($query) => $query->where('name', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('barcode', 'like', $term));
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $this->attachStockQuantities($products->getCollection());

        return view('products.index', compact('products'));
    }

    public function create(): View
    {
        $this->authorize('products.create');

        return view('products.form', $this->formData());
    }

    public function store(Request $request, AuditService $audit, InventoryService $inventory): RedirectResponse
    {
        $this->authorize('products.create');

        $data = $this->validated($request);
        $data['business_id'] = auth()->user()->business_id;
        $data = $this->resolveInlineCatalog($request, $data);
        $data['barcode'] = $data['barcode'] ?: $data['sku'];

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::create($data);
        $this->syncVariants($product, $request);
        $this->createOpeningStock($request, $product, $inventory);
        $audit->log('product.created', $product, [], $product->load('variants')->toArray(), $request);

        return redirect()->route('products.index')->with('status', 'product-saved');
    }

    public function edit(Product $product): View
    {
        $this->authorize('products.update');

        $this->attachStockQuantities(collect([$product]));

        return view('products.form', $this->formData($product));
    }

    public function update(Request $request, Product $product, AuditService $audit, InventoryService $inventory): RedirectResponse
    {
        $this->authorize('products.update');

        $old = $product->load('variants')->toArray();
        $data = $this->validated($request);
        $data = $this->resolveInlineCatalog($request, $data);
        $data['barcode'] = $data['barcode'] ?: $data['sku'];

        if ($request->hasFile('image')) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        $product->update($data);
        $this->syncVariants($product, $request);
        $this->syncOpeningStock($request, $product->fresh(), $inventory);
        $audit->log('product.updated', $product, $old, $product->fresh()->load('variants')->toArray(), $request);

        return redirect()->route('products.index')->with('status', 'product-saved');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('products.delete');
        $product->delete();

        return redirect()->route('products.index')->with('status', 'product-deleted');
    }

    public function barcode(Product $product)
    {
        $this->authorize('products.view');

        abort_unless($product->barcode, 404);

        return response((new BarcodeGeneratorSVG())->getBarcode($product->barcode, BarcodeGeneratorSVG::TYPE_CODE_128), 200, [
            'Content-Type' => 'image/svg+xml',
        ]);
    }

    private function formData(?Product $product = null): array
    {
        return [
            'product' => $product?->load('variants'),
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
            'taxes' => Tax::orderBy('name')->get(),
            'warehouses' => Warehouse::orderBy('name')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'integer'],
            'brand_id' => ['nullable', 'integer'],
            'unit_id' => ['nullable', 'integer'],
            'tax_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:simple,variant'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'low_stock_alert' => ['nullable', 'integer', 'min:0'],
            'track_expiry' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'new_category_name' => ['nullable', 'string', 'max:255'],
            'new_brand_name' => ['nullable', 'string', 'max:255'],
            'new_unit_name' => ['nullable', 'string', 'max:255'],
            'new_unit_short_name' => ['nullable', 'string', 'max:20'],
            'new_unit_conversion_factor' => ['nullable', 'numeric', 'gt:0'],
            'opening_stock' => ['nullable', 'numeric', 'min:0'],
            'opening_stock_warehouse_id' => ['nullable', 'integer'],
        ]);

        $businessId = auth()->user()->business_id;
        foreach ([Category::class => 'category_id', Brand::class => 'brand_id', Unit::class => 'unit_id', Tax::class => 'tax_id'] as $model => $field) {
            if (! empty($data[$field]) && ! $model::withoutGlobalScope('business')->where('business_id', $businessId)->whereKey($data[$field])->exists()) {
                throw ValidationException::withMessages([$field => 'Selected value does not belong to your business.']);
            }
        }

        if (! empty($data['opening_stock_warehouse_id']) && ! Warehouse::withoutGlobalScope('business')->where('business_id', $businessId)->whereKey($data['opening_stock_warehouse_id'])->exists()) {
            throw ValidationException::withMessages(['opening_stock_warehouse_id' => 'Selected warehouse does not belong to your business.']);
        }

        return $data;
    }

    private function resolveInlineCatalog(Request $request, array $data): array
    {
        $businessId = auth()->user()->business_id;

        if ($request->filled('new_category_name')) {
            $name = trim((string) $request->input('new_category_name'));
            $data['category_id'] = Category::withoutGlobalScope('business')->firstOrCreate(
                ['business_id' => $businessId, 'slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true]
            )->id;
        }

        if ($request->filled('new_brand_name')) {
            $data['brand_id'] = Brand::withoutGlobalScope('business')->firstOrCreate(
                ['business_id' => $businessId, 'name' => trim((string) $request->input('new_brand_name'))],
                ['is_active' => true]
            )->id;
        }

        if ($request->filled('new_unit_name')) {
            $name = trim((string) $request->input('new_unit_name'));
            $shortName = trim((string) ($request->input('new_unit_short_name') ?: Str::upper(Str::substr($name, 0, 6))));
            $data['unit_id'] = Unit::withoutGlobalScope('business')->firstOrCreate(
                ['business_id' => $businessId, 'short_name' => $shortName],
                [
                    'name' => $name,
                    'conversion_factor' => $request->input('new_unit_conversion_factor', 1),
                ]
            )->id;
        }

        unset($data['new_category_name'], $data['new_brand_name'], $data['new_unit_name'], $data['new_unit_short_name'], $data['new_unit_conversion_factor'], $data['opening_stock'], $data['opening_stock_warehouse_id']);

        return $data;
    }

    private function createOpeningStock(Request $request, Product $product, InventoryService $inventory): void
    {
        $quantity = (float) $request->input('opening_stock', 0);
        $warehouseId = $request->integer('opening_stock_warehouse_id') ?: $this->defaultWarehouseId($product->business_id);

        if ($quantity <= 0 || ! $warehouseId) {
            return;
        }

        $inventory->move([
            'business_id' => $product->business_id,
            'branch_id' => auth()->user()->branch_id,
            'warehouse_id' => $warehouseId,
            'product_id' => $product->id,
            'created_by' => auth()->id(),
            'reference_type' => 'opening_stock',
            'reference_id' => $product->id,
            'direction' => 'in',
            'quantity' => $quantity,
            'unit_cost' => $product->cost_price,
            'notes' => 'Opening stock from product setup',
        ]);
    }

    private function syncOpeningStock(Request $request, Product $product, InventoryService $inventory): void
    {
        if (! $request->filled('opening_stock')) {
            return;
        }

        $warehouseId = $request->integer('opening_stock_warehouse_id') ?: $this->defaultWarehouseId($product->business_id);

        if (! $warehouseId) {
            return;
        }

        $targetQuantity = (float) $request->input('opening_stock', 0);
        $currentQuantity = (float) StockMovement::withoutGlobalScope('business')
            ->where('business_id', $product->business_id)
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $product->id)
            ->selectRaw("sum(case when direction = 'in' then quantity else -quantity end) as quantity")
            ->value('quantity');

        $difference = $targetQuantity - $currentQuantity;

        if (abs($difference) < 0.0001) {
            return;
        }

        $inventory->move([
            'business_id' => $product->business_id,
            'branch_id' => auth()->user()->branch_id,
            'warehouse_id' => $warehouseId,
            'product_id' => $product->id,
            'created_by' => auth()->id(),
            'reference_type' => 'opening_stock',
            'reference_id' => $product->id,
            'direction' => $difference > 0 ? 'in' : 'out',
            'quantity' => abs($difference),
            'unit_cost' => $product->cost_price,
            'allow_negative_stock' => true,
            'notes' => 'Stock quantity updated from product edit',
        ]);
    }

    private function defaultWarehouseId(int $businessId): ?int
    {
        return Warehouse::withoutGlobalScope('business')
            ->where('business_id', $businessId)
            ->orderBy('id')
            ->value('id');
    }

    private function attachStockQuantities($products): void
    {
        $ids = $products->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        $quantities = StockMovement::withoutGlobalScope('business')
            ->where('business_id', auth()->user()->business_id)
            ->whereIn('product_id', $ids)
            ->selectRaw("product_id, sum(case when direction = 'in' then quantity else -quantity end) as quantity")
            ->groupBy('product_id')
            ->pluck('quantity', 'product_id');

        $products->each(function (Product $product) use ($quantities): void {
            $product->stock_quantity = (float) ($quantities[$product->id] ?? 0);
        });
    }

    private function syncVariants(Product $product, Request $request): void
    {
        if ($request->input('type') !== 'variant') {
            return;
        }

        foreach ($request->input('variants', []) as $index => $variant) {
            if (blank($variant['name'] ?? null)) {
                continue;
            }

            $sku = trim((string) ($variant['sku'] ?? ''));

            if ($sku === '') {
                $sku = $product->sku.'-V'.($index + 1);
            }

            ProductVariant::withoutGlobalScope('business')->updateOrCreate(
                ['business_id' => $product->business_id, 'sku' => $sku],
                [
                    'product_id' => $product->id,
                    'name' => $variant['name'],
                    'barcode' => $variant['barcode'] ?? null,
                    'attributes' => ['detail' => $variant['attributes'] ?? null],
                    'cost_price' => $variant['cost_price'] ?? null,
                    'sale_price' => $variant['sale_price'] ?? null,
                ]
            );
        }
    }
}
