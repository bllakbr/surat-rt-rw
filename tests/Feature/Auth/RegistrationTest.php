<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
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
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'privacy_accepted' => '1',
        ]);

        $this->assertAuthenticated();
        $response
            ->assertRedirect(route('profile.edit', absolute: false))
            ->assertSessionHas(
                'status',
                'Akun berhasil dibuat. Lengkapi data diri agar pengurus dapat memverifikasi dan Anda bisa mengajukan surat.',
            )
            ->assertCookieMissing(Auth::guard('web')->getRecallerName());

        $user = auth()->user();

        $this->assertNotNull($user->privacy_accepted_at);
        $this->assertNotNull($user->terms_accepted_at);
    }

    public function test_registration_requires_privacy_and_terms_acceptance(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('privacy_accepted');
        $this->assertGuest();
    }
}
