<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'business_name' => 'Test Trading Co',
            'business_phone' => '+1 555 1111',
            'business_address' => 'Market Street',
            'currency' => 'USD',
            'timezone' => 'UTC',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('businesses', ['name' => 'Test Trading Co']);
        $this->assertDatabaseHas('branches', ['name' => 'Main Branch']);
        $this->assertDatabaseHas('warehouses', ['name' => 'Main Warehouse']);
    }
}
