<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerWebController extends Controller
{
    public function index(): View
    {
        $this->authorize('customers.view');

        return view('parties.customers', [
            'customers' => Customer::withSum(['sales as sales_total' => function ($query) {
                $query->where('status', 'finalized');
            }], 'grand_total')
                ->withSum(['payments as payments_received_total' => function ($query) {
                    $query->where('direction', 'received');
                }], 'amount')
                ->latest()
                ->paginate(25),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('customers.create');
        Customer::create($this->validated($request) + ['business_id' => auth()->user()->business_id]);

        return back()->with('status', 'customer-saved');
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorize('customers.update');
        $customer->update($this->validated($request));

        return back()->with('status', 'customer-saved');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $this->authorize('customers.update');
        abort_if($customer->is_walk_in, 403, 'Walk-in customer cannot be deleted.');
        $customer->delete();

        return back()->with('status', 'customer-deleted');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'is_walk_in' => ['nullable', 'boolean'],
        ]);
    }
}
