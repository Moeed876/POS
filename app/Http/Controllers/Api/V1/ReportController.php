<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexFilterRequest;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    use ApiResponses;

    public function sales(IndexFilterRequest $request)
    {
        $this->authorize('reports.view');

        return $this->ok(Sale::query()
            ->when($request->filled('from'), fn ($query) => $query->whereDate('sale_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('sale_date', '<=', $request->date('to')))
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('warehouse_id'), fn ($query) => $query->where('warehouse_id', $request->integer('warehouse_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('customer_id'), fn ($query) => $query->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('user_id'), fn ($query) => $query->where('created_by', $request->integer('user_id')))
            ->paginate($request->integer('per_page', 50)));
    }

    public function stock(IndexFilterRequest $request)
    {
        $this->authorize('reports.view');

        return $this->ok(StockMovement::selectRaw("warehouse_id, product_id, sum(case when direction = 'in' then quantity else -quantity end) as quantity")
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('warehouse_id'), fn ($query) => $query->where('warehouse_id', $request->integer('warehouse_id')))
            ->when($request->filled('product_id'), fn ($query) => $query->where('product_id', $request->integer('product_id')))
            ->groupBy('warehouse_id', 'product_id')
            ->paginate($request->integer('per_page', 50)));
    }

    public function purchases(IndexFilterRequest $request)
    {
        $this->authorize('reports.view');

        return $this->ok(Purchase::query()
            ->when($request->filled('from'), fn ($query) => $query->whereDate('purchase_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('purchase_date', '<=', $request->date('to')))
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('warehouse_id'), fn ($query) => $query->where('warehouse_id', $request->integer('warehouse_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('supplier_id'), fn ($query) => $query->where('supplier_id', $request->integer('supplier_id')))
            ->when($request->filled('user_id'), fn ($query) => $query->where('created_by', $request->integer('user_id')))
            ->paginate($request->integer('per_page', 50)));
    }

    public function expenses(IndexFilterRequest $request)
    {
        $this->authorize('reports.view');

        return $this->ok(Expense::query()
            ->when($request->filled('from'), fn ($query) => $query->whereDate('expense_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('expense_date', '<=', $request->date('to')))
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('user_id'), fn ($query) => $query->where('created_by', $request->integer('user_id')))
            ->paginate($request->integer('per_page', 50)));
    }

    public function summary(IndexFilterRequest $request)
    {
        $this->authorize('reports.view');

        $sales = Sale::query()
            ->when($request->filled('from'), fn ($query) => $query->whereDate('sale_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('sale_date', '<=', $request->date('to')));
        $profit = SaleItem::whereHas('sale', fn ($query) => $query->where('status', 'finalized')
            ->when($request->filled('from'), fn ($query) => $query->whereDate('sale_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('sale_date', '<=', $request->date('to'))))
            ->sum(DB::raw('(unit_price - unit_cost) * quantity - discount'));

        return $this->ok([
            'sales' => (float) (clone $sales)->sum('grand_total'),
            'purchases' => (float) Purchase::query()->sum('grand_total'),
            'expenses' => (float) Expense::query()->sum('amount'),
            'profit' => (float) $profit,
            'payment_methods' => Payment::selectRaw('method, direction, sum(amount) as total')->groupBy('method', 'direction')->get(),
            'best_sellers' => SaleItem::with('product')->selectRaw('product_id, sum(quantity) as qty, sum(line_total) as total')->groupBy('product_id')->orderByDesc('qty')->limit(10)->get(),
        ]);
    }
}
