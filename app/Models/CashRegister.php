<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashRegister extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['business_id', 'branch_id', 'user_id', 'opening_cash', 'closing_cash', 'opened_at', 'closed_at'];

    protected $casts = ['opened_at' => 'datetime', 'closed_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
