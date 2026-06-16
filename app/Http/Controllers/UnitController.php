<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function index(): View
    {
        $this->authorize('products.view');

        return view('catalog.units', [
            'units' => Unit::with('business')->orderBy('name')->paginate(25),
            'baseUnits' => Unit::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('products.create');

        $businessId = auth()->user()->business_id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['required', 'string', 'max:20'],
            'base_unit_id' => ['nullable', 'integer'],
            'conversion_factor' => ['required', 'numeric', 'gt:0'],
        ]);

        if (! empty($data['base_unit_id'])) {
            Unit::withoutGlobalScope('business')->where('business_id', $businessId)->findOrFail($data['base_unit_id']);
        }

        Unit::create($data + ['business_id' => $businessId]);

        return back()->with('status', 'unit-saved');
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        $this->authorize('products.update');
        $unit->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['required', 'string', 'max:20'],
            'conversion_factor' => ['required', 'numeric', 'gt:0'],
        ]));

        return back()->with('status', 'unit-saved');
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        $this->authorize('products.delete');
        $unit->delete();

        return back()->with('status', 'unit-deleted');
    }
}
