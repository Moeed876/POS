<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexFilterRequest;
use App\Http\Requests\Api\StoreCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;

class CustomerController extends Controller
{
    use ApiResponses;

    public function index(IndexFilterRequest $request)
    {
        $this->authorize('customers.view');

        $customers = Customer::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q')->toString().'%';
                $query->where(fn ($query) => $query->where('name', 'like', $term)->orWhere('phone', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($request->syncDate(), fn ($query, $date) => $query->where('updated_at', '>=', $date))
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return $this->paginated($customers, CustomerResource::class);
    }

    public function store(StoreCustomerRequest $request)
    {
        return $this->ok(new CustomerResource(Customer::create($request->validated() + ['business_id' => $request->user()->business_id])), 'Customer created');
    }
}
