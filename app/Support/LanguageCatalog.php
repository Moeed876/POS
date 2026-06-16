<?php

namespace App\Support;

class LanguageCatalog
{
    public static function all(): array
    {
        return [
            'en' => 'English',
            'ur' => 'Urdu',
            'ar' => 'Arabic',
            'es' => 'Spanish',
            'fr' => 'French',
        ];
    }

    public static function codes(): array
    {
        return array_keys(self::all());
    }
}
