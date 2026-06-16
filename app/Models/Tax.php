<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tax extends Model
{
    use BelongsToBusiness, SoftDeletes;

    protected $fillable = ['business_id', 'name', 'rate', 'type', 'is_active'];
}
