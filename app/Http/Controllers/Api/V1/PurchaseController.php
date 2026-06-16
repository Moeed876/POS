<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexFilterRequest;
use App\Http\Requests\Api\StorePurchaseRequest;
use App\Http\Resources\PurchaseResource;
use App\Models\Purchase;
use App\Services\PurchaseService;

class PurchaseController extends Controller
{
    use ApiResponses;

    public function index(IndexFilterRequest $request)
    {
        $this->authorize('purchases.view');

        $purchases = Purchase::with('items')
            ->when($request->filled('from'), fn ($query) => $query->whereDate('purchase_date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('purchase_date', '<=', $request->date('to')))
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('warehouse_id'), fn ($query) => $query->where('warehouse_id', $request->integer('warehouse_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('payment_status'), fn ($query) => $query->where('payment_status', $request->string('payment_status')))
            ->when($request->filled('supplier_id'), fn ($query) => $query->where('supplier_id', $request->integer('supplier_id')))
            ->when($request->filled('user_id'), fn ($query) => $query->where('created_by', $request->integer('user_id')))
            ->when($request->syncDate(), fn ($query, $date) => $query->where('updated_at', '>=', $date))
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return $this->paginated($purchases, PurchaseResource::class);
    }

    public function store(StorePurchaseRequest $request, PurchaseService $purchases)
    {
        return $this->ok(new PurchaseResource($purchases->create($request->validated(), $request->user()->business_id, $request->user()->id)->load('items')), 'Purchase created');
    }
}
