<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    use BelongsToBusiness, SoftDeletes;

    protected $fillable = ['business_id', 'base_unit_id', 'name', 'short_name', 'conversion_factor'];
}
