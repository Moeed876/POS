<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class ProductBatch extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['business_id', 'product_id', 'product_variant_id', 'batch_no', 'expiry_date'];

    protected $casts = ['expiry_date' => 'date'];
}
