<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Warehouse;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BusinessSetupController extends Controller
{
    public function edit(): View
    {
        $this->authorize('settings.view');

        $business = Business::with(['branches' => fn ($query) => $query->withoutGlobalScope('business'), 'warehouses' => fn ($query) => $query->withoutGlobalScope('business')])
            ->findOrFail(auth()->user()->business_id);

        return view('business.edit', compact('business'));
    }

    public function update(Request $request, AuditService $audit): RedirectResponse
    {
        $this->authorize('settings.update');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'currency' => ['required', 'string', 'max:8'],
            'timezone' => ['required', 'timezone'],
            'invoice_prefix' => ['nullable', 'string', 'max:20'],
            'thermal_width' => ['nullable', 'in:58mm,80mm,A4'],
            'require_admin_2fa' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $business = Business::findOrFail(auth()->user()->business_id);
        $old = $business->toArray();

        if ($request->hasFile('logo')) {
            if ($business->logo_path) {
                Storage::disk('public')->delete($business->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('business-logos', 'public');
        }

        $business->update([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'currency' => strtoupper($data['currency']),
            'timezone' => $data['timezone'],
            'logo_path' => $data['logo_path'] ?? $business->logo_path,
            'invoice_settings' => [
                'prefix' => $data['invoice_prefix'] ?? 'INV',
                'thermal_width' => $data['thermal_width'] ?? '80mm',
                'require_admin_2fa' => (bool) ($data['require_admin_2fa'] ?? false),
            ],
        ]);

        $audit->log('business.updated', $business, $old, $business->fresh()->toArray(), $request);

        return back()->with('status', 'business-updated');
    }

    public function storeBranch(Request $request, AuditService $audit): RedirectResponse
    {
        $this->authorize('settings.update');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        $branch = Branch::withoutGlobalScope('business')->create($data + [
            'business_id' => auth()->user()->business_id,
            'is_active' => true,
        ]);

        $audit->log('branch.created', $branch, [], $branch->toArray(), $request);

        return back()->with('status', 'branch-created');
    }

    public function storeWarehouse(Request $request, AuditService $audit): RedirectResponse
    {
        $this->authorize('settings.update');

        $businessId = auth()->user()->business_id;
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
        ]);

        if (! empty($data['branch_id'])) {
            Branch::withoutGlobalScope('business')->where('business_id', $businessId)->findOrFail($data['branch_id']);
        }

        $warehouse = Warehouse::withoutGlobalScope('business')->create($data + [
            'business_id' => $businessId,
            'is_active' => true,
        ]);

        $audit->log('warehouse.created', $warehouse, [], $warehouse->toArray(), $request);

        return back()->with('status', 'warehouse-created');
    }
}
