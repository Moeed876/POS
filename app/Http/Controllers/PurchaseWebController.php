<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\PurchaseService;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class PurchaseWebController extends Controller
{
    public function index(): View
    {
        $this->authorize('purchases.view');

        return view('purchases.index', [
            'purchases' => Purchase::with(['supplier', 'warehouse', 'items'])->latest()->paginate(25),
        ]);
    }

    public function create(): View
    {
        $this->authorize('purchases.create');

        return view('purchases.create', [
            'suppliers' => Supplier::orderBy('name')->get(),
            'warehouses' => Warehouse::orderBy('name')->get(),
            'products' => Product::with('variants')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, PurchaseService $purchases): RedirectResponse
    {
        $this->authorize('purchases.create');

        $request->merge([
            'items' => collect($request->input('items', []))
                ->filter(fn ($item) => filled($item['product_id'] ?? null) || filled($item['quantity'] ?? null) || filled($item['unit_cost'] ?? null))
                ->values()
                ->all(),
        ]);

        $data = $request->validate([
            'warehouse_id' => ['required', 'integer'],
            'supplier_id' => ['nullable', 'integer'],
            'status' => ['required', 'in:draft,received,partial,cancelled'],
            'payment_status' => ['required', 'in:paid,partial,due'],
            'purchase_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.product_variant_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax' => ['nullable', 'numeric', 'min:0'],
            'items.*.batch_no' => ['nullable', 'string', 'max:255'],
            'items.*.expiry_date' => ['nullable', 'date'],
        ]);

        $businessId = auth()->user()->business_id;
        if (! Warehouse::withoutGlobalScope('business')->where('business_id', $businessId)->whereKey($data['warehouse_id'])->exists()) {
            throw ValidationException::withMessages(['warehouse_id' => 'Warehouse does not belong to your business.']);
        }
        if (! empty($data['supplier_id']) && ! Supplier::withoutGlobalScope('business')->where('business_id', $businessId)->whereKey($data['supplier_id'])->exists()) {
            throw ValidationException::withMessages(['supplier_id' => 'Supplier does not belong to your business.']);
        }
        foreach ($data['items'] as $index => $item) {
            if (! Product::withoutGlobalScope('business')->where('business_id', $businessId)->whereKey($item['product_id'])->exists()) {
                throw ValidationException::withMessages(["items.$index.product_id" => 'Product does not belong to your business.']);
            }
        }

        $purchases->create($data, $businessId, auth()->id());

        return redirect()->route('purchases.index')->with('status', 'purchase-created');
    }

    public function receipts(Request $request): View
    {
        $this->authorize('purchases.view');

        $purchases = Purchase::with(['supplier', 'warehouse'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.trim((string) $request->query('q')).'%';
                $query->where(function ($query) use ($term) {
                    $query->where('invoice_no', 'like', $term)
                        ->orWhereHas('supplier', fn ($query) => $query->where('name', 'like', $term));
                });
            })
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('purchase_date', '>=', $request->query('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('purchase_date', '<=', $request->query('date_to')))
            ->when($request->filled('time_from'), fn ($query) => $query->whereTime('created_at', '>=', $request->query('time_from').':00'))
            ->when($request->filled('time_to'), fn ($query) => $query->whereTime('created_at', '<=', $request->query('time_to').':59'))
            ->latest('purchase_date')
            ->paginate(25)
            ->withQueryString();

        return view('purchases.receipts', ['purchases' => $purchases]);
    }

    public function receipt(Purchase $purchase): View
    {
        $this->authorize('purchases.view');

        return view('purchases.receipt', ['purchase' => $purchase->load(['items.product', 'supplier', 'warehouse'])]);
    }

    public function return(Purchase $purchase, InventoryService $inventory): RedirectResponse
    {
        $this->authorize('purchases.return');

        abort_if($purchase->status === 'cancelled', 422, 'Purchase already cancelled.');

        if (! in_array($purchase->status, ['received', 'partial'], true)) {
            return back()->withErrors(['purchase' => 'Only received or partial purchases can be returned.']);
        }

        DB::transaction(function () use ($purchase, $inventory) {
            foreach ($purchase->items as $item) {
                $inventory->move([
                    'business_id' => $purchase->business_id,
                    'branch_id' => $purchase->branch_id,
                    'warehouse_id' => $purchase->warehouse_id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'product_batch_id' => $item->product_batch_id,
                    'created_by' => auth()->id(),
                    'reference_type' => 'purchase_return',
                    'reference_id' => $purchase->id,
                    'direction' => 'out',
                    'quantity' => $item->quantity,
                    'unit_cost' => $item->unit_cost,
                ]);
            }

            $purchase->update(['status' => 'cancelled']);
        });

        return back()->with('status', 'purchase-returned');
    }
}
