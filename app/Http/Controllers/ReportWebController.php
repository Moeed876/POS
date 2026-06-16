<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportWebController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('reports.view');

        $from = $request->date('from')?->startOfDay();
        $to = $request->date('to')?->endOfDay();

        $sales = Sale::query()->when($from, fn ($query) => $query->where('sale_date', '>=', $from))->when($to, fn ($query) => $query->where('sale_date', '<=', $to));
        $purchases = Purchase::query()->when($from, fn ($query) => $query->whereDate('purchase_date', '>=', $from))->when($to, fn ($query) => $query->whereDate('purchase_date', '<=', $to));
        $expenses = Expense::query()->when($from, fn ($query) => $query->whereDate('expense_date', '>=', $from))->when($to, fn ($query) => $query->whereDate('expense_date', '<=', $to));

        $profit = SaleItem::whereHas('sale', function ($query) use ($from, $to) {
            $query->where('status', 'finalized')
                ->when($from, fn ($query) => $query->where('sale_date', '>=', $from))
                ->when($to, fn ($query) => $query->where('sale_date', '<=', $to));
        })->sum(\DB::raw('(unit_price - unit_cost) * quantity - discount'));

        return view('reports.index', [
            'salesTotal' => (float) (clone $sales)->sum('grand_total'),
            'purchaseTotal' => (float) (clone $purchases)->sum('grand_total'),
            'expenseTotal' => (float) (clone $expenses)->sum('amount'),
            'profit' => (float) $profit,
            'sales' => (clone $sales)->latest()->limit(20)->get(),
            'purchases' => (clone $purchases)->latest()->limit(20)->get(),
            'stock' => StockMovement::selectRaw("warehouse_id, product_id, sum(case when direction = 'in' then quantity else -quantity end) as quantity")->groupBy('warehouse_id', 'product_id')->limit(50)->get(),
            'bestSellers' => SaleItem::with('product')->selectRaw('product_id, sum(quantity) as qty, sum(line_total) as total')->groupBy('product_id')->orderByDesc('qty')->limit(10)->get(),
            'customerDue' => Customer::withSum('sales', 'grand_total')->withSum(['payments as payments_received_sum' => fn ($query) => $query->where('direction', 'received')], 'amount')->limit(20)->get(),
            'supplierDue' => Supplier::withSum('purchases', 'grand_total')->withSum(['payments as payments_paid_sum' => fn ($query) => $query->where('direction', 'paid')], 'amount')->limit(20)->get(),
            'paymentMethods' => Payment::selectRaw('method, direction, sum(amount) as total')->groupBy('method', 'direction')->get(),
        ]);
    }
}
