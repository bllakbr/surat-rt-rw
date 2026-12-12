<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response
            ->assertOk()
            ->assertSee('<title>Masuk | Surat RT/RW</title>', false);
    }

    public function test_login_screen_shows_configured_active_resident_demo_credentials(): void
    {
        $email = 'warga.demo@example.test';
        $password = 'DemoResidentPassword123!';

        User::factory()->create([
            'email' => $email,
            'password' => $password,
            'role' => User::ROLE_WARGA,
            'is_active' => true,
        ]);
        config([
            'services.demo_login.email' => $email,
            'services.demo_login.password' => $password,
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Akun Demo Warga')
            ->assertSee($email)
            ->assertSee($password);
    }

    public function test_login_screen_never_displays_configured_admin_credentials(): void
    {
        $email = 'admin.demo@example.test';
        $password = 'AdminDemoPassword123!';

        User::factory()->create([
            'email' => $email,
            'password' => $password,
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
        config([
            'services.demo_login.email' => $email,
            'services.demo_login.password' => $password,
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Akun Demo Warga')
            ->assertDontSee($email)
            ->assertDontSee($password);
    }

    public function test_login_screen_does_not_display_credentials_for_an_inactive_resident(): void
    {
        $email = 'inactive.warga.demo@example.test';
        $password = 'InactiveResidentPassword123!';

        User::factory()->create([
            'email' => $email,
            'password' => $password,
            'role' => User::ROLE_WARGA,
            'is_active' => false,
        ]);
        config([
            'services.demo_login.email' => $email,
            'services.demo_login.password' => $password,
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Akun Demo Warga')
            ->assertDontSee($email)
            ->assertDontSee($password);
    }

    public function test_login_screen_does_not_display_a_mismatched_demo_password(): void
    {
        $email = 'warga.demo@example.test';
        $password = 'ConfiguredPassword123!';

        User::factory()->create([
            'email' => $email,
            'password' => 'DifferentStoredPassword123!',
            'role' => User::ROLE_WARGA,
            'is_active' => true,
        ]);
        config([
            'services.demo_login.email' => $email,
            'services.demo_login.password' => $password,
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Akun Demo Warga')
            ->assertDontSee($email)
            ->assertDontSee($password);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $sessionCookie = $response->getCookie(config('session.cookie'), false);

        $this->assertNotNull($sessionCookie);
        $this->assertSame(0, $sessionCookie->getExpiresTime());
        $response->assertCookieMissing(Auth::guard('web')->getRecallerName());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function falseRememberValues(): array
    {
        return [
            'zero' => ['0'],
            'empty' => [''],
        ];
    }

    #[DataProvider('falseRememberValues')]
    public function test_login_with_false_remember_values_does_not_set_persistent_cookies(string $remember): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => $remember,
        ]);

        $sessionCookie = $response->getCookie(config('session.cookie'), false);

        $this->assertNotNull($sessionCookie);
        $this->assertSame(0, $sessionCookie->getExpiresTime());
        $response->assertCookieMissing(Auth::guard('web')->getRecallerName());
    }

    public function test_login_with_remember_checked_sets_a_persistent_recaller_cookie(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => 'on',
        ]);

        $recallerName = Auth::guard('web')->getRecallerName();

        $response->assertCookieNotExpired($recallerName);
    }

    public function test_logout_expires_the_recaller_cookie(): void
    {
        $user = User::factory()->create();
        $recallerName = Auth::guard('web')->getRecallerName();

        $loginResponse = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => 'on',
        ]);
        $recallerCookie = $loginResponse->getCookie($recallerName, false);

        $this->assertNotNull($recallerCookie);

        $logoutResponse = $this->withCookie($recallerName, $recallerCookie->getValue())
            ->post('/logout');

        $logoutResponse->assertRedirect('/')->assertCookieExpired($recallerName);
        $this->assertGuest();
    }

    public function test_users_can_return_to_a_local_destination_after_login(): void
    {
        $user = User::factory()->create();
        $destination = route('warga.letter-requests.create');

        $this->get(route('login', ['next' => $destination]))
            ->assertOk()
            ->assertSessionHas('url.intended', $destination);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertRedirect($destination);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
