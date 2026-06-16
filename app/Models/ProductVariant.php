<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use BelongsToBusiness, SoftDeletes;

    protected $fillable = ['business_id', 'product_id', 'name', 'sku', 'barcode', 'attributes', 'cost_price', 'sale_price'];

    protected $casts = ['attributes' => 'array'];
}
