<?php

namespace App\Services;

use App\Models\Setting;

class SettingService
{
    public function get(int $businessId, string $key, mixed $default = null): mixed
    {
        $setting = Setting::withoutGlobalScope('business')
            ->where('business_id', $businessId)
            ->where('key', $key)
            ->first();

        return $setting?->value ?? $default;
    }

    public function put(int $businessId, string $key, mixed $value): Setting
    {
        return Setting::withoutGlobalScope('business')->updateOrCreate(
            ['business_id' => $businessId, 'key' => $key],
            ['value' => $value]
        );
    }

    public function allowNegativeStock(int $businessId): bool
    {
        return (bool) data_get($this->get($businessId, 'stock', []), 'allow_negative_stock', false);
    }
}
