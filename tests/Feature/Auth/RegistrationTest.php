<?php

namespace Tests\Feature\Auth;

use App\Enums\UserVerificationStatus;
use App\Models\RtRwSetting;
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

    public function test_registration_guides_incomplete_warga_to_profile_before_they_appear_in_admin_queue(): void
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
        ])->assertRedirect(route('profile.edit', absolute: false));

        $this->assertAuthenticatedAs($user);

        $this->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'nik' => '2222222222222222',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Merdeka No. 10',
            'rt' => '005',
            'rw' => '004',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame(UserVerificationStatus::MenungguVerifikasi, $user->verification_status);

        RtRwSetting::create([
            'rt_name' => '005',
            'rw_name' => '004',
            'kelurahan' => 'Sejahtera',
            'kecamatan' => 'Makmur',
            'kota' => 'Bandung',
            'provinsi' => 'Jawa Barat',
            'secretariat_address' => 'Jl. Contoh No. 1',
            'postal_code' => '40111',
            'whatsapp' => '628123456789',
            'rt_signer_name' => 'Budi',
            'rt_signer_position' => 'Ketua RT',
            'letter_number_format' => RtRwSetting::DEFAULT_LETTER_NUMBER_FORMAT,
        ]);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('admin.warga.index', [
                'status' => UserVerificationStatus::MenungguVerifikasi->value,
            ]))
            ->assertOk()
            ->assertSee($user->name);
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
