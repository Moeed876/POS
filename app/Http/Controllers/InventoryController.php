<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('inventory.view');

        $stock = StockMovement::with(['product', 'warehouse'])
            ->selectRaw("warehouse_id, product_id, sum(case when direction = 'in' then quantity else -quantity end) as quantity")
            ->groupBy('warehouse_id', 'product_id')
            ->paginate(50);

        return view('inventory.index', compact('stock'));
    }

    public function ledger(): View
    {
        $this->authorize('inventory.view');

        return view('inventory.ledger', [
            'movements' => StockMovement::with(['product', 'warehouse', 'batch'])->latest()->paginate(50),
        ]);
    }

    public function adjustForm(): View
    {
        $this->authorize('inventory.adjust');

        return view('inventory.adjust', [
            'products' => Product::orderBy('name')->get(),
            'warehouses' => Warehouse::orderBy('name')->get(),
        ]);
    }

    public function adjust(Request $request, InventoryService $inventory): RedirectResponse
    {
        $this->authorize('inventory.adjust');

        $data = $request->validate([
            'warehouse_id' => ['required', 'integer'],
            'product_id' => ['required', 'integer'],
            'direction' => ['required', 'in:in,out'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'batch_no' => ['nullable', 'string', 'max:255'],
            'expiry_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $businessId = auth()->user()->business_id;
        $this->assertOwned(Warehouse::class, $data['warehouse_id'], 'warehouse_id');
        $this->assertOwned(Product::class, $data['product_id'], 'product_id');
        $batchId = null;
        if (! empty($data['batch_no'])) {
            $batchId = ProductBatch::withoutGlobalScope('business')->firstOrCreate([
                'business_id' => $businessId,
                'product_id' => $data['product_id'],
                'product_variant_id' => null,
                'batch_no' => $data['batch_no'],
            ], ['expiry_date' => $data['expiry_date'] ?? null])->id;
        }

        $inventory->move([
            'business_id' => $businessId,
            'warehouse_id' => $data['warehouse_id'],
            'product_id' => $data['product_id'],
            'product_batch_id' => $batchId,
            'created_by' => auth()->id(),
            'reference_type' => 'stock_adjustment',
            'direction' => $data['direction'],
            'quantity' => $data['quantity'],
            'unit_cost' => $data['unit_cost'] ?? 0,
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('inventory.ledger')->with('status', 'stock-adjusted');
    }

    public function transfer(Request $request, InventoryService $inventory): RedirectResponse
    {
        $this->authorize('inventory.transfer');

        $data = $request->validate([
            'from_warehouse_id' => ['required', 'integer', 'different:to_warehouse_id'],
            'to_warehouse_id' => ['required', 'integer'],
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'gt:0'],
        ]);

        $this->assertOwned(Warehouse::class, $data['from_warehouse_id'], 'from_warehouse_id');
        $this->assertOwned(Warehouse::class, $data['to_warehouse_id'], 'to_warehouse_id');
        $this->assertOwned(Product::class, $data['product_id'], 'product_id');

        DB::transaction(function () use ($data, $inventory) {
            $businessId = auth()->user()->business_id;
            $reference = 'stock_transfer:'.now()->format('YmdHis');
            foreach ([['out', $data['from_warehouse_id']], ['in', $data['to_warehouse_id']]] as [$direction, $warehouseId]) {
                $inventory->move([
                    'business_id' => $businessId,
                    'warehouse_id' => $warehouseId,
                    'product_id' => $data['product_id'],
                    'created_by' => auth()->id(),
                    'reference_type' => $reference,
                    'direction' => $direction,
                    'quantity' => $data['quantity'],
                    'unit_cost' => 0,
                ]);
            }
        });

        return redirect()->route('inventory.ledger')->with('status', 'stock-transferred');
    }

    public function lowStock(): View
    {
        $this->authorize('inventory.view');

        return view('inventory.low-stock', ['products' => Product::where('low_stock_alert', '>', 0)->orderBy('name')->get()]);
    }

    public function expiry(): View
    {
        $this->authorize('inventory.view');

        return view('inventory.expiry', [
            'batches' => ProductBatch::with('business')->whereNotNull('expiry_date')->orderBy('expiry_date')->paginate(50),
        ]);
    }

    private function assertOwned(string $model, int $id, string $field): void
    {
        if (! $model::withoutGlobalScope('business')->where('business_id', auth()->user()->business_id)->whereKey($id)->exists()) {
            throw ValidationException::withMessages([$field => 'Selected value does not belong to your business.']);
        }
    }
}
