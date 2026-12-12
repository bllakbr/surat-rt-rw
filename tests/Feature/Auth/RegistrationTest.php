<?php

namespace Tests\Feature\Auth;

use App\Enums\UserVerificationStatus;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_registration_prefills_login_email_once_and_does_not_require_verification(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'privacy_accepted' => '1',
        ]);

        $this->assertGuest();
        $response
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHas('registered_email', 'test@example.com')
            ->assertCookieMissing(Auth::guard('web')->getRecallerName());

        $user = User::query()->where('email', 'test@example.com')->firstOrFail();

        $this->assertNotNull($user->privacy_accepted_at);
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertNull($user->email_verified_at);
        $this->assertSame(UserVerificationStatus::BelumLengkap, $user->verification_status);
        Notification::assertNotSentTo($user, VerifyEmail::class);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('value="test@example.com"', false)
            ->assertSee('Akun berhasil dibuat. Masukkan kata sandi untuk melanjutkan.');

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('value="test@example.com"', false);

        $this->post(route('login'), [
            'email' => 'test@example.com',
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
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
