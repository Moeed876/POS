<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierWebController extends Controller
{
    public function index(): View
    {
        $this->authorize('suppliers.view');

        return view('parties.suppliers', ['suppliers' => Supplier::latest()->paginate(25)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('suppliers.create');
        Supplier::create($this->validated($request) + ['business_id' => auth()->user()->business_id]);

        return back()->with('status', 'supplier-saved');
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->authorize('suppliers.update');
        $supplier->update($this->validated($request));

        return back()->with('status', 'supplier-saved');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $this->authorize('suppliers.update');
        $supplier->delete();

        return back()->with('status', 'supplier-deleted');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric'],
        ]);
    }
}
