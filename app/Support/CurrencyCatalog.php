<?php

namespace App\Support;

class CurrencyCatalog
{
    public static function all(): array
    {
        return [
            'AED' => 'United Arab Emirates Dirham',
            'AFN' => 'Afghan Afghani',
            'AUD' => 'Australian Dollar',
            'BDT' => 'Bangladeshi Taka',
            'CAD' => 'Canadian Dollar',
            'CNY' => 'Chinese Yuan',
            'EUR' => 'Euro',
            'GBP' => 'British Pound',
            'INR' => 'Indian Rupee',
            'JPY' => 'Japanese Yen',
            'KWD' => 'Kuwaiti Dinar',
            'MYR' => 'Malaysian Ringgit',
            'OMR' => 'Omani Rial',
            'PKR' => 'Pakistani Rupee',
            'QAR' => 'Qatari Riyal',
            'SAR' => 'Saudi Riyal',
            'TRY' => 'Turkish Lira',
            'USD' => 'US Dollar',
        ];
    }

    public static function codes(): array
    {
        return array_keys(self::all());
    }
}
