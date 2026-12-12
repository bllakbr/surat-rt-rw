<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PrivacyAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_and_terms_pages_are_public(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('Kebijakan Privasi')
            ->assertSee('perlu ditinjau oleh pengurus RT/RW');

        $this->get(route('terms'))
            ->assertOk()
            ->assertSee('Syarat dan Ketentuan')
            ->assertSee('perlu ditinjau oleh pengurus RT/RW');
    }

    public function test_nik_is_encrypted_hashed_and_masked(): void
    {
        $user = User::factory()->create([
            'nik' => '3201010101010001',
        ]);

        $storedNik = DB::table('users')->where('id', $user->id)->value('nik');

        $this->assertSame('3201010101010001', $user->fresh()->nik);
        $this->assertNotSame('3201010101010001', $storedNik);
        $this->assertSame(User::hashNik('3201010101010001'), $user->fresh()->nik_hash);
        $this->assertSame('3201********0001', $user->fresh()->maskedNik());
    }

    public function test_session_cookie_uses_secure_http_only_and_lax_attributes(): void
    {
        config([
            'session.secure' => true,
            'session.http_only' => true,
            'session.same_site' => 'lax',
        ]);

        $response = $this->post('/login', [
            'email' => 'unknown@example.test',
            'password' => 'wrong-password',
        ]);

        $setCookie = strtolower(implode('; ', $response->headers->all('Set-Cookie')));

        $response->assertRedirect();
        $this->assertStringContainsString('secure', $setCookie);
        $this->assertStringContainsString('httponly', $setCookie);
        $this->assertStringContainsString('samesite=lax', $setCookie);
    }

    #[DataProvider('sensitiveEndpoints')]
    public function test_sensitive_authentication_endpoints_are_rate_limited(
        string $endpoint,
        array $payload,
        string $ip,
    ): void {
        Notification::fake();
        RateLimiter::clear($endpoint.'|'.$ip);

        $attempts = in_array($endpoint, ['/login', '/register'], true) ? 5 : 6;

        for ($attempt = 0; $attempt < $attempts; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post($endpoint, $payload)
                ->assertRedirect();
        }

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post($endpoint, $payload)
            ->assertTooManyRequests();
    }

    public static function sensitiveEndpoints(): array
    {
        return [
            'login' => ['/login', [
                'email' => 'unknown@example.test',
                'password' => 'wrong-password',
            ], '10.0.0.1'],
            'register' => ['/register', [
                'name' => 'Test User',
                'email' => 'test@example.test',
                'password' => 'password',
                'password_confirmation' => 'password',
            ], '10.0.0.2'],
            'forgot password' => ['/forgot-password', [
                'email' => 'unknown@example.test',
            ], '10.0.0.3'],
            'reset password' => ['/reset-password', [
                'token' => 'invalid-token',
                'email' => 'unknown@example.test',
                'password' => 'password',
                'password_confirmation' => 'password',
            ], '10.0.0.4'],
        ];
    }
}
