<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexFilterRequest;
use App\Models\StockMovement;

class StockController extends Controller
{
    use ApiResponses;

    public function __invoke(IndexFilterRequest $request)
    {
        $this->authorize('inventory.view');

        return $this->ok(StockMovement::selectRaw("warehouse_id, product_id, sum(case when direction = 'in' then quantity else -quantity end) as quantity")
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('warehouse_id'), fn ($query) => $query->where('warehouse_id', $request->integer('warehouse_id')))
            ->when($request->filled('product_id'), fn ($query) => $query->where('product_id', $request->integer('product_id')))
            ->when($request->syncDate(), fn ($query, $date) => $query->where('updated_at', '>=', $date))
            ->groupBy('warehouse_id', 'product_id')
            ->paginate($request->integer('per_page', 50)));
    }
}
