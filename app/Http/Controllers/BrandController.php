<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(): View
    {
        $this->authorize('products.view');

        return view('catalog.brands', ['brands' => Brand::orderBy('name')->paginate(25)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('products.create');
        Brand::create($request->validate(['name' => ['required', 'string', 'max:255']]) + ['business_id' => auth()->user()->business_id]);

        return back()->with('status', 'brand-saved');
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $this->authorize('products.update');
        $brand->update($request->validate(['name' => ['required', 'string', 'max:255']]));

        return back()->with('status', 'brand-saved');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $this->authorize('products.delete');
        $brand->delete();

        return back()->with('status', 'brand-deleted');
    }
}
