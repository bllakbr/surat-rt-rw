<?php

namespace Tests\Feature\Auth;

use App\Enums\UserVerificationStatus;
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

    public function test_new_users_can_register(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'privacy_accepted' => '1',
        ]);

        $this->assertAuthenticated();
        $response
            ->assertRedirect(route('verification.notice', absolute: false))
            ->assertSessionHas('status', 'verification-link-sent')
            ->assertCookieMissing(Auth::guard('web')->getRecallerName());

        $user = auth()->user();

        $this->assertNotNull($user->privacy_accepted_at);
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertNull($user->email_verified_at);
        $this->assertSame(UserVerificationStatus::BelumLengkap, $user->verification_status);
        Notification::assertSentTo($user, VerifyEmail::class);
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
