<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use BelongsToBusiness, SoftDeletes;

    protected $fillable = ['business_id', 'parent_id', 'name', 'slug', 'is_active'];
}
