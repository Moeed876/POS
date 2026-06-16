<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id', 'sale_id', 'product_id', 'product_variant_id', 'product_batch_id', 'quantity',
        'unit_price', 'unit_cost', 'discount', 'tax', 'line_total',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
