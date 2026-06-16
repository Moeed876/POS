<?php

use App\Http\Controllers\BusinessSetupController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerWebController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductWebController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportWebController;
use App\Http\Controllers\PurchaseWebController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SupplierWebController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\UnitController;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Support\LanguageCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/language', function (Request $request) {
    $data = $request->validate([
        'locale' => ['required', 'in:'.implode(',', LanguageCatalog::codes())],
        'redirect_to' => ['nullable', 'string', 'max:2048'],
    ]);

    $request->session()->put('locale', $data['locale']);

    return redirect()->to($data['redirect_to'] ?: url()->previous())
        ->withCookie(cookie('locale', $data['locale'], 60 * 24 * 365));
})->name('language.update');

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $businessId = auth()->user()->business_id;

    return view('dashboard', [
        'todaySales' => Sale::withoutGlobalScope('business')->where('business_id', $businessId)->whereDate('sale_date', today())->sum('grand_total'),
        'todayPurchases' => Purchase::withoutGlobalScope('business')->where('business_id', $businessId)->whereDate('purchase_date', today())->sum('grand_total'),
        'todayProfit' => SaleItem::withoutGlobalScope('business')
            ->where('business_id', $businessId)
            ->whereHas('sale', fn ($query) => $query->withoutGlobalScope('business')->where('business_id', $businessId)->whereDate('sale_date', today())->where('status', 'finalized'))
            ->sum(DB::raw('(unit_price - unit_cost) * quantity - discount')),
        'duePayments' => Sale::withoutGlobalScope('business')->where('business_id', $businessId)->where('payment_status', 'due')->sum('grand_total')
            + Purchase::withoutGlobalScope('business')->where('business_id', $businessId)->where('payment_status', 'due')->sum('grand_total'),
        'todayExpenses' => Expense::withoutGlobalScope('business')->where('business_id', $businessId)->whereDate('expense_date', today())->sum('amount'),
        'stockValue' => StockMovement::withoutGlobalScope('business')->where('business_id', $businessId)->where('direction', 'in')->sum(DB::raw('quantity * unit_cost')),
        'lowStockCount' => Product::withoutGlobalScope('business')->where('business_id', $businessId)->where('low_stock_alert', '>', 0)->count(),
        'recentSales' => Sale::withoutGlobalScope('business')->where('business_id', $businessId)->latest()->limit(8)->get(),
        'paymentMethods' => Payment::withoutGlobalScope('business')->where('business_id', $businessId)->whereDate('paid_at', today())->selectRaw('method, sum(amount) as total')->groupBy('method')->get(),
    ]);
})->middleware(['auth', 'verified', 'can:dashboard.view'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/business/setup', [BusinessSetupController::class, 'edit'])->middleware('verified')->name('business.edit');
    Route::get('/business-setup', [BusinessSetupController::class, 'edit'])->middleware('verified')->name('business.setup');
    Route::patch('/business/setup', [BusinessSetupController::class, 'update'])->middleware('verified')->name('business.update');
    Route::post('/business/branches', [BusinessSetupController::class, 'storeBranch'])->middleware('verified')->name('business.branches.store');
    Route::post('/business/warehouses', [BusinessSetupController::class, 'storeWarehouse'])->middleware('verified')->name('business.warehouses.store');

    Route::resource('roles', RoleController::class)
        ->except(['show'])
        ->middleware(['verified', 'can:roles.manage']);

    Route::resource('products', ProductWebController::class)->except(['show'])->middleware(['verified']);
    Route::get('products/{product}/barcode', [ProductWebController::class, 'barcode'])->middleware(['verified', 'can:products.view'])->name('products.barcode');
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy'])->middleware(['verified']);
    Route::resource('brands', BrandController::class)->only(['index', 'store', 'update', 'destroy'])->middleware(['verified']);
    Route::resource('units', UnitController::class)->only(['index', 'store', 'update', 'destroy'])->middleware(['verified']);
    Route::resource('customers', CustomerWebController::class)->only(['index', 'store', 'update', 'destroy'])->middleware(['verified']);
    Route::resource('suppliers', SupplierWebController::class)->only(['index', 'store', 'update', 'destroy'])->middleware(['verified']);
    Route::resource('purchases', PurchaseWebController::class)->only(['index', 'create', 'store'])->middleware(['verified']);
    Route::get('purchases/receipts', [PurchaseWebController::class, 'receipts'])->middleware(['verified', 'can:purchases.view'])->name('purchases.receipts');
    Route::get('purchases/{purchase}/receipt', [PurchaseWebController::class, 'receipt'])->middleware(['verified', 'can:purchases.view'])->name('purchases.receipt');
    Route::post('purchases/{purchase}/return', [PurchaseWebController::class, 'return'])->middleware(['verified', 'can:purchases.return'])->name('purchases.return');
    Route::get('inventory', [InventoryController::class, 'index'])->middleware(['verified', 'can:inventory.view'])->name('inventory.index');
    Route::get('inventory/ledger', [InventoryController::class, 'ledger'])->middleware(['verified', 'can:inventory.view'])->name('inventory.ledger');
    Route::get('inventory/adjust', fn () => redirect()->route('inventory.index'))->middleware(['verified', 'can:inventory.view'])->name('inventory.adjust');
    Route::post('inventory/adjust', [InventoryController::class, 'adjust'])->middleware(['verified', 'can:inventory.adjust'])->name('inventory.adjust.store');
    Route::post('inventory/transfer', [InventoryController::class, 'transfer'])->middleware(['verified', 'can:inventory.transfer'])->name('inventory.transfer.store');
    Route::get('inventory/low-stock', [InventoryController::class, 'lowStock'])->middleware(['verified', 'can:inventory.view'])->name('inventory.low-stock');
    Route::get('inventory/expiry', [InventoryController::class, 'expiry'])->middleware(['verified', 'can:inventory.view'])->name('inventory.expiry');

    Route::get('pos', [PosController::class, 'index'])->middleware(['verified', 'can:sales.create'])->name('pos.index');
    Route::post('pos/sales', [PosController::class, 'store'])->middleware(['verified', 'can:sales.create'])->name('pos.sales.store');
    Route::get('sales/receipts', [PosController::class, 'receipts'])->middleware(['verified', 'can:sales.view'])->name('sales.receipts');
    Route::get('sales/{sale}/receipt', [PosController::class, 'receipt'])->middleware(['verified', 'can:sales.view'])->name('sales.receipt');
    Route::post('sales/{sale}/pay-held', [PosController::class, 'payHeld'])->middleware(['verified', 'can:sales.create'])->name('sales.pay-held');
    Route::delete('sales/{sale}/held', [PosController::class, 'destroyHeld'])->middleware(['verified', 'can:sales.create'])->name('sales.held.destroy');
    Route::post('sales/{sale}/return', [PosController::class, 'return'])->middleware(['verified', 'can:sales.return'])->name('sales.return');

    Route::resource('taxes', TaxController::class)->only(['index', 'store', 'update', 'destroy'])->middleware(['verified']);
    Route::get('settings', [SettingsController::class, 'edit'])->middleware(['verified', 'can:settings.view'])->name('settings.edit');
    Route::patch('settings', [SettingsController::class, 'update'])->middleware(['verified', 'can:settings.update'])->name('settings.update');
    Route::get('payments', [PaymentController::class, 'index'])->middleware(['verified', 'can:payments.view'])->name('payments.index');
    Route::post('payments', [PaymentController::class, 'store'])->middleware(['verified', 'can:payments.create'])->name('payments.store');
    Route::get('expenses', [ExpenseController::class, 'index'])->middleware(['verified', 'can:expenses.view'])->name('expenses.index');
    Route::post('expenses', [ExpenseController::class, 'store'])->middleware(['verified', 'can:expenses.create'])->name('expenses.store');
    Route::post('expense-categories', [ExpenseController::class, 'storeCategory'])->middleware(['verified', 'can:expenses.create'])->name('expense-categories.store');
    Route::get('cash-registers', [CashRegisterController::class, 'index'])->middleware(['verified', 'can:payments.view'])->name('cash-registers.index');
    Route::post('cash-registers/open', [CashRegisterController::class, 'open'])->middleware(['verified', 'can:payments.create'])->name('cash-registers.open');
    Route::patch('cash-registers/{cashRegister}/close', [CashRegisterController::class, 'close'])->middleware(['verified', 'can:payments.create'])->name('cash-registers.close');
    Route::get('reports', [ReportWebController::class, 'index'])->middleware(['verified', 'can:reports.view'])->name('reports.index');
});

require __DIR__.'/auth.php';
