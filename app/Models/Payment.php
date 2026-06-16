<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['business_id', 'customer_id', 'supplier_id', 'created_by', 'payable_type', 'payable_id', 'direction', 'method', 'amount', 'paid_at', 'notes'];

    protected $casts = ['paid_at' => 'date'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
