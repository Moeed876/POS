<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseItem extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id', 'purchase_id', 'product_id', 'product_variant_id', 'product_batch_id', 'quantity',
        'unit_cost', 'discount', 'tax', 'line_total',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
