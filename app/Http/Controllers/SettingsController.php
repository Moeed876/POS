<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Request $request, SettingService $settings): View
    {
        $this->authorize('settings.view');

        $businessId = $request->user()->business_id;

        return view('settings.edit', [
            'stock' => $settings->get($businessId, 'stock', ['allow_negative_stock' => false]),
            'barcode' => $settings->get($businessId, 'barcode', ['symbology' => 'CODE128']),
            'pos' => $settings->get($businessId, 'pos', ['default_payment_method' => 'cash', 'layout' => 'grid']),
            'tax' => $settings->get($businessId, 'tax', ['default_type' => 'exclusive']),
        ]);
    }

    public function update(Request $request, SettingService $settings, AuditService $audit): RedirectResponse
    {
        $this->authorize('settings.update');

        $data = $request->validate([
            'allow_negative_stock' => ['nullable', 'boolean'],
            'barcode_symbology' => ['required', 'string', 'max:50'],
            'default_payment_method' => ['required', 'in:cash,card,bank,mobile_wallet,credit'],
            'pos_layout' => ['required', 'in:grid,compact'],
            'default_tax_type' => ['required', 'in:inclusive,exclusive'],
        ]);

        $businessId = $request->user()->business_id;
        $old = [
            'stock' => $settings->get($businessId, 'stock', []),
            'barcode' => $settings->get($businessId, 'barcode', []),
            'pos' => $settings->get($businessId, 'pos', []),
            'tax' => $settings->get($businessId, 'tax', []),
        ];

        $settings->put($businessId, 'stock', ['allow_negative_stock' => $request->boolean('allow_negative_stock')]);
        $settings->put($businessId, 'barcode', ['symbology' => $data['barcode_symbology']]);
        $settings->put($businessId, 'pos', ['default_payment_method' => $data['default_payment_method'], 'layout' => $data['pos_layout']]);
        $settings->put($businessId, 'tax', ['default_type' => $data['default_tax_type']]);

        $audit->log('settings.updated', null, $old, $request->except('_token', '_method'), $request);

        return back()->with('status', 'settings-saved');
    }
}
