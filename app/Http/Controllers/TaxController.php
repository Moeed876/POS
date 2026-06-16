<?php

namespace App\Http\Controllers;

use App\Models\Tax;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaxController extends Controller
{
    public function index(): View
    {
        $this->authorize('settings.view');

        return view('taxes.index', ['taxes' => Tax::orderBy('name')->get()]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $this->authorize('settings.update');

        $tax = Tax::create($this->validated($request) + ['business_id' => $request->user()->business_id]);
        $audit->log('tax.created', $tax, [], $tax->toArray(), $request);

        return back()->with('status', 'tax-saved');
    }

    public function update(Request $request, Tax $tax, AuditService $audit): RedirectResponse
    {
        $this->authorize('settings.update');

        $old = $tax->toArray();
        $tax->update($this->validated($request));
        $audit->log('tax.updated', $tax, $old, $tax->fresh()->toArray(), $request);

        return back()->with('status', 'tax-saved');
    }

    public function destroy(Tax $tax): RedirectResponse
    {
        $this->authorize('settings.update');

        $tax->delete();

        return back()->with('status', 'tax-deleted');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'type' => ['required', 'in:inclusive,exclusive'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
