<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $mail = $notification->toMail($user);

            $this->assertSame('Atur ulang kata sandi Anda', $mail->subject);
            $this->assertSame('Atur Ulang Kata Sandi', $mail->actionText);
            $this->assertSame('Anda menerima email ini karena kami menerima permintaan pengaturan ulang kata sandi untuk akun Anda.', $mail->introLines[0]);
            $this->assertStringContainsString('Tautan pengaturan ulang kata sandi ini akan kedaluwarsa dalam ', $mail->outroLines[0]);
            $this->assertSame('Jika Anda tidak meminta pengaturan ulang kata sandi, Anda tidak perlu melakukan tindakan apa pun.', $mail->outroLines[1]);

            $mailBody = (string) $mail->render();

            $this->assertStringContainsString('Halo!', $mailBody);
            $this->assertStringContainsString('Salam,', $mailBody);
            $this->assertStringContainsString('Jika Anda kesulitan mengeklik tombol', $mailBody);
            $this->assertStringContainsString('Hak cipta dilindungi.', $mailBody);

            return true;
        });
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }
}
