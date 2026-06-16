<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['business_id', 'key', 'value'];

    protected $casts = ['value' => 'array'];
}
