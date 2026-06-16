<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use BelongsToBusiness, SoftDeletes;

    protected $fillable = ['business_id', 'branch_id', 'expense_category_id', 'created_by', 'reference_no', 'amount', 'expense_date', 'notes'];

    protected $casts = ['expense_date' => 'date'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }
}
