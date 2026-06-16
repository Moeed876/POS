<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationAndCurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_has_searchable_currency_options(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('currency-options')
            ->assertSee('PKR - Pakistani Rupee')
            ->assertSee('USD - US Dollar');
    }

    public function test_language_can_be_changed_and_defaults_to_english(): void
    {
        $this->get('/register')->assertOk();
        $this->assertSame('en', app()->getLocale());

        $this->post('/language', [
            'locale' => 'ur',
            'redirect_to' => url('/register'),
        ])->assertRedirect('/register');

        $this->withSession(['locale' => 'ur'])
            ->get('/register')
            ->assertOk()
            ->assertSee('کاروبار کا نام')
            ->assertSee('کرنسی');

        $this->assertSame('ur', app()->getLocale());
    }
}
