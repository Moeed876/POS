<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use BelongsToBusiness, SoftDeletes;

    protected $fillable = ['business_id', 'branch_id', 'name', 'code', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
