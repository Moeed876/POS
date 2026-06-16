<?php

namespace App\Models\Concerns;

use App\Models\Business;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToBusiness
{
    protected static function bootBelongsToBusiness(): void
    {
        static::creating(function ($model): void {
            if (! $model->business_id && auth()->check() && ! auth()->user()->is_super_admin) {
                $model->business_id = auth()->user()->business_id;
            }
        });

        static::addGlobalScope('business', function (Builder $builder): void {
            if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                return;
            }

            $user = auth()->user();

            if ($user && ! $user->is_super_admin && $user->business_id) {
                $builder->where($builder->getModel()->getTable().'.business_id', $user->business_id);
            }
        });
    }

    public function scopeForBusiness(Builder $query, int $businessId): Builder
    {
        return $query->withoutGlobalScope('business')->where($query->getModel()->getTable().'.business_id', $businessId);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
