<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexFilterRequest;
use App\Http\Requests\Api\StoreSupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;

class SupplierController extends Controller
{
    use ApiResponses;

    public function index(IndexFilterRequest $request)
    {
        $this->authorize('suppliers.view');

        $suppliers = Supplier::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q')->toString().'%';
                $query->where(fn ($query) => $query->where('name', 'like', $term)->orWhere('phone', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($request->syncDate(), fn ($query, $date) => $query->where('updated_at', '>=', $date))
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return $this->paginated($suppliers, SupplierResource::class);
    }

    public function store(StoreSupplierRequest $request)
    {
        return $this->ok(new SupplierResource(Supplier::create($request->validated() + ['business_id' => $request->user()->business_id])), 'Supplier created');
    }
}
