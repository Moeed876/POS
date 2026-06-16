<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\LookupController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\PurchaseController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SaleController;
use App\Http\Controllers\Api\V1\StockController;
use App\Http\Controllers\Api\V1\SupplierController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->as('api.')->group(function () {
    Route::middleware('throttle:login')->post('auth/login', [AuthController::class, 'login']);

    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);

        Route::get('dashboard', DashboardController::class);
        Route::get('products/search', [ProductController::class, 'search'])->middleware('throttle:60,1');
        Route::get('products/barcode/{barcode}', [ProductController::class, 'barcode'])->middleware('throttle:120,1');
        Route::apiResource('products', ProductController::class)->only(['index', 'show']);
        Route::get('categories', [LookupController::class, 'categories']);
        Route::get('brands', [LookupController::class, 'brands']);
        Route::get('units', [LookupController::class, 'units']);
        Route::apiResource('customers', CustomerController::class)->only(['index', 'store']);
        Route::apiResource('suppliers', SupplierController::class)->only(['index', 'store']);
        Route::apiResource('sales', SaleController::class)->only(['index', 'store', 'show']);
        Route::post('sales/{sale}/return', [SaleController::class, 'return']);
        Route::apiResource('purchases', PurchaseController::class)->only(['index', 'store']);
        Route::get('stock', StockController::class);
        Route::get('reports/sales', [ReportController::class, 'sales'])->middleware('throttle:30,1');
        Route::get('reports/purchases', [ReportController::class, 'purchases'])->middleware('throttle:30,1');
        Route::get('reports/expenses', [ReportController::class, 'expenses'])->middleware('throttle:30,1');
        Route::get('reports/stock', [ReportController::class, 'stock'])->middleware('throttle:30,1');
        Route::get('reports/summary', [ReportController::class, 'summary'])->middleware('throttle:30,1');
        Route::get('settings', [LookupController::class, 'settings']);
        Route::get('sync/master-data', [LookupController::class, 'masterData'])->middleware('throttle:30,1');
    });
});
