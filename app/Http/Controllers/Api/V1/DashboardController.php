<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockMovement;

class DashboardController extends Controller
{
    use ApiResponses;

    public function __invoke()
    {
        $this->authorize('dashboard.view');
        $businessId = auth()->user()->business_id;

        return $this->ok([
            'today_sales' => (float) Sale::withoutGlobalScope('business')->where('business_id', $businessId)->whereDate('sale_date', today())->sum('grand_total'),
            'today_purchases' => (float) Purchase::withoutGlobalScope('business')->where('business_id', $businessId)->whereDate('purchase_date', today())->sum('grand_total'),
            'stock_value' => (float) StockMovement::withoutGlobalScope('business')->where('business_id', $businessId)->where('direction', 'in')->sum(\DB::raw('quantity * unit_cost')),
            'recent_sales' => Sale::withoutGlobalScope('business')->where('business_id', $businessId)->latest()->limit(10)->get(),
        ]);
    }
}
