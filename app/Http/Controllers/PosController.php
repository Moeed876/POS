<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\SaleService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(Request $request, SettingService $settings): View
    {
        $this->authorize('sales.create');

        $businessId = $request->user()->business_id;
        $term = trim((string) $request->query('q'));

        $products = Product::with(['tax', 'variants'])
            ->where('is_active', true)
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(fn ($query) => $query->where('name', 'like', $like)->orWhere('sku', 'like', $like)->orWhere('barcode', 'like', $like));
            })
            ->orderBy('name')
            ->limit(80)
            ->get();

        $quantities = StockMovement::withoutGlobalScope('business')
            ->where('business_id', $businessId)
            ->whereIn('product_id', $products->pluck('id'))
            ->selectRaw("product_id, sum(case when direction = 'in' then quantity else -quantity end) as quantity")
            ->groupBy('product_id')
            ->pluck('quantity', 'product_id');

        $products->each(function (Product $product) use ($quantities): void {
            $product->stock_quantity = (float) ($quantities[$product->id] ?? 0);
        });

        return view('pos.index', [
            'warehouse' => Warehouse::withoutGlobalScope('business')->where('business_id', $businessId)->first(),
            'warehouses' => Warehouse::withoutGlobalScope('business')->where('business_id', $businessId)->orderBy('name')->get(),
            'customers' => Customer::withoutGlobalScope('business')->where('business_id', $businessId)->orderBy('name')->get(),
            'products' => $products,
            'heldSales' => Sale::with('items.product')->where('status', 'held')->latest()->limit(20)->get(),
            'recentSales' => Sale::latest()->limit(10)->get(),
            'allowNegativeStock' => $settings->allowNegativeStock($businessId),
            'posLayout' => data_get($settings->get($businessId, 'pos', ['layout' => 'grid']), 'layout', 'grid'),
        ]);
    }

    public function store(Request $request, SaleService $sales): RedirectResponse
    {
        $this->authorize('sales.create');

        $data = $request->validate([
            'warehouse_id' => ['required', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'status' => ['required', 'in:held,finalized'],
            'payment_status' => ['required', 'in:paid,partial,due'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,card,bank,mobile_wallet,credit'],
            'payment_amount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.product_variant_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax' => ['nullable', 'numeric', 'min:0'],
        ]);

        $data['items'] = collect($data['items'])->filter(fn ($item) => ! blank($item['product_id'] ?? null))->values()->all();
        $data['payments'] = [[
            'method' => $data['payment_method'],
            'amount' => max(0, (float) ($data['payment_amount'] ?? 0)),
        ]];

        $sale = $sales->create($data, $request->user()->business_id, $request->user()->id);

        return redirect()->route('sales.receipt', $sale)->with('status', $sale->status === 'held' ? 'sale-held' : 'sale-finalized');
    }

    public function receipts(Request $request): View
    {
        $this->authorize('sales.view');

        $sales = Sale::with(['customer', 'warehouse'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.trim((string) $request->query('q')).'%';
                $query->where(function ($query) use ($term) {
                    $query->where('invoice_no', 'like', $term)
                        ->orWhereHas('customer', fn ($query) => $query->where('name', 'like', $term));
                });
            })
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('sale_date', '>=', $request->query('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('sale_date', '<=', $request->query('date_to')))
            ->when($request->filled('time_from'), fn ($query) => $query->whereTime('sale_date', '>=', $request->query('time_from').':00'))
            ->when($request->filled('time_to'), fn ($query) => $query->whereTime('sale_date', '<=', $request->query('time_to').':59'))
            ->latest('sale_date')
            ->paginate(25)
            ->withQueryString();

        return view('pos.receipts', ['sales' => $sales]);
    }

    public function receipt(Sale $sale): View
    {
        $this->authorize('sales.view');

        return view('pos.receipt', ['sale' => $sale->load(['items.product', 'customer', 'warehouse'])]);
    }

    public function payHeld(Request $request, Sale $sale, SaleService $sales): RedirectResponse
    {
        $this->authorize('sales.create');

        $data = $request->validate([
            'payment_method' => ['required', 'in:cash,card,bank,mobile_wallet,credit'],
            'amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $sales->payHeld($sale, $request->user()->id, $data['payment_method'], (float) $data['amount']);

        return redirect()->route('sales.receipt', $sale)->with('status', 'sale-paid');
    }

    public function destroyHeld(Sale $sale): RedirectResponse
    {
        $this->authorize('sales.create');

        abort_unless($sale->status === 'held', 422, 'Only held sales can be deleted.');

        $sale->items()->delete();
        $sale->delete();

        return back()->with('status', 'held-sale-deleted');
    }

    public function return(Request $request, Sale $sale, SaleService $sales): RedirectResponse
    {
        $this->authorize('sales.return');

        $sales->return($sale, $request->user()->id);

        return back()->with('status', 'sale-returned');
    }
}
