<?php

namespace Tests\Feature\Auth;

use Database\Seeders\RoleAndUserSeeder;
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

    public function test_new_users_can_register_and_are_pending_admin_approval(): void
    {
        $this->seed(RoleAndUserSeeder::class);

        $response = $this->post('/register', [
            'name' => 'Test Trainee',
            'email' => 'newtrainee@gregicthub.example',
            'phone' => '+234 803 111 2233',
            'organization' => 'Greg & Co. ICT Hub',
            'password' => 'StrongPass2026!',
            'password_confirmation' => 'StrongPass2026!',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'email' => 'newtrainee@gregicthub.example',
            'status' => 'pending',
        ]);
    }
}
