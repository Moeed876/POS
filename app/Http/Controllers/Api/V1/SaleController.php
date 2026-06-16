<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexFilterRequest;
use App\Http\Requests\Api\StoreSaleRequest;
use App\Http\Resources\SaleResource;
use App\Models\Sale;
use App\Services\SaleService;

class SaleController extends Controller
{
    use ApiResponses;

    public function index(IndexFilterRequest $request)
    {
        $this->authorize('sales.view');

        $sales = Sale::with(['items.product'])
            ->when($request->filled('from'), fn ($query) => $query->whereDate('sale_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('sale_date', '<=', $request->date('to')))
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('warehouse_id'), fn ($query) => $query->where('warehouse_id', $request->integer('warehouse_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('payment_status'), fn ($query) => $query->where('payment_status', $request->string('payment_status')))
            ->when($request->filled('customer_id'), fn ($query) => $query->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('user_id'), fn ($query) => $query->where('created_by', $request->integer('user_id')))
            ->when($request->syncDate(), fn ($query, $date) => $query->where('updated_at', '>=', $date))
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return $this->paginated($sales, SaleResource::class);
    }

    public function show(Sale $sale)
    {
        $this->authorize('sales.view');

        return $this->ok(new SaleResource($sale->load(['items.product'])));
    }

    public function store(StoreSaleRequest $request, SaleService $sales)
    {
        $sale = $sales->create($request->validated(), $request->user()->business_id, $request->user()->id);

        return $this->ok(new SaleResource($sale->load(['items.product'])), 'Sale created');
    }

    public function return(Sale $sale, SaleService $sales)
    {
        $this->authorize('sales.return');

        return $this->ok(new SaleResource($sales->return($sale, request()->user()->id)->load(['items.product'])), 'Sale returned');
    }
}
